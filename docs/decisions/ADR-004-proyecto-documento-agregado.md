# ADR-004: El proyecto como documento agregado del motor de fases

- **Estado:** Propuesta
- **Fecha:** 2026-12-06
- **Spec relacionada:** 003-portafolio-fases
- **Autor/a:** Nicolay

## Contexto y problema

El motor de fases debe garantizar que un proyecto solo avanza con sus entregables obligatorios completos y que cada paso queda registrado (constitución, principio I; spec 003, FR-012, FR-013 y FR-015). Verificar, cambiar la fase y registrar el paso tienen que ocurrir juntos o no ocurrir.

MongoDB solo garantiza atomicidad dentro de un documento, salvo con transacciones multi-documento, que exigen un *replica set*. El entorno de la spec 001 levanta MongoDB 8.0 como servidor único, en local y en CI. El volumen esperado es de decenas de proyectos.

Las specs 004 a 009 reutilizan el motor, así que esta decisión les afecta.

## Opciones evaluadas

| Opción | Ventajas | Desventajas |
|---|---|---|
| A. Entregables e historial **embebidos** en el proyecto; actualización condicional única con control de versión | Atómico sin transacciones; una lectura trae todo lo que muestra la carpeta del proyecto; sin cambios de infraestructura | El documento crece (acotado: ~70 KB); los artefactos grandes de cada fase deben ir fuera |
| B. Colecciones separadas con transacciones | Modelo más normalizado | Obliga a un *replica set* en local, CI y el entorno efímero de la 011; más configuración y más fallos posibles |
| C. Colecciones separadas sin transacciones | Sencillo de escribir | Un fallo entre escrituras deja una fase cambiada sin registro: viola FR-015 |

## Decisión

Opción A. El documento `projects` es la raíz del agregado y contiene `deliverables[]` y `phase_transitions[]`. Toda escritura del motor es una única actualización condicional filtrada por `_id` y `version` (control optimista), que incrementa `version`. Los artefactos de cada fase (acta, interesados, cronograma, riesgos, …) viven en sus propias colecciones con `project_id` indexado y se comunican con el motor por la `key` del entregable ([contrato](../../specs/003-portafolio-fases/contracts/motor-fases.md)).

## Justificación

- Cumple el principio I y FR-015 sin depender de transacciones.
- Cumple el principio VII (sin capas ni infraestructura extra) y el XI (embebido y referenciado justificados en el `data-model.md`).
- El control de versión resuelve los avances simultáneos (caso límite de la spec).

## Consecuencias y riesgos

- **Auditoría sin transacción:** la entrada de la bitácora (colección de la spec 002) se escribe después de la escritura principal. Si MongoDB cae entre ambas, puede faltar una entrada; el historial de fases embebido no se pierde. Riesgo aceptado para el alcance académico.
- **Disciplina de las specs 004 a 009:** no deben escribir directamente en los campos del motor ni embeber artefactos grandes en `projects`. Se revisa en cada `analyze`.
- **Reversión:** si más adelante se necesitan transacciones (por ejemplo, para cambios de línea base de la spec 008), se convierte MongoDB en *replica set* de un nodo con un ADR nuevo; el modelo embebido sigue siendo válido.
- **Tipografía (decisión menor asociada a la primera spec con vistas):** se añaden como dependencias de npm las fuentes Inter y JetBrains Mono (paquetes `@fontsource`), servidas desde la propia aplicación sin llamadas a terceros, como pide la guía de diseño.
