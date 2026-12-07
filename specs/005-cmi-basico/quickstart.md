# Guía rápida de validación: Spec 005 (CMI básico de proyecto y de portafolio)

## Prerrequisitos

- Docker Desktop en ejecución y contenedores levantados desde `src/`.
- Datos semilla de las specs 002 a 004 cargados.

## 1. Preparación de activos y datos de demostración

```bash
cd src
docker compose up -d
docker compose exec app npm ci --no-audit --no-fund
docker compose exec app npm run build
docker compose exec app php artisan migrate --force
docker compose exec app php artisan db:seed
```

## 2. Validación manual por rol

1. **Superadmin (`pmo@pmbok.local` / `Pmbok2026!`):**
   - Abrir `http://localhost:8000/cmi` (redirige a `/cmi/portafolio`).
   - Confirmar los 5 proyectos sembrados en la franja superior (total, En curso, En riesgo, Crítico).
   - Confirmar que `App móvil de biblioteca` (en pausa) aparece en el bloque de proyectos con alertas con el motivo "Proyecto en pausa".
   - Confirmar los gráficos y tablas de distribución por fase (1 proyecto en cada una de las 5 fases) y por gerente (`Carlos Mendoza`: 2, `Lucía Herrera`: 2, `Diego Paredes`: 1).
   - Probar filtros por salud (`En riesgo`) y por fase (`Inicio`).
   - Hacer clic en "Abrir CMI" de cualquier proyecto y verificar que abre `/proyectos/{id}/cmi` con sus 6 bloques independientes.
2. **Administrador (`gerente1@pmbok.local` / `Pmbok2026!`):**
   - Abrir `http://localhost:8000/cmi`: debe ver "Mis cuadros de mando" únicamente con sus 2 proyectos asignados (`Portal de matrículas en línea` y `Migración del ERP financiero`).
   - Abrir el CMI de uno de sus proyectos y verificar fase actual, días en fase, entregables completos/pendientes, gráfico y semáforo.
   - Intentar abrir `http://localhost:8000/cmi/portafolio`: debe responder HTTP 403 en español.
   - Intentar abrir `/proyectos/{id_proyecto_ajeno}/cmi`: debe responder HTTP 403 en español.
3. **Verificación de sincronización en tiempo real:**
   - Completar un entregable en uno de los proyectos del gerente y volver a `/proyectos/{id}/cmi`: los contadores y el porcentaje deben reflejar inmediatamente el cambio.

## 3. Verificaciones automatizadas

```bash
cd src
docker compose exec app composer lint
docker compose exec app composer analyse
docker compose exec app composer test
docker compose exec app composer test:coverage
```

Resultados esperados: Pint y Larastan nivel 6 sin errores, toda la suite de Pest (specs 001 a 005) en verde y cobertura ≥ 80 % en Services y Policies nuevos.
