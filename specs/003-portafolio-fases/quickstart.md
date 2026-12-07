# Guía de validación: Portafolio de proyectos y motor de fases

Cómo comprobar de punta a punta que la spec 003 funciona. Requiere que la spec 002 esté integrada (usuarios, inicio de sesión y auditoría).

## Requisitos previos

- Docker Desktop en marcha.
- Rama `003-portafolio-fases` con lo último de `main` (`python scripts/spec.py actualizar`).
- Entorno levantado desde `src/`:

```bash
cd src
cp .env.example .env   # solo la primera vez
docker compose up -d
docker compose exec app php artisan migrate --seed
```

`--seed` carga los usuarios de demostración de la 002, la plantilla inicial, el catálogo de estados y los 5 proyectos de demostración (FR-021). Los correos y contraseñas de demostración están en el `quickstart.md` de la spec 002.

## Verificaciones automáticas

```bash
docker compose exec app composer lint
docker compose exec app composer analyse
docker compose exec app composer test:coverage
```

Resultado esperado: todo en verde y cobertura de al menos 80 % en `app/Services` y `app/Policies`. Los tests de criterios clave son:

| Criterio | Dónde se prueba |
|---|---|
| SC-001: no se avanza con obligatorios pendientes, en las 5 fases | `tests/Unit/PhaseEngineTest.php` (dataset por fase) |
| SC-002: un gerente no ve ni modifica un proyecto ajeno | `tests/Feature/Policies/ProjectPolicyTest.php` y `tests/Feature/Projects/IsolationTest.php` |
| Dos avances simultáneos: solo uno tiene efecto | `tests/Feature/Phases/ConcurrentAdvanceTest.php` |
| SC-006: historial coherente en los datos de demostración | `tests/Feature/Seeders/DemoProjectSeederTest.php` |

## Recorrido manual (http://localhost:8000)

1. **Portafolio (Superadmin).** Entra como Superadmin y abre "Portafolio". Deben verse los 5 proyectos de demostración. Filtra por fase "Ejecución" y por un gerente: solo quedan los que cumplen ambos, y cada chip muestra su contador. Combina filtros sin resultados: aparece el estado vacío con "Quitar filtros".
2. **Alta (historia 1).** Crea un proyecto con fecha de fin anterior a la de inicio: el error sale junto al campo. Corrígelo y asígnalo al gerente A. Debe quedar en Inicio, Activo, con los 3 entregables obligatorios de Inicio pendientes. Medir: menos de 2 minutos (SC-003).
3. **Aislamiento.** Entra como gerente B y abre la URL del proyecto del paso 2: respuesta 403. En su portafolio no aparece.
4. **Qué falta (historia 3).** Entra como gerente A y abre el proyecto: el indicador muestra Inicio como "Actual" y las demás como "Bloqueada", y el banner dice "Te faltan 3 de 3 entregables obligatorios para avanzar". Medir: se identifica en menos de 10 segundos (SC-004).
5. **Evidencia.** Intenta completar el acta sin evidencia: se rechaza. Complétala con un enlace, y los otros dos con un PDF.
6. **Avance (historia 2).** Registra una aprobación "rechazado": el proyecto sigue en Inicio y el rechazo aparece en el historial. Registra otra "aprobado" con fecha de hoy: el proyecto pasa a Planificación y la pestaña Inicio queda en solo lectura con su registro.
7. **Tailoring.** Añade un entregable opcional en Planificación; el contador de obligatorios no cambia. Quítalo.
8. **Retroceso.** Como Superadmin, retrocede el proyecto a Inicio con un motivo: vuelve a Inicio, el historial muestra el retroceso y las aprobaciones anteriores. El gerente vuelve a poder editar los entregables de Inicio.
9. **Estados.** Pon el proyecto En pausa: el gerente ya no puede completar entregables. Reactívalo. En "Configuración > Estados", cambia el nombre visible de "En pausa" y su color: el cambio se ve en el portafolio.
10. **Plantilla (historia 5).** Añade un entregable obligatorio en Planificación. Crea un proyecto nuevo: lo recibe. El proyecto del paso 2 no.
11. **Auditoría.** En la bitácora de la 002, filtra por el proyecto del paso 2: aparecen el alta, las evidencias, la aprobación, el retroceso y los cambios de estado, con valor anterior y nuevo.

## Accesibilidad

Recorre los pasos 4 a 6 solo con teclado: foco visible en todo, diálogos que atrapan y devuelven el foco, y los estados de fase y de proyecto se leen como texto, no solo como color.
