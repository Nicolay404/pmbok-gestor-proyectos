# Guía de validación: Fase de Inicio

Recorrido para comprobar de principio a fin que la spec 004 funciona. Los detalles de los campos y las rutas están en el [modelo de datos](data-model.md) y en el [contrato de rutas](contracts/rutas.md).

## Preparación

Desde `src/` y con Docker (AGENTS.md §3):

```bash
cp .env.example .env            # solo la primera vez
docker compose up -d            # la primera vez tarda unos minutos
docker compose exec app php artisan migrate --seed
```

`migrate` crea los índices de la 004 y reabre los entregables de Inicio completados a mano (FR-016a). `--seed` añade los interesados y las actas de los proyectos de demostración. Contraseña de los usuarios de demostración: `Pmbok2026!`.

## Verificaciones automáticas

```bash
docker compose exec app composer lint
docker compose exec app composer analyse
docker compose exec app composer test:coverage
```

Resultado esperado: todo en verde y cobertura de al menos 80 % en `StakeholderService`, `ProjectCharterService`, `InitiationDeliverableSync`, `PhaseApprovalService`, `StakeholderPolicy` y `ProjectCharterPolicy`.

## Escenarios manuales

| # | Pasos | Resultado esperado | Requisitos |
|---|---|---|---|
| 1 | Como `gerente1@pmbok.local`, abre "Portal de matrículas en línea" (en Inicio) y ve a **Interesados**. | Tabla con los interesados de demostración, columna Cuadrante y botón "Registrar interesado". | FR-001, FR-007 |
| 2 | Registra un interesado con poder 5 e interés 2. Cambia a la vista **Matriz**. | Aparece en "Mantener satisfecho" con `P5 · I2`. La matriz se recorre con el teclado y se lee con lector de pantalla como encabezados y listas. | FR-002, historia 3 |
| 3 | Intenta guardar un interesado con poder 7 o con un correo inválido. | Error junto a cada campo; no se guarda nada. | Historia 1, escenario 4 |
| 4 | Ve a **Acta**, completa todos los campos menos el alcance y guarda. Pulsa "Registrar decisión del sponsor". | El borrador se guarda. La decisión se rechaza y lista "Alcance de alto nivel" como faltante. | FR-009, FR-011 |
| 5 | Completa el alcance y registra la decisión aprobada con fecha de hoy y un PDF. | Acta Aprobada; en la pestaña Inicio, "Acta de constitución" y "Aprobación del sponsor" quedan completos con enlace al acta; la decisión aparece en el historial con el adjunto descargable. | FR-012, FR-013 |
| 6 | En la pestaña Inicio intenta "Reabrir" o "Completar" a mano uno de los tres entregables. | No hay botón; la fila enlaza con el acta o el registro. Si se fuerza la petición, responde con el error "Este entregable se completa desde …". | FR-016 |
| 7 | En el acta pulsa "Reabrir", confirma e indica un motivo. | Acta en Borrador, la aprobación anterior sigue en el historial y los dos entregables vuelven a pendiente. | FR-014 |
| 8 | Vuelve a aprobar el acta. En la pestaña Inicio registra la aprobación del paso eligiendo a un interesado. | El proyecto pasa a Planificación. El historial del paso muestra el nombre y el rol del interesado. | FR-017, historia 4 |
| 9 | En Planificación, registra un interesado nuevo y desactiva otro con motivo. | Ambas acciones se permiten (clarificación 2). El inactivo no aparece en la matriz salvo con "Mostrar inactivos" ni en el selector de aprobaciones. | FR-003, FR-004 |
| 10 | Intenta eliminar al sponsor. | Se rechaza con la sugerencia de desactivarlo. | FR-003a |
| 11 | Como `gerente2@pmbok.local`, abre `/proyectos/{id}/interesados` y `/proyectos/{id}/acta` del proyecto anterior. | 403 en ambas. | FR-019, SC-002 |
| 12 | Como `pmo@pmbok.local`, abre el registro y el acta de cualquier proyecto. | Se ven en solo lectura, sin botones de edición. | FR-019 |
| 13 | Como `pmo@pmbok.local`, revisa la **Auditoría** filtrando por el proyecto. | Hay entradas de alta, edición y desactivación de interesados, guardado, decisión y reapertura del acta, y completar o reabrir entregables, con valor anterior y nuevo. | FR-020 |
| 14 | Abre los proyectos de demostración que están en fases posteriores. | Cada uno tiene el acta aprobada, sponsor e interesados. Sus pasos de fase muestran un interesado. | FR-021, SC-006 |

## Comprobación de accesibilidad

En el registro, la matriz, el acta y los diálogos nuevos:

- Navega solo con el teclado. El foco tiene que verse siempre.
- Revisa el contraste con las herramientas del navegador.
- Comprueba que ningún estado (Activo, Inactivo, Borrador, Aprobada, Sponsor) se comunica solo con color: siempre lleva texto e icono (FR-022).
