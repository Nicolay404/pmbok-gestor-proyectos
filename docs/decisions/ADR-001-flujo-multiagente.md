# ADR-001: Flujo de equipo multiagente con AGENTS.md como fuente única

- **Estado:** Aceptada
- **Fecha:** 2026-12-06
- **Spec relacionada:** transversal (preparación del proyecto)
- **Autor/a:** Nicolay

## Contexto y problema

El equipo desarrolla las 12 specs del roadmap en paralelo, cada persona con su rama, y no todas usan el mismo agente de IA (Claude Code, Codex CLI y Antigravity CLI). Cada agente busca sus instrucciones en un archivo distinto (`CLAUDE.md`, `AGENTS.md` y, por compatibilidad con Gemini CLI, `GEMINI.md`) y sus skills en rutas distintas. Si cada archivo evoluciona por separado, los agentes terminan aplicando reglas diferentes. Además, con trabajo en paralelo es fácil abrir PR con la rama desactualizada o que dos specs reciban el mismo número.

## Opciones evaluadas

| Opción | Ventajas | Desventajas |
|---|---|---|
| A. Un archivo por agente, mantenido a mano | Simple de entender | Se desincronizan; reglas contradictorias |
| B. Copiar `AGENTS.md` a los demás con un script | Todos los agentes leen texto completo | Hay que regenerar en cada cambio; conflictos de merge triples |
| C. `AGENTS.md` como fuente única y envoltorios que lo importan (`@AGENTS.md`), con un script que devuelve a `AGENTS.md` lo que un agente escriba en los envoltorios | Un solo lugar que editar; sin duplicados; se corrige solo | Depende de que cada agente soporte la importación `@archivo` |

## Decisión

Opción C, complementada con:

- Spec Kit inicializado con las integraciones `claude`, `codex` y `agy`, con scripts en Python para que funcionen en cualquier sistema operativo. `agy` se instala con `--force` (ver consecuencias).
- Skills instaladas con `npx skills ... --copy` para los tres agentes y fijadas en `skills-lock.json`.
- `scripts/agents_sync.py`, ejecutado por un hook de Claude Code (inicio de sesión y después de cada edición), por el hook `pre-commit` de Git y por el CI.
- `scripts/spec.py` para crear ramas con el número fijado en el roadmap, traer `main` antes del PR (merge, sin rebase ni force push) y verificar artefactos.
- Un workflow de GitHub Actions que rechaza PR con la rama desactualizada o con artefactos incompletos.

## Justificación

- Codex y Antigravity CLI leen `AGENTS.md` de forma nativa; Claude Code admite importarlo desde `CLAUDE.md` con `@AGENTS.md`.
- Antigravity también lee `GEMINI.md` por compatibilidad. Tener ambos archivos duplicaría las reglas en su contexto, así que `GEMINI.md` se trata como heredado: si aparece, su contenido se mueve a `AGENTS.md` y el archivo se elimina.
- Claude Code tiende a escribir en `CLAUDE.md` (`/init`, memoria con `#`). En lugar de prohibirlo, el script mueve ese contenido a una sección "Pendiente de revisar" de `AGENTS.md`, donde el equipo lo revisa por PR.
- Fijar el directorio de la spec (`SPECIFY_FEATURE_DIRECTORY`) evita que dos personas que especifican a la vez generen el mismo número, porque la numeración secuencial de Spec Kit solo ve las carpetas de su propia rama.
- El merge de `main` en la rama (en vez de rebase) evita reescribir historial publicado, que es la causa más común de pérdida de trabajo en equipos de estudiantes.

## Consecuencias y riesgos

- Si un agente nuevo no soporta `AGENTS.md` ni importaciones, habrá que añadir su envoltorio a `ENVOLTORIOS` en `scripts/agents_sync.py`.
- La extensión `git` de Spec Kit no se usa: solo se registra para la integración por defecto y sus hooks obligatorios fallarían en Codex y Antigravity. `scripts/spec.py` cubre esa función.
- La integración `agy` no está declarada "multi-install safe" porque comparte `.agents/skills/speckit-*` con `codex`. Se verificó que las dos versiones solo difieren en cómo mencionan los otros comandos (`$` frente a `/`). `specify integration status` mostrará `unsafe-multi-install`; no se debe desinstalar ninguna de las dos sin reinstalar la otra.
- Gemini CLI queda fuera: Antigravity CLI lo reemplazó.
- Las carpetas de skills se versionan (más de 17 MB por la duplicación en dos rutas, sobre todo `canvas-design`). Se acepta a cambio de que el repositorio funcione recién clonado.
