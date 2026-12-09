// Ejecutar con: node --test .github/scripts/
// Comprueba el panel versionado de Grafana (specs/011-observabilidad/data-model.md §4, FR-014).
// Ruta: PANEL_JSON, o src/ del repositorio (runner de CI), o /var/www/html (contenedor app).
const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');

const RELATIVE = path.join('monitoring', 'grafana', 'dashboards', 'pmbok.json');
const candidates = [
  process.env.PANEL_JSON,
  path.join(__dirname, '..', '..', 'src', RELATIVE),
  path.join('/var/www/html', RELATIVE),
].filter(Boolean);

let cached = null;
function loadDashboard() {
  if (cached) return cached;
  const found = candidates.find((file) => fs.existsSync(file));
  assert.ok(found, `No se encontró el panel pmbok.json. Rutas probadas: ${candidates.join(', ')}`);
  cached = JSON.parse(fs.readFileSync(found, 'utf8'));
  return cached;
}

function allPanels(dashboard) {
  const out = [];
  const walk = (panels) => {
    for (const panel of panels || []) {
      out.push(panel);
      walk(panel.panels);
    }
  };
  walk(dashboard.panels);
  return out;
}

function exprs(panel) {
  return (panel.targets || []).map((target) => String(target.expr || '')).filter(Boolean);
}

function findPanel(predicate) {
  return allPanels(loadDashboard()).find((panel) => exprs(panel).some((expr) => predicate(expr, panel)));
}

test('el panel tiene el uid y el título fijos', () => {
  const dashboard = loadDashboard();
  assert.equal(dashboard.uid, 'pmbok-app');
  assert.equal(dashboard.title, 'PMBOK · Aplicación');
});

test('hay un panel de peticiones por segundo', () => {
  const panel = findPanel((expr) => /rate\(\s*pmbok_http_request_duration_seconds_count/.test(expr) && !/status\s*=~/.test(expr));
  assert.ok(panel, 'Falta un panel con rate(pmbok_http_request_duration_seconds_count[...])');
});

test('hay paneles de latencia p50 y p95', () => {
  const p50 = findPanel((expr) => /histogram_quantile\(\s*0?\.50*\s*,/.test(expr) && /pmbok_http_request_duration_seconds_bucket/.test(expr));
  const p95 = findPanel((expr) => /histogram_quantile\(\s*0?\.950*\s*,/.test(expr) && /pmbok_http_request_duration_seconds_bucket/.test(expr));
  assert.ok(p50, 'Falta la latencia p50 (histogram_quantile(0.5, ...))');
  assert.ok(p95, 'Falta la latencia p95 (histogram_quantile(0.95, ...))');
});

test('hay un panel de tasa de errores 5xx', () => {
  const panel = findPanel((expr) => /pmbok_http_request_duration_seconds_count\{[^}]*status\s*=~\s*"5\.\."/.test(expr));
  assert.ok(panel, 'Falta un panel con status=~"5.."');
});

test('hay un panel de memoria de la aplicación', () => {
  const panel = findPanel((expr) => /container_memory_working_set_bytes/.test(expr));
  assert.ok(panel, 'Falta un panel con container_memory_working_set_bytes');
});

test('hay una tabla de rutas más lentas por route', () => {
  const panel = findPanel(
    (expr, candidate) => candidate.type === 'table' && /histogram_quantile/.test(expr) && /by\s*\([^)]*\broute\b/.test(expr),
  );
  assert.ok(panel, 'Falta una tabla con histogram_quantile agrupado por route');
});
