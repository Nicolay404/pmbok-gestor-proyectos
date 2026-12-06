// Ejecutar con: node --test .github/scripts/
const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { buildReport, publish, MARKER } = require('./informe-pr.cjs');

const fx = (name) => fs.readFileSync(path.join(__dirname, 'fixtures', name), 'utf8');

const base = {
  sha: 'abc1234def',
  runUrl: 'https://github.com/o/r/actions/runs/1',
  sonarUrl: 'https://sonarcloud.io/dashboard?id=x&pullRequest=7',
  jobResult: 'success',
  steps: { lint: 'success', analyse: 'success', tests: 'success', sonar: 'success' },
  junitXml: fx('junit-ok.xml'),
  coverageXml: fx('coverage.xml'),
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
