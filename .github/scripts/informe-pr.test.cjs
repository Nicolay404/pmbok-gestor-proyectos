// Ejecutar con: node --test .github/scripts/
const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { buildReport, buildMonitoringSection, publish, MARKER } = require('./informe-pr.cjs');

const fx = (name) => fs.readFileSync(path.join(__dirname, 'fixtures', name), 'utf8');
const fxJson = (name) => JSON.parse(fx(name));

const base = {
  sha: 'abc1234def',
  runUrl: 'https://github.com/o/r/actions/runs/1',
  sonarUrl: 'https://sonarcloud.io/dashboard?id=x&pullRequest=7',
  jobResult: 'success',
  steps: { lint: 'success', analyse: 'success', tests: 'success', sonar: 'success' },
  junitXml: fx('junit-ok.xml'),
  coverageXml: fx('coverage.xml'),
  // Spec 011: la aprobación exige además el monitoreo correcto.
  monitoring: fxJson('monitoreo-ok.json'),
  monitoringResult: 'success',
  panelUrl: 'https://github.com/o/r/actions/runs/1/artifacts/42',
};

test('la primera línea es el marcador del informe', () => {
  assert.equal(buildReport(base).split('\n')[0], MARKER);
  assert.equal(MARKER, '<!-- informe-calidad -->');
});

test('cuenta pasados, fallidos y omitidos desde el JUnit', () => {
  const body = buildReport({ ...base, junitXml: fx('junit-fallos.xml'), steps: { ...base.steps, tests: 'failure' } });
  assert.match(body, /2 pasados · 12 fallidos · 1 omitido/);
});

test('lista como máximo 10 tests fallidos y resume el resto', () => {
  const body = buildReport({ ...base, junitXml: fx('junit-fallos.xml'), steps: { ...base.steps, tests: 'failure' } });
  assert.match(body, /falla 01/);
  assert.match(body, /falla 10/);
  assert.doesNotMatch(body, /falla 11/);
  assert.match(body, /y 2 más/);
});

test('sin tests fallidos no hay sección de fallidos', () => {
  assert.doesNotMatch(buildReport(base), /<details>/);
});

test('muestra la cobertura del informe Clover con coma decimal', () => {
  assert.match(buildReport(base), /Cobertura \| ✅ 86,5 %/);
});

test('una cobertura bajo el mínimo del 80 % se marca como no aprobada', () => {
  const baja = '<coverage><project><metrics files="1" statements="1000" coveredstatements="146"/></project></coverage>';
  const body = buildReport({ ...base, coverageXml: baja });
  assert.match(body, /Cobertura \| ❌ 14,6 % \(mínimo 80 %\)/);
  assert.match(body, /No aprobado/);
});

test('sin informe de cobertura muestra "No disponible" y el estado general falla', () => {
  const body = buildReport({ ...base, coverageXml: null });
  assert.match(body, /Cobertura \| ❌ No disponible/);
  assert.match(body, /## Informe de calidad: ❌ No aprobado/);
});

test('el estado general es aprobado solo si todas las filas pasan', () => {
  assert.match(buildReport(base), /## Informe de calidad: ✅ Aprobado/);
  for (const key of ['lint', 'analyse', 'tests', 'sonar']) {
    const body = buildReport({ ...base, steps: { ...base.steps, [key]: 'failure' } });
    assert.match(body, /No aprobado/, key);
  }
});

test('una verificación omitida indica la causa', () => {
  const body = buildReport({ ...base, steps: { lint: 'failure', analyse: 'skipped', tests: 'skipped', sonar: 'skipped' }, junitXml: null, coverageXml: null });
  assert.match(body, /Análisis estático \(Larastan\) \| ❌ No se ejecutó: una verificación anterior falló/);
  assert.match(body, /Tests \| ❌ No se ejecutó/);
});

test('si el job se agotó o se canceló, ninguna fila queda aprobada y se explica', () => {
  const body = buildReport({ ...base, jobResult: 'cancelled', steps: {}, junitXml: null, coverageXml: null });
  assert.match(body, /No aprobado/);
  assert.match(body, /tiempo agotado o cancelada/);
  assert.doesNotMatch(body, /✅ Superado/);
});

test('si falta acceso al análisis de calidad lo dice y no queda aprobado', () => {
  const body = buildReport({
    ...base,
    steps: { access: 'failure', lint: 'skipped', analyse: 'skipped', tests: 'skipped', sonar: 'skipped' },
    junitXml: null,
    coverageXml: null,
  });
  assert.match(body, /No aprobado/);
  assert.match(body, /Quality Gate \(SonarQube Cloud\) \| ❌ No se ejecutó: falta acceso al análisis de calidad \(secreto SONAR_TOKEN\)/);
});

test('incluye enlaces al detalle de Sonar y al registro completo', () => {
  const body = buildReport(base);
  assert.match(body, /\[ver detalle\]\(https:\/\/sonarcloud\.io\/dashboard\?id=x&pullRequest=7\)/);
  assert.match(body, /\[Registro completo de la ejecución\]\(https:\/\/github\.com\/o\/r\/actions\/runs\/1\)/);
});

test('muestra el commit abreviado', () => {
  assert.match(buildReport(base), /Commit: `abc1234`/);
});

// Spec 011: sección "Monitoreo" (contracts/comentario-monitoreo.md).

test('la sección Monitoreo muestra las cuatro métricas con unidad y coma decimal', () => {
  const body = buildReport(base);
  assert.match(body, /### Monitoreo \(prueba de carga de 60 s\)/);
  assert.match(body, /\| Métrica \| Valor \|/);
  assert.match(body, /\| Latencia p95 \| 182,4 ms \|/);
  assert.match(body, /\| Tasa de errores \| 0,0 % \|/);
  assert.match(body, /\| Peticiones por segundo \| 14,8 \|/);
  assert.match(body, /\| Memoria máxima \| 96,3 MB \|/);
});

test('la sección Monitoreo va después de la tabla de verificaciones', () => {
  const body = buildReport(base);
  assert.ok(body.indexOf('### Monitoreo') > body.indexOf('| Quality Gate (SonarQube Cloud)'));
  assert.ok(body.indexOf('### Monitoreo') < body.indexOf('[Registro completo de la ejecución]'));
});

test('un valor null se muestra como "sin datos" y nunca como 0', () => {
  const monitoring = { ...fxJson('monitoreo-ok.json'), metrics: { p95_ms: null, error_rate_pct: null, rps: null, memory_max_mb: null } };
  const section = buildMonitoringSection({ monitoring, monitoringResult: 'success', panelUrl: null }).text;
  assert.match(section, /\| Latencia p95 \| sin datos \|/);
  assert.match(section, /\| Tasa de errores \| sin datos \|/);
  assert.match(section, /\| Peticiones por segundo \| sin datos \|/);
  assert.match(section, /\| Memoria máxima \| sin datos \|/);
  assert.doesNotMatch(section, /\| 0,0/);
});

test('valores altos de latencia o errores no cambian la aprobación', () => {
  const monitoring = { ...fxJson('monitoreo-ok.json'), metrics: { p95_ms: 5000, error_rate_pct: 50, rps: 1, memory_max_mb: 900 } };
  const body = buildReport({ ...base, monitoring });
  assert.match(body, /## Informe de calidad: ✅ Aprobado/);
  assert.match(body, /\| Latencia p95 \| 5000,0 ms \|/);
  assert.match(body, /\| Tasa de errores \| 50,0 % \|/);
});

test('sin monitoreo.json y job fallido: no aprobado con el motivo genérico', () => {
  const body = buildReport({ ...base, monitoring: null, monitoringResult: 'failure', panelUrl: null });
  assert.match(body, /## Informe de calidad: ❌ No aprobado/);
  assert.match(body, /### Monitoreo\n\nNo se ejecutó: el job de monitoreo no generó resultados\. Sin métricas en este commit\./);
});

test('sin monitoreo.json y job cancelado: no aprobado por tiempo agotado', () => {
  const body = buildReport({ ...base, monitoring: null, monitoringResult: 'cancelled', panelUrl: null });
  assert.match(body, /No aprobado/);
  assert.match(body, /No se ejecutó: tiempo agotado\. Sin métricas en este commit\./);
});

test('con status error: no aprobado con el motivo del archivo', () => {
  const body = buildReport({ ...base, monitoring: fxJson('monitoreo-error.json'), monitoringResult: 'success', panelUrl: null });
  assert.match(body, /No aprobado/);
  assert.match(body, /No se ejecutó: La aplicación no respondió en \/estado en 120 s\. Sin métricas en este commit\./);
  assert.doesNotMatch(body, /Latencia p95/);
});

test('un job de monitoreo no exitoso impide la aprobación aunque el JSON sea correcto', () => {
  for (const monitoringResult of ['failure', 'cancelled', 'skipped', undefined]) {
    const body = buildReport({ ...base, monitoringResult });
    assert.match(body, /No aprobado/, String(monitoringResult));
  }
});

test('con panelUrl enlaza la captura del panel', () => {
  assert.match(buildReport(base), /Captura del panel: \[panel\.png\]\(https:\/\/github\.com\/o\/r\/actions\/runs\/1\/artifacts\/42\)/);
});

test('sin captura indica el motivo y no afecta a la aprobación', () => {
  const monitoring = { ...fxJson('monitoreo-ok.json'), panel: { available: false, reason: 'Grafana no respondió' } };
  const body = buildReport({ ...base, monitoring, panelUrl: null });
  assert.match(body, /Captura del panel: no disponible \(Grafana no respondió\)/);
  assert.match(body, /✅ Aprobado/);
});

test('sin panelUrl aunque la captura exista, se indica que no está disponible', () => {
  const body = buildReport({ ...base, panelUrl: null });
  assert.match(body, /Captura del panel: no disponible \(sin enlace a la captura\)/);
  assert.match(body, /✅ Aprobado/);
});

test('el informe con monitoreo conserva el marcador en la primera línea', () => {
  assert.equal(buildReport({ ...base, monitoring: null, monitoringResult: 'failure' }).split('\n')[0], MARKER);
});

function fakeGithub(existing) {
  const calls = { created: [], updated: [] };
  return {
    calls,
    paginate: async () => existing,
    rest: {
      issues: {
        listComments: () => {},
        createComment: async (args) => calls.created.push(args),
        updateComment: async (args) => calls.updated.push(args),
      },
    },
  };
}
const ctx = { repo: { owner: 'o', repo: 'r' }, issue: { number: 7 } };

test('publish crea el comentario si no existe', async () => {
  const github = fakeGithub([]);
  await publish({ github, context: ctx, body: `${MARKER}\nhola` });
  assert.equal(github.calls.created.length, 1);
  assert.equal(github.calls.updated.length, 0);
});

test('publish actualiza el comentario del bot si ya existe, sin crear otro', async () => {
  const github = fakeGithub([
    { id: 5, body: 'otro comentario', user: { login: 'persona' } },
    { id: 9, body: `${MARKER}\nviejo`, user: { login: 'github-actions[bot]' } },
  ]);
  await publish({ github, context: ctx, body: `${MARKER}\nnuevo` });
  assert.equal(github.calls.created.length, 0);
  assert.equal(github.calls.updated.length, 1);
  assert.equal(github.calls.updated[0].comment_id, 9);
});

test('publish ignora comentarios de personas que copien el marcador', async () => {
  const github = fakeGithub([{ id: 3, body: `${MARKER}\nfalso`, user: { login: 'persona' } }]);
  await publish({ github, context: ctx, body: `${MARKER}\nnuevo` });
  assert.equal(github.calls.created.length, 1);
  assert.equal(github.calls.updated.length, 0);
});
