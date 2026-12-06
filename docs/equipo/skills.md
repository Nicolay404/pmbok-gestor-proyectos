# Skills del proyecto

Las skills amplían a los agentes con conocimiento especializado. Son instrucciones de terceros: se revisan antes de usarlas y no sustituyen a Spec Kit ni a `AGENTS.md`.

## Dónde viven

| Ruta | Agentes |
|---|---|
| `.claude/skills/` | Claude Code |
| `.agents/skills/` | Codex CLI y Antigravity CLI (ruta universal) |
| `skills-lock.json` | Origen, commit y hash de cada skill externa |

Las skills se instalan como **copia** (`--copy`), no como enlace simbólico, porque los enlaces dan problemas en Windows.

## Skills instaladas

| Skill | Origen | Etapa | Uso |
|---|---|---|---|
| `speckit-*` (9) | Spec Kit (`specify init`) | Todo el ciclo | constitution, specify, clarify, plan, checklist, tasks, analyze, implement, converge |
| `pmbok-project-management` | `zzafergok/skills` | specify, clarify (004 a 010) | Entregables, terminología y dominios PMBOK 7. Verificar que use la 7.ª edición. |
| `senior-architect` | `alirezarezvani/claude-skills` | plan (001, 003, 008, 010, 011) | Arquitectura, ADR, modelo de datos, diagramas Mermaid. Incluye scripts Python locales sin acceso a red. |
| `frontend-design` | `anthropics/skills` | plan e implement de vistas | Dirección visual, sistema de diseño, componentes. |
| `modern-web-guidance` | `GoogleChrome/modern-web-guidance` | implement (HTML, CSS, JS cliente) | Formularios, tablas, diálogos, accesibilidad WCAG, rendimiento. Usa `npx modern-web-guidance search`. |
| `canvas-design` | `anthropics/skills` | material visual | Diagramas, portadas y piezas para el video. Pesa unos 5 MB por sus fuentes. |
| `chrome-extensions` | `GoogleChrome/modern-web-guidance` | solo si aplica | Extensiones de Chrome con Manifest V3. No interviene en la app Laravel; queda disponible por decisión del equipo. |
| `find-skills` | `vercel-labs/skills` | cuando haga falta | Buscar skills nuevas antes de proponerlas al equipo. |

## Restaurar, añadir o actualizar

```powershell
# Restaurar (después de clonar o si faltan)
npx skills install

# Añadir una skill nueva: siempre para los cuatro agentes y como copia
npx skills add <owner>/<repo> --skill <nombre> -a claude-code -a codex -a antigravity --copy -y

# Ver qué hay
npx skills list
```

Reglas:

1. Proponer la skill en un PR `chore/skill-<nombre>` explicando qué problema resuelve y en qué etapa. No instalar por acumulación.
2. Revisar su `SKILL.md` y sus scripts antes del PR (red, archivos que toca, comandos).
3. No actualizar skills cerca de una entrega sin revisar el diff.
4. Los agentes no instalan ni actualizan skills por su cuenta (regla de `AGENTS.md`).

## Integraciones de Spec Kit

Instaladas: `claude` (por defecto), `codex` (modo skills) y `agy` (Antigravity), con scripts en Python (`--script py`) para que funcionen igual en Windows, macOS y Linux.

`agy` se instaló con `--force` porque Spec Kit no la declara segura junto a otras integraciones: Codex y Antigravity escriben las mismas skills en `.agents/skills/speckit-*`. Se revisó la diferencia y solo cambia cómo el texto de cada skill menciona a las demás (`$speckit-plan` frente a `/speckit-plan`); el comportamiento es el mismo y cada agente se invoca con su propia sintaxis. Consecuencias:

- `specify integration status` muestra el error `unsafe-multi-install` y "Modified managed files: 9". Es esperado.
- **No** ejecutes `specify integration uninstall codex` ni `uninstall agy`: borraría las skills que usa el otro agente.
- Para actualizar Spec Kit, hacerlo en una rama `chore/` y reinstalar al final `agy --force`, revisando el diff.

Gemini CLI ya no se usa (Antigravity CLI lo reemplaza), por eso no hay integración `gemini` ni archivo `GEMINI.md`.

```powershell
specify integration status   # comprobar
```

No volver a ejecutar `specify init` ni editar a mano `.specify/scripts`, `.specify/templates` o las carpetas `speckit-*`.
