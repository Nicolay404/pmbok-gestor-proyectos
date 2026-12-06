# ADR-003: El código de la aplicación vive en `src/`

- **Estado:** Aceptada (pendiente de aprobación del PR)
- **Fecha:** 2026-12-06
- **Spec relacionada:** 001 (reemplaza la decisión R1 de su `research.md`)
- **Autor/a:** Nicolay

## Contexto y problema

La spec 001 dejó el esqueleto de Laravel en la raíz del repositorio, junto a `context/`, `docs/`, `specs/`, `scripts/`, las skills de los agentes y la configuración de Spec Kit. Con más de veinte carpetas y archivos mezclados en la raíz, personas y agentes confunden qué es código de la aplicación y qué es documentación o herramienta del equipo.

## Opciones evaluadas

| Opción | Ventajas | Desventajas |
|---|---|---|
| A. Mantener todo en la raíz | Convención estándar de Laravel; sin cambios | Raíz confusa; los agentes pueden crear código fuera de lugar |
| B. Todo el código en `src/` (incluidos Docker, `compose.yaml` y Sonar) | Separación clara; `src/` es autocontenido | Los comandos se ejecutan desde `src/`; hay que ajustar CI y documentación |
| C. Código en `src/` y `compose.yaml` en la raíz | Comandos desde la raíz | Dos archivos `.env` (raíz para Compose, `src/` para Laravel); más confuso |

## Decisión

Opción B. Todo lo que pertenece a la aplicación vive en `src/`: Laravel, `docker/`, `compose.yaml` (con `name: pmbok`) y `sonar-project.properties`. En la raíz quedan `AGENTS.md`, `README.md`, `context/`, `docs/`, `specs/`, `scripts/`, `.github/`, `.specify/` y las skills.

## Consecuencias

- Los comandos del proyecto se ejecutan desde `src/` (`AGENTS.md` §3). `scripts/spec.py` usa `docker compose -f src/compose.yaml`.
- El workflow "Calidad" ejecuta sus pasos con `working-directory: src` y el escaneo con `projectBaseDir: src`.
- Los scripts del pipeline siguen en `.github/scripts/`; el contenedor los monta en `/var/www/ci-scripts` para ejecutar sus tests.
- Con `name: pmbok`, el proyecto de Compose y sus volúmenes cambian de nombre: la base de datos local empieza vacía (en esta etapa no hay datos que conservar).
