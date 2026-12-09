// Calcula las métricas de la prueba de carga del PR y escribe monitoreo.json.
// Contrato: specs/011-observabilidad/contracts/monitoreo-json.md y data-model.md §3.
//
// Uso en CI:
//   node monitoreo.cjs --start ISO --end ISO --k6 k6.json --panel panel.png --out monitoreo.json [--sha SHA] [--panel-reason texto]
//   node monitoreo.cjs --error "motivo" --out monitoreo.json [--sha SHA]
// Uso local (sin argumentos): imprime las cuatro métricas de los últimos 60 s.
// Prometheus: PROMETHEUS_URL (por defecto http://127.0.0.1:9090).
const fs = require('node:fs');

const DEFAULT_PROMETHEUS_URL = 'http://127.0.0.1:9090';
const LOCAL_WINDOW_SECONDS = 60;
const NO_PANEL_REASON = 'No se generó la captura del panel';
const NOT_RUN_PANEL_REASON = 'No se ejecutó la prueba de carga';
const METRIC_KEYS = ['p95_ms', 'error_rate_pct', 'rps', 'memory_max_mb'];

function buildQueries(seconds) {
  const w = `${seconds}s`;
  const count = 'pmbok_http_request_duration_seconds_count';
  return {
    p95_ms: `1000 * histogram_quantile(0.95, sum by (le) (rate(pmbok_http_request_duration_seconds_bucket[${w}])))`,
    error_rate_pct: `100 * sum(increase(${count}{status=~"5.."}[${w}])) / clamp_min(sum(increase(${count}[${w}])), 1)`,
    rps: `sum(rate(${count}[${w}]))`,
    memory_max_mb: `max(max_over_time(container_memory_working_set_bytes{container_label_com_docker_compose_service="app"}[${w}])) / 1048576`,
  };
}

// Respuesta de /api/v1/query: vector vacío, NaN o infinito -> null ("sin datos").
function parseValue(body) {
  if (!body || body.status !== 'success') {
    throw new Error(`Prometheus respondió con error: ${(body && body.error) || 'respuesta no válida'}`);
  }
  const { resultType, result } = body.data || {};
  let raw;
  if (resultType === 'scalar') {
    raw = Array.isArray(result) ? result[1] : undefined;
  } else {
    if (!Array.isArray(result) || result.length === 0) return null;
    raw = result[0].value && result[0].value[1];
  }
  const value = Number(raw);
  return raw === undefined || !Number.isFinite(value) ? null : value;
}

function round1(value) {
  if (value === null || value === undefined) return null;
  const rounded = Math.round(value * 10) / 10;
  return rounded === 0 ? 0 : rounded;
}

// Resumen de k6 (--summary-export); acepta también el formato con "values".
function parseK6Summary(summary) {
  const metrics = (summary && summary.metrics) || {};
  const read = (metric, key) => {
    if (!metric) return null;
    const source = metric.values || metric;
    const value = Number(source[key]);
    return source[key] === undefined || !Number.isFinite(value) ? null : value;
  };
  const requests = read(metrics.http_reqs, 'count');
  return {
    requests: requests === null ? null : Math.round(requests),
    p95_ms: round1(read(metrics.http_req_duration, 'p(95)')),
  };
}

function buildWindow(start, end) {
  const startMs = Date.parse(start);
  const endMs = Date.parse(end);
  if (Number.isNaN(startMs) || Number.isNaN(endMs)) {
    throw new Error('La ventana debe tener fechas ISO 8601 válidas');
  }
  if (endMs <= startMs) {
    throw new Error('El fin de la ventana debe ser posterior al inicio');
  }
  return { start, end, seconds: Math.round((endMs - startMs) / 1000) };
}

function roundMetrics(metrics) {
  const out = {};
  for (const key of METRIC_KEYS) out[key] = round1(metrics ? metrics[key] : null);
  return out;
}

function buildOkResult({ sha, window, metrics, k6, panel }) {
  return {
    version: 1,
    status: 'ok',
    reason: null,
    sha: sha || null,
    window,
    metrics: roundMetrics(metrics),
    k6: { requests: k6 ? k6.requests : null, p95_ms: k6 ? round1(k6.p95_ms) : null },
    panel: { available: Boolean(panel && panel.available), reason: panel && panel.available ? null : (panel && panel.reason) || NO_PANEL_REASON },
  };
}

function buildErrorResult({ sha, reason, panel }) {
  if (!reason) throw new Error('El resultado con error necesita un motivo');
  return {
    version: 1,
    status: 'error',
    reason,
    sha: sha || null,
    window: null,
    metrics: roundMetrics(null),
    k6: { requests: null, p95_ms: null },
    panel: { available: false, reason: (panel && panel.reason) || NOT_RUN_PANEL_REASON },
  };
}

async function queryPrometheus({ baseUrl, query, time, fetchImpl }) {
  const url = new URL('/api/v1/query', baseUrl);
  url.searchParams.set('query', query);
  if (time) url.searchParams.set('time', time);
  const response = await fetchImpl(url.toString());
  if (!response.ok) throw new Error(`Prometheus respondió HTTP ${response.status}`);
  return parseValue(await response.json());
}

async function collectMetrics({ baseUrl, seconds, time, fetchImpl = fetch }) {
  const queries = buildQueries(seconds);
  const raw = {};
  for (const key of METRIC_KEYS) {
    raw[key] = await queryPrometheus({ baseUrl, query: queries[key], time, fetchImpl });
  }
  // Sin series 5xx el numerador es un vector vacío: si hubo peticiones, la tasa real es 0.
  if (raw.error_rate_pct === null && raw.rps !== null && raw.rps > 0) raw.error_rate_pct = 0;
  return roundMetrics(raw);
}

const PNG_SIGNATURE = Buffer.from([0x89, 0x50, 0x4e, 0x47, 0x0d, 0x0a, 0x1a, 0x0a]);
const INVALID_PANEL_REASON = 'el archivo de la captura no es una imagen PNG válida';

// Solo cuenta como captura un PNG real: si el renderizador falla, curl guarda el cuerpo del error.
function panelStatus(pngPath, reason) {
  let header;
  try {
    if (!pngPath) return { available: false, reason: reason || NO_PANEL_REASON };
    const fd = fs.openSync(pngPath, 'r');
    header = Buffer.alloc(PNG_SIGNATURE.length);
    fs.readSync(fd, header, 0, header.length, 0);
    fs.closeSync(fd);
  } catch {
    return { available: false, reason: reason || NO_PANEL_REASON };
  }
  if (header.equals(PNG_SIGNATURE)) return { available: true, reason: null };
  return { available: false, reason: reason || INVALID_PANEL_REASON };
}

function parseArgs(argv) {
  const names = { '--start': 'start', '--end': 'end', '--k6': 'k6', '--panel': 'panel', '--panel-reason': 'panelReason', '--out': 'out', '--sha': 'sha', '--error': 'error' };
  const args = {};
  for (let i = 0; i < argv.length; i += 1) {
    const key = names[argv[i]];
    if (!key) throw new Error(`Opción desconocida: ${argv[i]}`);
    args[key] = argv[i + 1];
    i += 1;
  }
  return args;
}

function readJson(file) {
  try {
    return JSON.parse(fs.readFileSync(file, 'utf8'));
  } catch {
    return null;
  }
}

function writeResult(out, result) {
  if (out) fs.writeFileSync(out, `${JSON.stringify(result, null, 2)}\n`);
  return result;
}

// Modo CI: siempre escribe monitoreo.json; los fallos quedan en status = error con su motivo.
async function run(args, { fetchImpl = fetch, baseUrl = process.env.PROMETHEUS_URL || DEFAULT_PROMETHEUS_URL } = {}) {
  const sha = args.sha || process.env.PR_SHA || process.env.GITHUB_SHA || null;
  if (args.error) {
    return writeResult(args.out, buildErrorResult({ sha, reason: args.error, panel: args.panelReason ? { reason: args.panelReason } : null }));
  }
  let window;
  let metrics;
  try {
    window = buildWindow(args.start, args.end);
    metrics = await collectMetrics({ baseUrl, seconds: window.seconds, time: window.end, fetchImpl });
  } catch (error) {
    const reason = window ? `Prometheus no respondió a las consultas (${error.message})` : error.message;
    return writeResult(args.out, buildErrorResult({ sha, reason, panel: { reason: NOT_RUN_PANEL_REASON } }));
  }
  const k6 = parseK6Summary(args.k6 ? readJson(args.k6) : null);
  const panel = panelStatus(args.panel, args.panelReason);
  return writeResult(args.out, buildOkResult({ sha, window, metrics, k6, panel }));
}

// Modo local: métricas de los últimos 60 s, sin escribir archivos.
async function runLocal({ fetchImpl = fetch, baseUrl = process.env.PROMETHEUS_URL || DEFAULT_PROMETHEUS_URL } = {}) {
  const metrics = await collectMetrics({ baseUrl, seconds: LOCAL_WINDOW_SECONDS, time: new Date().toISOString(), fetchImpl });
  const show = (value, unit) => (value === null ? 'sin datos' : `${value.toFixed(1).replace('.', ',')}${unit}`);
  return [
    `Métricas de los últimos ${LOCAL_WINDOW_SECONDS} s (${baseUrl})`,
    `Latencia p95: ${show(metrics.p95_ms, ' ms')}`,
    `Tasa de errores: ${show(metrics.error_rate_pct, ' %')}`,
    `Peticiones por segundo: ${show(metrics.rps, '')}`,
    `Memoria máxima: ${show(metrics.memory_max_mb, ' MB')}`,
  ].join('\n');
}

async function main(argv) {
  if (argv.length === 0) {
    const baseUrl = process.env.PROMETHEUS_URL || DEFAULT_PROMETHEUS_URL;
    try {
      console.log(await runLocal({ baseUrl }));
    } catch (error) {
      throw new Error(`No se pudo consultar Prometheus en ${baseUrl} (${error.message}). ¿Está levantado el monitoreo?`);
    }
    return;
  }
  const result = await run(parseArgs(argv));
  console.log(JSON.stringify(result, null, 2));
}

if (require.main === module) {
  main(process.argv.slice(2)).catch((error) => {
    console.error(error.message);
    process.exitCode = 1;
  });
}

module.exports = {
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
  runLocal,
};
