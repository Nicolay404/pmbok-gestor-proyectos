# ADR-009: Demostración pública en Render con MongoDB Atlas

- **Estado:** Propuesta
- **Fecha:** 2026-12-09
- **Spec relacionada:** 011-observabilidad
- **Autor/a:** Nicolay

## Contexto y problema

El enunciado (§7) pide que la fusión a `main` construya la imagen y la **despliegue**. ADR-002 D3 y ADR-008 publican la imagen en GHCR y levantan "producción" con `compose.prod.yaml` en la máquina de demostración, lo que exige un paso manual y no deja una URL pública para el ingeniero. Hace falta una URL estable, sin costo y sin cambiar el stack (MongoDB 8, imagen FrankenPHP).

## Opciones evaluadas

| Opción | Ventajas | Desventajas |
|---|---|---|
| A. Solo máquina de demostración | Sin servicios externos; monitoreo completo | Sin URL pública; despliegue manual |
| B. Render (imagen de GHCR) + MongoDB Atlas M0 | Gratis; usa la misma imagen; despliegue automático con un deploy hook | El plan gratis se duerme tras 15 min; disco efímero; sin Prometheus ni Grafana |
| C. Render + Supabase o la base de Render | Todo en un proveedor | Son PostgreSQL: incompatibles con `mongodb/laravel-mongodb` (ADR-002 D6) |
| D. VM gratuita (Oracle, GCP) con `compose.prod.yaml` | Monitoreo completo en la nube | Más configuración y mantenimiento de la VM |

## Decisión

Opción **B** para la demostración pública, **además** de la opción A para el monitoreo:

- Render ejecuta la imagen `ghcr.io/nicolay404/pmbok-gestor-proyectos:latest` como Web Service gratuito, definido en `src/render.yaml`.
- La base de datos es un clúster **MongoDB Atlas M0** (gratis, 512 MB), conectado con `DB_URI`.
- `publicar.yml` llama al deploy hook de Render después de publicar la imagen, solo si existe el secreto `RENDER_DEPLOY_HOOK`.
- Prometheus, Grafana y las alertas siguen en `compose.prod.yaml` (ADR-008); en Render `METRICS_ENABLED=false`.

## Justificación

Cumple el "despliegue al hacer merge" del §7 con la misma imagen que ya pasa la prueba de humo, sin código nuevo ni cambio de base de datos. Atlas es el MongoDB gestionado oficial y el único gratuito compatible con el stack.

## Consecuencias y riesgos

- La primera visita tras 15 min sin uso tarda alrededor de un minuto (arranque en frío). Antes de una demo en vivo, abrir la URL un par de minutos antes.
- Las sesiones se guardan en disco efímero: un reinicio cierra las sesiones abiertas. Los datos viven en Atlas y no se pierden.
- El plan gratis no tiene consola: los datos de demostración se cargan desde un equipo del equipo apuntando a Atlas (ver `docs/despliegue-render.md`).
- Atlas M0 exige permitir el acceso desde las IP de Render; con IP de salida variables se usa `0.0.0.0/0` con un usuario de base de datos de contraseña larga y solo con permisos sobre la base `pmbok`.
- Revertir: borrar el secreto `RENDER_DEPLOY_HOOK` y suspender el servicio en Render; nada del código depende de Render.
