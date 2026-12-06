# Configuración del entorno (una sola vez por persona)

Referencia: Windows 11 con PowerShell. En macOS o Linux los comandos son los mismos salvo la instalación de herramientas.

## 1. Herramientas

| Herramienta | Versión | Para qué | Comprobar |
|---|---|---|---|
| Git | reciente | Control de versiones | `git --version` |
| Python | 3.11 o superior | Spec Kit y scripts del equipo | `python --version` |
| uv | reciente | Instalar `specify-cli` | `uv --version` |
| specify-cli | 1.4 o superior | CLI de Spec Kit (opcional para el día a día) | `specify version` |
| Node.js | 22.20 o superior | `npx skills` | `node --version` |
| Docker Desktop | reciente | Ejecutar la app, MongoDB, SonarQube, Prometheus y Grafana | `docker compose version` |
| Tu agente | | Claude Code, Codex CLI o Antigravity CLI (`agy` 1.0 o superior) | |
| GitHub CLI (opcional) | | Crear PR desde la terminal | `gh --version` |

No hace falta instalar PHP ni Composer: todo corre dentro de Docker.

```powershell
# Spec Kit (una vez por equipo, no por proyecto)
uv tool install specify-cli --from git+https://github.com/github/spec-kit.git
```

## 2. Clonar y preparar el repositorio

```powershell
git clone https://github.com/Nicolay404/pmbok-gestor-proyectos.git
cd pmbok-gestor-proyectos

# Activa los hooks del equipo (scripts/spec.py también lo hace la primera vez)
git config core.hooksPath .githooks

# Restaura exactamente las skills del equipo desde skills-lock.json
npx skills install

# Comprueba que todo está en orden
python scripts/agents_sync.py --check
python scripts/spec.py lista
specify integration status
```

Si `npx skills install` pregunta por agentes, elige los que uses. Las skills ya vienen versionadas en el repositorio, así que este paso solo es necesario si faltan o se actualizaron.

## 3. Comprobar que tu agente ve las reglas y las skills

Abre tu agente **en la raíz del repositorio** y pídele:

> Resume en 5 líneas las reglas de AGENTS.md sobre Git y dime qué skills `speckit-*` y del proyecto tienes disponibles.

| Agente | Lee las reglas desde | Skills desde | Comandos Spec Kit |
|---|---|---|---|
| Claude Code | `CLAUDE.md` → `AGENTS.md` | `.claude/skills/` | `/speckit-specify` |
| Codex CLI | `AGENTS.md` | `.agents/skills/` | `$speckit-specify` |
| Antigravity CLI | `AGENTS.md` | `.agents/skills/` | `/speckit-specify` |

Si tu agente no lista las skills, reinicia la sesión (en Antigravity, `/skills reload`; `agy inspect` muestra qué reglas y skills cargó).

**Si vienes de Gemini CLI:** al migrar con `agy` no copies ni crees un `GEMINI.md` en el repositorio. Antigravity lo leería junto con `AGENTS.md` y duplicaría las reglas; si aparece, el hook de commit lo mueve a `AGENTS.md` y lo elimina.

## 4. Configuración de Git recomendada

```powershell
git config user.name "Tu Nombre"
git config user.email "tu-correo@utpl.edu.ec"
git config pull.ff only          # evita merges accidentales al hacer pull en main
git config core.autocrlf false   # .gitattributes ya normaliza los finales de línea
```

## 5. Problemas comunes

| Síntoma | Causa | Solución |
|---|---|---|
| `git status` muestra cientos de archivos modificados sin cambios reales | Finales de línea CRLF | `git add --renormalize .` en una rama `chore/`, o vuelve a clonar. |
| `python` abre la Microsoft Store | Alias de Windows | Desactiva los alias de `python.exe` en Configuración → Aplicaciones → Alias de ejecución, o usa `py`. |
| El commit falla con un mensaje de `AGENTS.md` | Un agente escribió en `CLAUDE.md` o apareció un `GEMINI.md` | Revisa la sección "Pendiente de revisar" de `AGENTS.md`, `git add` y repite el commit. |
| `specify integration status` muestra "unsafe-multi-install" y 9 archivos modificados | Codex y Antigravity comparten `.agents/skills/speckit-*` | Es esperado (ver ADR-001). No ejecutes `specify integration upgrade` ni `uninstall` sin hablarlo. |
| El CI dice que la rama no está al día | Hay commits nuevos en `main` | `python scripts/spec.py pre-pr --push`. |
