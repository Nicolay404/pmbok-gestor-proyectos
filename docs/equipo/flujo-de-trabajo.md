# Flujo de trabajo del equipo

Guía para trabajar en paralelo con Spec Kit, varios agentes de IA y Git sin pisarnos. Las reglas que los agentes deben cumplir están resumidas en [`AGENTS.md`](../../AGENTS.md); este documento es la versión para personas.

## 1. Principios

1. **Una spec = un responsable = una rama `NNN-nombre` = una carpeta `specs/NNN-nombre/`.** Las 12 specs y sus nombres están fijados en el [roadmap](../roadmap.md); la asignación está en [`responsables.md`](responsables.md).
2. **`main` siempre funciona.** Nadie hace commit directo en `main`; todo entra por Pull Request revisado por otra persona.
3. **Antes de cada PR se trae lo último de `main`.** `scripts/spec.py pre-pr` lo hace y el CI lo comprueba.
4. **`AGENTS.md` es la fuente única para todos los agentes.** Claude Code, Codex y Antigravity leen las mismas reglas.
5. **Se especifica en paralelo, se implementa en cadena.** Las dependencias del roadmap obligan a integrar 001, 002, 003 y 004 en orden, pero la especificación y el plan de cualquier spec se pueden adelantar.

## 2. Ciclo de una spec, paso a paso

| Paso | Qué haces | Comando |
|---|---|---|
| 0 | Revisa en `responsables.md` que la spec es tuya y que sus dependencias están integradas o en curso. | `python scripts/spec.py lista` |
| 1 | Crea tu rama desde `main` actualizado. El script imprime el texto exacto para `specify`. | `python scripts/spec.py iniciar 004` |
| 2 | **Specify:** pega el texto en tu agente. Describe el qué y el por qué, sin tecnología. | `/speckit-specify SPECIFY_FEATURE_DIRECTORY=specs/004-fase-inicio ...` |
| 3 | **Clarify:** resuelve todas las marcas `[NEEDS CLARIFICATION]`. | `/speckit-clarify` |
| 4 | **Plan:** añade el prompt base de la sección 5 del roadmap. Aquí entra Laravel y MongoDB. | `/speckit-plan ...` |
| 5 | **Checklist** (recomendado en 004 a 010). | `/speckit-checklist` |
| 6 | **Tasks:** tests antes que código. | `/speckit-tasks` |
| 7 | **Analyze:** no sigas si hay inconsistencias críticas. | `/speckit-analyze` |
| 8 | **PR de especificación** (recomendado): integra spec, plan y tasks para que el equipo los revise temprano. | `python scripts/spec.py pre-pr --push` |
| 9 | **Implement:** solo si las dependencias ya están en `main`. Commits pequeños. | `/speckit-implement` |
| 10 | **Converge:** compara el código con los artefactos y registra lo pendiente. | `/speckit-converge` |
| 11 | **PR de implementación:** debe pasar el pipeline y la revisión. | `python scripts/spec.py pre-pr --push` |
| 12 | Tras el merge, actualiza tu fila en `responsables.md` (en el mismo PR o uno de `docs/`). | |

Los comandos de la tabla usan la sintaxis de Claude Code. Equivalencias:

| Agente | specify | plan | implement |
|---|---|---|---|
| Claude Code | `/speckit-specify` | `/speckit-plan` | `/speckit-implement` |
| Codex CLI | `$speckit-specify` | `$speckit-plan` | `$speckit-implement` |
| Antigravity CLI | `/speckit-specify` | `/speckit-plan` | `/speckit-implement` |

### Si retomas tu trabajo otro día o en otra PC

```powershell
python scripts/spec.py cambiar 004   # cambia a tu rama (aunque solo exista en GitHub) y apunta Spec Kit a tu carpeta
python scripts/spec.py estado        # artefactos, tareas hechas y cuántos commits de main te faltan
python scripts/spec.py actualizar    # trae main si te falta algo
```

`.specify/feature.json` es local (no se versiona): indica a Spec Kit qué spec estás trabajando en tu equipo. `iniciar` y `cambiar` lo escriben por ti.

## 3. Antes de abrir o actualizar un PR

```powershell
python scripts/spec.py pre-pr          # verifica y te dice qué hacer
python scripts/spec.py pre-pr --push   # además publica la rama
```

Qué hace, en orden:

1. Comprueba que no estás en `main` y que no tienes cambios sin commit.
2. `git fetch` y **merge** de `origin/main` en tu rama. Si hay conflictos, se detiene y lista los archivos.
3. Verifica la sincronización de `AGENTS.md`, que exista `spec.md` y que no queden `[NEEDS CLARIFICATION]`.
4. Ejecuta los tests (cuando la spec 001 configure el comando).
5. Publica la rama y te da el enlace o el comando `gh` para crear el PR.

Si le pides a tu agente que "abra el PR", `AGENTS.md` le obliga a ejecutar este comando antes.

**Conflictos:** resuélvelos en tu rama (tu agente puede ayudarte), ejecuta los tests, `git add` y `git commit`, y vuelve a correr `pre-pr`. Nunca uses `git push --force` ni rebase sobre una rama ya publicada.

## 4. Revisión y merge

- Cada PR necesita la aprobación de **una persona distinta** al responsable.
- El CI (`.github/workflows/flujo-equipo.yml`) bloquea el PR si la rama no incluye lo último de `main` o si faltan artefactos. Desde la spec 001 también corre el pipeline de calidad (tests, cobertura, SonarQube).
- Merge con **"Squash and merge"** para PR de implementación (un commit por spec en `main`) o **"Create a merge commit"** si quieren conservar el historial de la spec. Elijan una opción y manténganla.
- Configuración recomendada en GitHub (Settings → Branches → regla para `main`): requerir PR, 1 aprobación, checks en verde y "Require branches to be up to date before merging".

## 5. Archivos compartidos

Cambian poco y generan conflictos si dos personas los tocan a la vez. Cambiarlos requiere avisar en el PR:

| Archivo | Quién lo cambia |
|---|---|
| `.specify/memory/constitution.md` | El líder, por PR propio aprobado por el equipo. |
| `AGENTS.md` | Cualquiera, por PR. Revisar la sección "Pendiente de revisar". |
| `docs/roadmap.md` | El líder, si cambia el alcance de una spec. |
| `.github/workflows/` | Responsable de 001 y 011. |
| `src/composer.json`, `src/routes/web.php`, layouts Blade, modelos base | Cualquiera, con cambios mínimos y avisando en el PR. |

## 6. Plan de paralelismo sugerido

| Momento | Quién puede trabajar en qué |
|---|---|
| Arranque | Líder: constitución (`iniciar 000`). Resto: lee el enunciado y el roadmap. |
| Iteración 1 | Responsable de 001 implementa la base. En paralelo, las demás especifican y planifican 002 a 005. Luego se implementan 002 → 003 → 004 en orden; 005 y 011 pueden avanzar en cuanto 003/004 estén en `main`. |
| Iteración 2 | 006 y su planificación; 007 se especifica en paralelo y se implementa después de 006. |
| Iteración 3 | 008 y 009 en cadena; 010 se especifica en paralelo. |
| Iteración 4 | 010, 011 y 012. 012 cierra con auditoría de UX, datos de demo y documentación final. |

## 7. Definición de terminado (DoD) de una spec

Criterios de aceptación cubiertos por tests, cobertura de al menos 80 % en la lógica nueva, Quality Gate de SonarQube en verde, comentario del pipeline publicado en el PR, sin regresiones de accesibilidad y `AGENTS.md` o el README actualizados si cambió algo relevante.
