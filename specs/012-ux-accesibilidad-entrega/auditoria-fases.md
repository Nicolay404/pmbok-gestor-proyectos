# Auditoría de accesibilidad y usabilidad: fases y administración

Alcance: vistas de Inicio, Planificación, Ejecución, Seguimiento y control, Cierre, usuarios, configuración y bitácora de auditoría. Criterios: heurísticas de Nielsen y WCAG 2.2 AA. Rama `012-accesibilidad-fases`.

## 1. Método

1. **Revisión automática con axe-core** (reglas `wcag2a`, `wcag2aa`, `wcag21a`, `wcag21aa`, `wcag22aa` y `best-practice`) sobre la app en Docker con los datos de demostración, con Chrome y `playwright-core` instalados **fuera del repo** (no hay dependencias nuevas de producción ni de desarrollo). Script reproducible en el apéndice.
2. Recorrido: 6 proyectos de demostración × 26 rutas de fase + 8 rutas fijas, como Superadmin, a 1280 px y a 768 px (movimiento reducido emulado para no medir colores intermedios de las animaciones de entrada).
3. Segunda pasada con los **diálogos nativos abiertos** (`showModal`) como Superadmin (1280) y como gerente (1280 y 768): 58 diálogos.
4. Tercera pasada con **formularios enviados vacíos** (usuarios, plantilla, estados, categorías de riesgo) para revisar los errores junto al campo.
5. Revisión manual de teclado, foco, tablas, estados vacíos y heurísticas de Nielsen.

## 2. Resultado

| Medición | Antes | Después |
|---|---|---|
| Páginas × anchos auditados | 328 × 2 | 328 × 2 |
| Violaciones axe | 4 tipos, más de 100 apariciones | **0** |
| Diálogos abiertos con violaciones | n/d | 0 de 58 |
| Formularios con errores, con violaciones | n/d | 0 |

Las rutas de Cierre responden 404 en los proyectos que no están en esa fase: es el comportamiento esperado del flujo estricto, no un defecto.

## 3. Hallazgos y correcciones

| # | Criterio | Hallazgo | Corrección | Archivo |
|---|---|---|---|---|
| 1 | WCAG 1.4.3 contraste | Los enlaces "Metas y umbrales CMI" y "Diseños por rol CMI" usaban clases antiguas (`text-texto`) sobre el menú morado oscuro: contraste 1,86:1 en más de 30 páginas | Usan `sidebar-link` y `sidebar-link--active` como el resto del menú | `layouts/app.blade.php` (**ajeno**) |
| 2 | WCAG 4.1.2 / 3.1.1 | La paginación de la bitácora mostraba claves sin traducir (`pagination.previous`) como `aria-label`: faltaba `lang/es` y la vista por defecto es inglesa y fuera de paleta | `lang/es` (paginación, validación, auth, contraseñas) y vista propia `vendor/pagination/tailwind.blade.php` con nav etiquetado, `aria-current`, anterior y siguiente deshabilitados accesibles y objetivos de 44 px | `lang/es/*`, `views/vendor/pagination/` (**ajenos**) |
| 3 | WCAG 2.1.1 teclado | Regiones con desplazamiento (matriz RACI, incidentes, registros de horas a 768 px) inaccesibles con teclado | `role="region" tabindex="0" aria-label="..."` | `planning/raci/index`, `execution/incidents`, `execution/work-logs` |
| 4 | Landmarks únicos | La tabla de interesados repetía `aria-labelledby` y duplicaba el landmark | `aria-label="Tabla de interesados"` | `stakeholders/partials/table` |
| 5 | WCAG 1.3.1 / Nielsen 6 | Tablas de usuarios y bitácora sin `caption` | `<caption class="sr-only">` descriptivo | `users/index`, `audit-logs/index` |

Los hallazgos 1 y 2 tocan archivos de otra área o compartidos: van en commits aparte y se avisan en el PR.

## 4. Verificación manual

| Tema | Resultado |
|---|---|
| Diálogos nativos | Abren con `showModal`, el foco entra al diálogo (en acciones destructivas, en "Cancelar"), Escape cierra y el foco vuelve al disparador. Con errores de validación el diálogo se reabre |
| Formularios | Errores junto al campo con `aria-invalid`, `aria-describedby` y `role="alert"`; `autocomplete` donde aplica; etiquetas visibles |
| Tablas | `caption`, `scope` en encabezados, con scroll en `region` enfocable a menos de 768 px |
| Filtros | Chips de enlaces con `aria-current` |
| Radios y checkboxes | Objetivo táctil de 44 px |
| Arrastrar (WCAG 2.5.7) | Las vistas de fases no exigen arrastre; el tablero Kanban cambia de estado con botones. El arrastre solo existe en la personalización del CMI (área de la rama `012-demo-cmi`) |
| Nielsen 1 (estado) | Insignias de estado de fase, avisos de éxito y declaraciones ("Sin incidentes por ahora") visibles |
| Nielsen 5 (prevención) | Confirmaciones en diálogo para acciones destructivas y bloqueos con motivo cuando el flujo estricto impide avanzar |
| Nielsen 6 (reconocimiento) | Menú lateral con el módulo activo marcado, migas y títulos coherentes |
| Estados vacíos | Cada lista muestra un mensaje y la acción siguiente |

## 5. Notas para otras áreas (no modificadas aquí)

- **Mejora visual (María Paula):** en la pantalla de inicio de sesión axe reporta contraste 1,1:1 en el texto "Estándar PMBOK 7.ª edición". Es un **falso positivo verificado con captura** (texto claro sobre degradado morado, que axe no sabe calcular). Conviene fijar un fondo sólido bajo ese texto si se quiere una revisión automática limpia.
- **Demo y CMI (Rafaella):** la personalización del CMI usa arrastre; debe ofrecer alternativa con botones (WCAG 2.5.7) y no se revisó aquí.

## 6. Límites

axe detecta una parte de los problemas (alrededor de un tercio). Esta auditoría no sustituye una prueba con lector de pantalla ni con usuarios reales.

## Apéndice: script de la revisión automática

Fuera del repo: `npm i playwright-core axe-core`, app en `http://localhost:8000`, variable `SEEDER` con la ruta de `UserSeeder.php` (de ahí sale la contraseña de demostración) y `node audit.cjs salida.json`.

```js
// Revisión automática de accesibilidad (axe-core) de las vistas del área "fases y administración".
// Uso: node audit.cjs <salida.json>   (app en http://localhost:8000, Chrome instalado)
const { chromium } = require('playwright-core');
const fs = require('node:fs');
const path = require('node:path');
const axeSource = fs.readFileSync(require.resolve('axe-core/axe.min.js'), 'utf8');
const BASE = 'http://localhost:8000';
const seeder = fs.readFileSync(process.env.SEEDER, 'utf8');
const PASSWORD = seeder.match(/DEMO_PASSWORD = '([^']+)'/)[1];
const PATTERNS = [
  'proyectos/{p}/acta', 'proyectos/{p}/interesados',
  'proyectos/{p}/planificacion', 'proyectos/{p}/planificacion/alcance', 'proyectos/{p}/planificacion/calidad',
  'proyectos/{p}/planificacion/comunicaciones', 'proyectos/{p}/planificacion/cronograma', 'proyectos/{p}/planificacion/equipo',
  'proyectos/{p}/planificacion/lineas-base', 'proyectos/{p}/planificacion/presupuesto', 'proyectos/{p}/planificacion/raci',
  'proyectos/{p}/planificacion/riesgos',
  'proyectos/{p}/ejecucion', 'proyectos/{p}/ejecucion/entregas', 'proyectos/{p}/ejecucion/incidentes',
  'proyectos/{p}/ejecucion/registros', 'proyectos/{p}/ejecucion/tablero',
  'proyectos/{p}/seguimiento', 'proyectos/{p}/seguimiento/cambios', 'proyectos/{p}/seguimiento/lecciones',
  'proyectos/{p}/seguimiento/riesgos', 'proyectos/{p}/seguimiento/valor-ganado', 'proyectos/{p}/seguimiento/versiones',
  'proyectos/{p}/cierre', 'proyectos/{p}/cierre/informe', 'proyectos/{p}/cierre/lecciones',
];
const FIXED = ['usuarios', 'usuarios/crear', 'auditoria', 'configuracion/categorias-riesgo', 'configuracion/estados', 'configuracion/plantilla', 'configuracion/plantilla/crear'];

(async () => {
  const browser = await chromium.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: true });
  const out = [];
  for (const width of [1280, 768]) {
    const ctx = await browser.newContext({ viewport: { width, height: 900 }, locale: 'es-EC' });
    const page = await ctx.newPage();
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await page.goto(`${BASE}/iniciar-sesion`);
    await page.fill('input[name=email]', 'pmo@pmbok.local');
    await page.fill('input[name=password]', PASSWORD);
    await Promise.all([page.waitForNavigation(), page.click('button[type=submit]')]);
    await page.goto(`${BASE}/proyectos`);
    const ids = [...new Set((await page.content()).match(/\/proyectos\/[a-f0-9]{24}/g) || [])].map((s) => s.split('/')[2]);
    await page.goto(`${BASE}/usuarios`);
    const uid = ((await page.content()).match(/\/usuarios\/([a-f0-9]{24})\/editar/) || [])[1];
    const urls = [...FIXED];
    if (uid) urls.push(`usuarios/${uid}/editar`);
    for (const id of ids) for (const pat of PATTERNS) urls.push(pat.replace('{p}', id));
    for (const url of urls) {
      const res = await page.goto(`${BASE}/${url}`, { waitUntil: 'load' }).catch(() => null);
      const status = res ? res.status() : 0;
      if (status !== 200) { out.push({ width, url, status, violations: [] }); continue; }
      await page.waitForTimeout(700);
      await page.addScriptTag({ content: axeSource });
      const r = await page.evaluate(() => axe.run(document, { runOnly: { type: 'tag', values: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa', 'best-practice'] } }));
      out.push({ width, url: url.replace(/[a-f0-9]{24}/, '{id}'), status, violations: r.violations.map((v) => ({ id: v.id, impact: v.impact, help: v.help, nodes: v.nodes.length, sample: v.nodes.slice(0, 2).map((n) => ({ target: n.target.join(' '), html: n.html.slice(0, 160), msg: (n.any[0] || n.all[0] || n.none[0] || {}).message })) })) });
    }
    await ctx.close();
  }
  await browser.close();
  fs.writeFileSync(process.argv[2], JSON.stringify(out, null, 1));
  console.log('páginas:', out.length);
})().catch((e) => { console.error(e); process.exit(1); });
```
