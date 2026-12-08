# Quickstart de validación: Seguimiento, control y cambios (Spec 008)

## Prerrequisitos

1. Docker Desktop en ejecución y contenedores activos desde `src/`:
   ```bash
   cd src
   docker compose up -d
   ```
2. Ejecutar migraciones (índices de MongoDB y reapertura de entregables gestionados) y seeders de demostración:
   ```bash
   docker compose exec app php artisan migrate --seed
   ```

## Validación automatizada

```bash
cd src
docker compose exec app composer lint
docker compose exec app composer analyse
docker compose exec app composer test
docker compose exec app composer test:coverage
```

Resultados esperados:
- Pint sin diferencias.
- Larastan sin errores.
- Todos los tests de las specs 001 a 008 en verde.
- Cobertura >= 80 % en Services y Policies de la spec 008 (`EarnedValueService`, `BaselineService`, `BaselineChangeApplier`, `ChangeRequestService`, `RiskTrackingService`, `LessonLearnedService`, `MonitoringDeliverableSync`, `MonitoringPolicy`).

## Escenarios manuales de comprobación (http://localhost:8000)

1. **Valor ganado y semáforos (`gerente1@pmbok.local` / `Pmbok2026!`)**:
   - Abrir el proyecto **Migración del ERP financiero** (en fase Seguimiento y control) -> pestaña **Seguimiento** -> **Valor ganado**.
   - Cambiar la fecha de corte y verificar que PV, EV, AC, CV, SV, CPI, SPI, EAC, ETC, VAC y los semáforos se recalculan.
   - Guardar un corte formal con comentario y comprobar que aparece en el historial y que el entregable "Informe de valor ganado" está completo.
2. **Solicitudes de cambio y versionado de líneas base**:
   - Abrir **Cambios**: observar una solicitud aprobada (`SC-001`, que generó la versión 2 de la línea base) y una rechazada (`SC-002`).
   - Abrir **Versiones de líneas base**: comprobar que existen versión 2 (vigente, enlazada a `SC-001`) y versión 1 (original de Planificación) intactas.
   - Crear una nueva solicitud pendiente, verificar que las líneas base no cambian aún, aprobarla con un interesado activo y confirmar que se crea la versión 3 conservando v1 y v2.
3. **Seguimiento de riesgos y lecciones aprendidas**:
   - Abrir **Riesgos**: registrar una actualización con disparador y marcar un riesgo como Materializado con fecha y notas; verificar el historial de seguimientos.
   - Abrir **Lecciones**: filtrar por dominio PMBOK 7 o tipo, y crear una nueva lección.
4. **Aislamiento y modo solo lectura**:
   - Iniciar sesión como `gerente2@pmbok.local` e intentar abrir `/proyectos/{id-del-erp}/seguimiento`: debe recibir HTTP 403.
   - Iniciar sesión como `pmo@pmbok.local`: puede ver todas las vistas de Seguimiento del ERP financiero en modo solo lectura, sin botones de escritura.
   - Consultar `/auditoria` como Superadmin para verificar los registros `evm_snapshot.created`, `change_request.*`, `baseline.version_created`, `risk.followup_recorded` y `lesson_learned.*`.
