// Ejecutar con: node --test .github/scripts/
// Contrato: specs/011-observabilidad/contracts/monitoreo-json.md y data-model.md §3.
const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const {
  buildQueries,
  parseValue,
  round1,
  parseK6Summary,
  buildWindow,
  buildOkResult,
  buildErrorResult,
  collectMetrics,
  panelStatus,
  parseArgs,
  run,
} = require('./monitoreo.cjs');

const fx = (name) => JSON.parse(fs.readFileSync(path.join(__dirname, 'fixtures', name), 'utf8'));
const SHA = '3970d31c0f6c5b2e9e7c1d1a4b0f2f3a5c6d7e8f';

const vector = (value) => ({ status: 'success', data: { resultType: 'vector', result: [{ metric: {}, value: [1765206190, String(value)] }] } });
const empty = { status: 'success', data: { resultType: 'vector', result: [] } };

test('construye las cuatro consultas del contrato con la ventana W', () => {
  const q = buildQueries(60);
  assert.equal(q.p95_ms, '1000 * histogram_quantile(0.95, sum by (le) (rate(pmbok_http_request_duration_seconds_bucket[60s])))');
  assert.equal(
    q.error_rate_pct,
    '100 * sum(increase(pmbok_http_request_duration_seconds_count{status=~"5.."}[60s])) / clamp_min(sum(increase(pmbok_http_request_duration_seconds_count[60s])), 1)',
  );
  assert.equal(q.rps, 'sum(rate(pmbok_http_request_duration_seconds_count[60s]))');
  assert.equal(
    q.memory_max_mb,
    'max(max_over_time(container_memory_working_set_bytes{container_label_com_docker_compose_service="app"}[60s])) / 1048576',
  );
});

test('la ventana cambia en las cuatro consultas', () => {
  const q = buildQueries(90);
  for (const key of Object.keys(q)) {
    assert.match(q[key], /\[90s\]/, key);
    assert.doesNotMatch(q[key], /\[60s\]/, key);
  }
});

test('parseValue lee el valor de un vector', () => {
  assert.equal(parseValue(vector('182.43')), 182.43);
  assert.equal(parseValue(vector('0')), 0);
});

test('parseValue devuelve null si el vector está vacío o el valor es NaN o infinito', () => {
  assert.equal(parseValue(empty), null);
  assert.equal(parseValue(vector('NaN')), null);
  assert.equal(parseValue(vector('+Inf')), null);
});

test('parseValue acepta un resultado escalar', () => {
  assert.equal(parseValue({ status: 'success', data: { resultType: 'scalar', result: [1, '3.5'] } }), 3.5);
});

test('parseValue lanza un error si Prometheus responde con error', () => {
  assert.throws(() => parseValue({ status: 'error', error: 'parse error' }), /parse error/);
});

test('round1 redondea a un decimal y respeta null', () => {
  assert.equal(round1(182.449), 182.4);
  assert.equal(round1(14.85), 14.9);
  assert.equal(round1(0), 0);
  assert.equal(round1(null), null);
  assert.ok(Object.is(round1(-0.01), 0));
});

test('parseK6Summary lee peticiones y p95 del resumen de k6', () => {
  assert.deepEqual(parseK6Summary(fx('k6.json')), { requests: 890, p95_ms: 190.1 });
});

test('parseK6Summary acepta el formato con values y devuelve null sin datos', () => {
  const nuevo = { metrics: { http_reqs: { values: { count: 12 } }, http_req_duration: { values: { 'p(95)': 10.04 } } } };
  assert.deepEqual(parseK6Summary(nuevo), { requests: 12, p95_ms: 10 });
  assert.deepEqual(parseK6Summary(null), { requests: null, p95_ms: null });
  assert.deepEqual(parseK6Summary({}), { requests: null, p95_ms: null });
});

test('buildWindow calcula los segundos y exige fin posterior al inicio', () => {
  assert.deepEqual(buildWindow('2026-12-08T15:02:10Z', '2026-12-08T15:03:10Z'), {
    start: '2026-12-08T15:02:10Z',
    end: '2026-12-08T15:03:10Z',
    seconds: 60,
  });
  assert.throws(() => buildWindow('2026-12-08T15:03:10Z', '2026-12-08T15:02:10Z'), /posterior/);
  assert.throws(() => buildWindow('no es fecha', '2026-12-08T15:02:10Z'), /ISO/);
});

test('buildOkResult arma monitoreo.json con todos los campos del contrato', () => {
  const result = buildOkResult({
    sha: SHA,
    window: buildWindow('2026-12-08T15:02:10Z', '2026-12-08T15:03:10Z'),
    metrics: { p95_ms: 182.44, error_rate_pct: 0, rps: 14.833, memory_max_mb: 96.31 },
    k6: parseK6Summary(fx('k6.json')),
    panel: { available: true, reason: null },
  });
  assert.deepEqual(result, fx('monitoreo-ok.json'));
});

test('buildOkResult deja null las métricas sin datos y no las convierte en 0', () => {
  const result = buildOkResult({
    sha: SHA,
    window: buildWindow('2026-12-08T15:02:10Z', '2026-12-08T15:03:10Z'),
    metrics: { p95_ms: null, error_rate_pct: null, rps: null, memory_max_mb: null },
    k6: { requests: null, p95_ms: null },
    panel: { available: false, reason: 'Grafana no respondió' },
  });
  assert.deepEqual(result.metrics, { p95_ms: null, error_rate_pct: null, rps: null, memory_max_mb: null });
  assert.equal(result.status, 'ok');
});

test('buildErrorResult arma monitoreo.json con status error, motivo y ventana null', () => {
  const result = buildErrorResult({
    sha: SHA,
    reason: 'La aplicación no respondió en /estado en 120 s',
    panel: { available: false, reason: 'No se ejecutó la prueba de carga' },
  });
  assert.deepEqual(result, fx('monitoreo-error.json'));
});

test('buildErrorResult exige un motivo', () => {
  assert.throws(() => buildErrorResult({ sha: SHA, reason: '' }), /motivo/);
});

function fakeFetch(answers, calls = []) {
  return async (url) => {
    calls.push(url);
    const query = new URL(url).searchParams.get('query');
    const key = Object.keys(answers).find((k) => query.includes(k));
    const body = key ? answers[key] : empty;
    if (body instanceof Error) throw body;
    return { ok: true, status: 200, json: async () => body };
  };
}

test('collectMetrics consulta /api/v1/query con la hora de fin y redondea', async () => {
  const calls = [];
  const fetchImpl = fakeFetch(
    {
      'histogram_quantile(0.95': vector('182.449'),
      'status=~"5.."': vector('0'),
      'sum(rate(pmbok_http_request_duration_seconds_count': vector('14.833'),
      container_memory_working_set_bytes: vector('96.31'),
    },
    calls,
  );
  const metrics = await collectMetrics({ baseUrl: 'http://prom:9090', seconds: 60, time: '2026-12-08T15:03:10Z', fetchImpl });
  assert.deepEqual(metrics, { p95_ms: 182.4, error_rate_pct: 0, rps: 14.8, memory_max_mb: 96.3 });
  assert.equal(calls.length, 4);
  for (const url of calls) {
    const parsed = new URL(url);
    assert.equal(parsed.origin + parsed.pathname, 'http://prom:9090/api/v1/query');
    assert.equal(parsed.searchParams.get('time'), '2026-12-08T15:03:10Z');
  }
});

test('collectMetrics da 0 % de errores si hubo peticiones y ninguna serie 5xx', async () => {
  const fetchImpl = fakeFetch({ 'sum(rate(pmbok_http_request_duration_seconds_count': vector('5') });
  const metrics = await collectMetrics({ baseUrl: 'http://prom:9090', seconds: 60, time: '2026-12-08T15:03:10Z', fetchImpl });
  assert.equal(metrics.error_rate_pct, 0);
  assert.equal(metrics.p95_ms, null);
});

test('collectMetrics deja todo en null si no hubo peticiones', async () => {
  const metrics = await collectMetrics({ baseUrl: 'http://prom:9090', seconds: 60, time: '2026-12-08T15:03:10Z', fetchImpl: fakeFetch({}) });
  assert.deepEqual(metrics, { p95_ms: null, error_rate_pct: null, rps: null, memory_max_mb: null });
});

test('collectMetrics falla si Prometheus responde con un código HTTP de error', async () => {
  const fetchImpl = async () => ({ ok: false, status: 503, json: async () => ({}) });
  await assert.rejects(
    collectMetrics({ baseUrl: 'http://prom:9090', seconds: 60, time: '2026-12-08T15:03:10Z', fetchImpl }),
    /503/,
  );
});

test('panelStatus indica si existe la captura y el motivo si falta', () => {
  const dir = fs.mkdtempSync(path.join(os.tmpdir(), 'panel-'));
  const png = path.join(dir, 'panel.png');
  assert.deepEqual(panelStatus(png), { available: false, reason: 'No se generó la captura del panel' });
  assert.deepEqual(panelStatus(png, 'Grafana no respondió'), { available: false, reason: 'Grafana no respondió' });
  fs.writeFileSync(png, '{"message":"Rendering failed"}');
  assert.deepEqual(panelStatus(png), { available: false, reason: 'el archivo de la captura no es una imagen PNG válida' });
  fs.writeFileSync(png, Buffer.from([0x89, 0x50, 0x4e, 0x47, 0x0d, 0x0a, 0x1a, 0x0a, 0x00]));
  assert.deepEqual(panelStatus(png), { available: true, reason: null });
  assert.deepEqual(panelStatus(null), { available: false, reason: 'No se generó la captura del panel' });
});

test('parseArgs lee las opciones del modo CLI', () => {
  const args = parseArgs(['--start', 'a', '--end', 'b', '--k6', 'k.json', '--panel', 'p.png', '--out', 'o.json', '--sha', SHA]);
  assert.deepEqual(args, { start: 'a', end: 'b', k6: 'k.json', panel: 'p.png', out: 'o.json', sha: SHA });
  assert.deepEqual(parseArgs([]), {});
});

test('run escribe monitoreo.json correcto a partir de Prometheus, k6 y la captura', async () => {
  const dir = fs.mkdtempSync(path.join(os.tmpdir(), 'mon-'));
  const out = path.join(dir, 'monitoreo.json');
  const png = path.join(dir, 'panel.png');
  fs.writeFileSync(png, Buffer.from([0x89, 0x50, 0x4e, 0x47, 0x0d, 0x0a, 0x1a, 0x0a]));
  const fetchImpl = fakeFetch({
    'histogram_quantile(0.95': vector('182.4'),
    'status=~"5.."': vector('0'),
    'sum(rate(pmbok_http_request_duration_seconds_count': vector('14.8'),
    container_memory_working_set_bytes: vector('96.3'),
  });
  const result = await run(
    { start: '2026-12-08T15:02:10Z', end: '2026-12-08T15:03:10Z', k6: path.join(__dirname, 'fixtures', 'k6.json'), panel: png, out, sha: SHA },
    { fetchImpl, baseUrl: 'http://prom:9090' },
  );
  assert.deepEqual(result, fx('monitoreo-ok.json'));
  assert.deepEqual(JSON.parse(fs.readFileSync(out, 'utf8')), fx('monitoreo-ok.json'));
});

test('run escribe status error con motivo si Prometheus no responde', async () => {
  const dir = fs.mkdtempSync(path.join(os.tmpdir(), 'mon-'));
  const out = path.join(dir, 'monitoreo.json');
  const fetchImpl = async () => {
    throw new Error('connect ECONNREFUSED');
  };
  const result = await run(
    { start: '2026-12-08T15:02:10Z', end: '2026-12-08T15:03:10Z', k6: path.join(dir, 'no-existe.json'), panel: path.join(dir, 'panel.png'), out, sha: SHA },
    { fetchImpl, baseUrl: 'http://prom:9090' },
  );
  assert.equal(result.status, 'error');
  assert.match(result.reason, /Prometheus no respondió/);
  assert.equal(result.window, null);
  assert.deepEqual(result.k6, { requests: null, p95_ms: null });
  assert.equal(JSON.parse(fs.readFileSync(out, 'utf8')).status, 'error');
});

test('run con --error escribe el motivo sin consultar Prometheus', async () => {
  const dir = fs.mkdtempSync(path.join(os.tmpdir(), 'mon-'));
  const out = path.join(dir, 'monitoreo.json');
  let called = false;
  const fetchImpl = async () => {
    called = true;
  };
  const result = await run({ error: 'Las migraciones fallaron', out, sha: SHA }, { fetchImpl, baseUrl: 'http://prom:9090' });
  assert.equal(called, false);
  assert.equal(result.status, 'error');
  assert.equal(result.reason, 'Las migraciones fallaron');
  assert.deepEqual(result.panel, { available: false, reason: 'No se ejecutó la prueba de carga' });
});
