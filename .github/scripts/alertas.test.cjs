// Comprueba las reglas de alerta aprovisionadas (spec 011, contracts/alertas.md, data-model.md §5).
// Node no trae un parser de YAML y no se añaden dependencias: se buscan los campos en el texto de cada regla.
const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');

// En el repositorio las reglas están en src/; dentro del contenedor, src/ es /var/www/html.
const RELATIVE = path.join('monitoring', 'grafana', 'provisioning', 'alerting', 'rules.yaml');
const RULES_FILE = [path.join(__dirname, '..', '..', 'src', RELATIVE), path.join('/var/www/html', RELATIVE)].find((file) => fs.existsSync(file));

function loadRules() {
  const text = fs.readFileSync(RULES_FILE, 'utf8');
  const chunks = text.split(/^\s*- uid:\s*/m).slice(1);
  return chunks.map((chunk) => ({ uid: chunk.split(/\r?\n/)[0].trim(), text: chunk }));
}

const field = (rule, name) => {
  const match = rule.text.match(new RegExp(`^\\s*${name}:\\s*(.+)$`, 'm'));
  return match ? match[1].trim().replace(/^["']|["']$/g, '') : null;
};

test('existen exactamente las dos reglas del contrato', () => {
  assert.deepEqual(loadRules().map((r) => r.uid).sort(), ['pmbok-errores-5xx', 'pmbok-latencia-p95']);
});

test('cada regla usa la métrica de la app con ventana de 1 minuto', () => {
  for (const rule of loadRules()) {
    assert.match(rule.text, /pmbok_http_request_duration_seconds/, rule.uid);
    assert.match(rule.text, /\[1m\]/, rule.uid);
  }
});

test('cada regla espera 5 minutos antes de disparar', () => {
  for (const rule of loadRules()) assert.equal(field(rule, 'for'), '5m', rule.uid);
});

test('sin datos no alerta y un error de consulta sí se señala', () => {
  for (const rule of loadRules()) {
    assert.equal(field(rule, 'noDataState'), 'OK', rule.uid);
    assert.equal(field(rule, 'execErrState'), 'Error', rule.uid);
  }
});

test('los umbrales son 0.05 para errores y 1 para latencia p95', () => {
  const byUid = Object.fromEntries(loadRules().map((r) => [r.uid, r]));
  assert.match(byUid['pmbok-errores-5xx'].text, /params:\s*\[\s*0\.05\s*\]/);
  assert.match(byUid['pmbok-latencia-p95'].text, /params:\s*\[\s*1\s*\]/);
});

test('el error mide solo las respuestas 5xx y la latencia usa el histograma', () => {
  const byUid = Object.fromEntries(loadRules().map((r) => [r.uid, r]));
  assert.match(byUid['pmbok-errores-5xx'].text, /status=~\\?"5\.\./);
  assert.match(byUid['pmbok-latencia-p95'].text, /histogram_quantile\(0\.95/);
});

test('las reglas enlazan al panel pmbok-app', () => {
  for (const rule of loadRules()) {
    assert.match(rule.text, /__dashboardUid__:\s*pmbok-app/, rule.uid);
    assert.match(rule.text, /__panelId__:/, rule.uid);
  }
});
