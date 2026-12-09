// Arma y publica el comentario único de calidad del PR (contrato: specs/001-base-y-ci/contracts/comentario-pr.md).
// Sección Monitoreo: specs/011-observabilidad/contracts/comentario-monitoreo.md.
const MARKER = '<!-- informe-calidad -->';
const MAX_FALLIDOS = 10;
const MIN_COBERTURA = 80;
const BOT = 'github-actions[bot]';

function parseJunit(xml) {
  if (!xml) return null;
  const result = { passed: 0, failed: 0, skipped: 0, failedNames: [] };
  const re = /<testcase\b([^>]*?)(?:\/>|>([\s\S]*?)<\/testcase>)/g;
  let match;
  while ((match = re.exec(xml)) !== null) {
    const name = (/\bname="([^"]*)"/.exec(match[1]) || [])[1] || 'sin nombre';
    const className = (/\bclassname="([^"]*)"/.exec(match[1]) || [])[1];
    const inner = match[2] || '';
    if (/<(failure|error)\b/.test(inner)) {
      result.failed += 1;
      result.failedNames.push(className ? `${className.split('.').pop()} > ${decode(name)}` : decode(name));
    } else if (/<skipped\b/.test(inner)) {
      result.skipped += 1;
    } else {
      result.passed += 1;
    }
  }
  return result;
}

function decode(text) {
  return text.replace(/&quot;/g, '"').replace(/&apos;/g, "'").replace(/&lt;/g, '<').replace(/&gt;/g, '>').replace(/&amp;/g, '&');
}

function parseCoverage(xml) {
  if (!xml) return null;
  const tag = /<metrics\b[^>]*\bfiles="[^"]*"[^>]*>/.exec(xml);
  if (!tag) return null;
  const statements = Number((/\bstatements="(\d+)"/.exec(tag[0]) || [])[1]);
  const covered = Number((/\bcoveredstatements="(\d+)"/.exec(tag[0]) || [])[1]);
  if (!statements) return null;
  return (covered / statements) * 100;
}

function percent(value) {
  return `${value.toFixed(1).replace('.', ',')} %`;
}

function plural(n, singular, pluralForm) {
  return n === 1 ? singular : pluralForm;
}

function reasonNotRun(outcome, jobResult) {
  if (jobResult === 'cancelled') return 'tiempo agotado o cancelada';
  if (outcome === 'skipped') return 'una verificación anterior falló';
  return 'sin resultado';
}

function simpleRow(label, outcome, jobResult, okText, failText) {
  if (outcome === 'success') return { ok: true, line: `| ${label} | ✅ ${okText} |` };
  if (outcome === 'failure') return { ok: false, line: `| ${label} | ❌ ${failText} |` };
  return { ok: false, line: `| ${label} | ❌ No se ejecutó: ${reasonNotRun(outcome, jobResult)} |` };
}

function decimal(value, unit) {
  if (value === null || value === undefined || !Number.isFinite(Number(value))) return 'sin datos';
  return `${Number(value).toFixed(1).replace('.', ',')}${unit}`;
}

function monitoringFailureReason(monitoring, monitoringResult) {
  if (monitoring) return String(monitoring.reason || 'motivo desconocido').replace(/\.+$/, '');
  if (monitoringResult === 'cancelled') return 'tiempo agotado';
  return 'el job de monitoreo no generó resultados';
}

// Devuelve el texto de la sección y si el monitoreo permite aprobar (FR-010, FR-011).
// Los valores de las métricas nunca cambian la aprobación.
function buildMonitoringSection({ monitoring, monitoringResult, panelUrl }) {
  const measured = Boolean(monitoring) && monitoring.status === 'ok';
  const ok = measured && monitoringResult === 'success';

  if (!measured) {
    const reason = monitoringFailureReason(monitoring, monitoringResult);
    return { ok, text: ['### Monitoreo', '', `No se ejecutó: ${reason}. Sin métricas en este commit.`].join('\n') };
  }

  const metrics = monitoring.metrics || {};
  const seconds = monitoring.window && monitoring.window.seconds;
  const panel = monitoring.panel || {};
  let capture;
  if (panel.available && panelUrl) {
    capture = `Captura del panel: [panel.png](${panelUrl})`;
  } else {
    capture = `Captura del panel: no disponible (${panel.available ? 'sin enlace a la captura' : panel.reason || 'motivo desconocido'})`;
  }

  const text = [
    seconds ? `### Monitoreo (prueba de carga de ${seconds} s)` : '### Monitoreo',
    '',
    '| Métrica | Valor |',
    '|---|---|',
    `| Latencia p95 | ${decimal(metrics.p95_ms, ' ms')} |`,
    `| Tasa de errores | ${decimal(metrics.error_rate_pct, ' %')} |`,
    `| Peticiones por segundo | ${decimal(metrics.rps, '')} |`,
    `| Memoria máxima | ${decimal(metrics.memory_max_mb, ' MB')} |`,
    '',
    capture,
  ].join('\n');
  return { ok, text };
}

function buildReport(input) {
  const { sha, runUrl, sonarUrl, jobResult, junitXml, coverageXml } = input;
  const steps = input.steps || {};

  const tests = parseJunit(junitXml);
  const coverage = parseCoverage(coverageXml);

  const lint = simpleRow('Formato (Pint)', steps.lint, jobResult, 'Sin cambios', 'Hay archivos sin formatear');
  const analyse = simpleRow('Análisis estático (Larastan)', steps.analyse, jobResult, 'Sin errores', 'Se encontraron errores');

  let testsRow;
  if (tests) {
    const detail = `${tests.passed} ${plural(tests.passed, 'pasado', 'pasados')} · ${tests.failed} ${plural(tests.failed, 'fallido', 'fallidos')} · ${tests.skipped} ${plural(tests.skipped, 'omitido', 'omitidos')}`;
    const ok = tests.failed === 0 && steps.tests === 'success';
    testsRow = { ok, line: `| Tests | ${ok ? '✅' : '❌'} ${detail} |` };
  } else {
    testsRow = { ok: false, line: `| Tests | ❌ No se ejecutó: ${reasonNotRun(steps.tests, jobResult)} |` };
  }

  let coverageRow;
  if (coverage === null) {
    coverageRow = { ok: false, line: '| Cobertura | ❌ No disponible |' };
  } else if (coverage < MIN_COBERTURA) {
    coverageRow = { ok: false, line: `| Cobertura | ❌ ${percent(coverage)} (mínimo ${MIN_COBERTURA} %) |` };
  } else {
    coverageRow = { ok: true, line: `| Cobertura | ✅ ${percent(coverage)} |` };
  }

  let gateRow;
  if (steps.access === 'failure') {
    gateRow = { ok: false, line: '| Quality Gate (SonarQube Cloud) | ❌ No se ejecutó: falta acceso al análisis de calidad (secreto SONAR_TOKEN) |' };
  } else if (steps.sonar === 'success') {
    gateRow = { ok: true, line: `| Quality Gate (SonarQube Cloud) | ✅ Superado · [ver detalle](${sonarUrl}) |` };
  } else if (steps.sonar === 'failure') {
    gateRow = { ok: false, line: `| Quality Gate (SonarQube Cloud) | ❌ No superado o análisis no completado · [ver detalle](${sonarUrl}) |` };
  } else {
    gateRow = { ok: false, line: `| Quality Gate (SonarQube Cloud) | ❌ No se ejecutó: ${reasonNotRun(steps.sonar, jobResult)} |` };
  }

  const rows = [lint, analyse, testsRow, coverageRow, gateRow];
  const monitoringSection = buildMonitoringSection({
    monitoring: input.monitoring || null,
    monitoringResult: input.monitoringResult,
    panelUrl: input.panelUrl || null,
  });
  const approved = rows.every((row) => row.ok) && jobResult === 'success' && steps.access !== 'failure' && monitoringSection.ok;

  const out = [
    MARKER,
    `## Informe de calidad: ${approved ? '✅ Aprobado' : '❌ No aprobado'}`,
    '',
    `Commit: \`${String(sha).slice(0, 7)}\``,
    '',
    '| Verificación | Resultado |',
    '|---|---|',
    ...rows.map((row) => row.line),
    '',
    monitoringSection.text,
  ];

  if (tests && tests.failed > 0) {
    const shown = tests.failedNames.slice(0, MAX_FALLIDOS);
    const rest = tests.failed - shown.length;
    out.push('', `<details><summary>Tests fallidos (${tests.failed})</summary>`, '', ...shown.map((name) => `- \`${name}\``));
    if (rest > 0) out.push(`- y ${rest} más`);
    out.push('', '</details>');
  }

  out.push('', `[Registro completo de la ejecución](${runUrl})`);
  return out.join('\n');
}

async function publish({ github, context, body }) {
  const { owner, repo } = context.repo;
  const issue_number = context.issue.number;
  const comments = await github.paginate(github.rest.issues.listComments, { owner, repo, issue_number, per_page: 100 });
  const existing = comments.find((comment) => comment.user && comment.user.login === BOT && comment.body && comment.body.startsWith(MARKER));

  if (existing) {
    await github.rest.issues.updateComment({ owner, repo, comment_id: existing.id, body });
  } else {
    await github.rest.issues.createComment({ owner, repo, issue_number, body });
  }
}

module.exports = { buildReport, buildMonitoringSection, publish, parseJunit, parseCoverage, MARKER };
