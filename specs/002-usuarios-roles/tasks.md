# Tareas: Usuarios, roles, aislamiento y auditoría

**Entrada**: Documentos de diseño en `specs/002-usuarios-roles/` (`spec.md`, `plan.md`, `research.md`, `data-model.md`, `contracts/`, `quickstart.md`).
**Prerrequisitos**: Spec 001 integrada en `main`; entorno Docker Compose operativo en `src/`.
**Enfoque TDD (Constitución IV)**: En cada historia de usuario, las tareas de test preceden obligatoriamente a las de implementación (rojo, verde, refactorizar).

## Formato: `[ID] [P?] [Story] Descripción`

- **[P]**: Ejecutable en paralelo (archivos distintos, sin dependencia de tareas incompletas).
- **[Story]**: Historia de usuario a la que pertenece (`US1` a `US5`).
- Todas las rutas de código viven dentro de `src/`.

---

## Fase 1: Preparación del entorno y soporte de pruebas

**Propósito**: Verificar la base existente y habilitar limpieza determinista de colecciones MongoDB en tests.

- [X] T001 Verificar que los tests existentes de la spec 001 pasan en Docker Compose (`src/tests/Feature/StatusPageTest.php` y `src/tests/Unit/SystemStatusServiceTest.php`)
- [X] T002 [P] Crear trait de limpieza de colecciones MongoDB de pruebas (`users`, `password_reset_tokens`, `audit_logs`) en `src/tests/Concerns/CleansMongoCollections.php`
- [X] T003 [P] Crear migración de índices MongoDB para `users`, `password_reset_tokens` y `audit_logs` según `data-model.md` en `src/database/migrations/2026_12_06_000001_create_spec002_mongodb_indexes.php`

---

## Fase 2: Fundacional (bloqueante para todas las historias)

**Propósito**: Entidades base en MongoDB, enumeración de roles, contrato de auditoría reutilizable, middleware de cuenta activa y layouts comunes.

- [X] T004 Crear enum respaldado `UserRole` (`superadmin`, `manager` y etiquetas en español) según `data-model.md` (`User.role`) en `src/app/Enums/UserRole.php`
- [X] T005 Adaptar el modelo `User` a `MongoDB\Laravel\Auth\User` con métodos `isSuperadmin()`, `isManager()`, `isActive()`, scopes (`active`, `managers`, `superadmins`, `role`, `search`) y atributos definidos en `data-model.md` (`User.name`, `User.email`, `User.password`, `User.role`, `User.active`, `User.remember_token`) en `src/app/Models/User.php`
- [X] T006 [P] Actualizar `UserFactory` con estados `superadmin()`, `manager()` e `inactive()` en `src/database/factories/UserFactory.php`
- [X] T007 [P] Crear modelo `AuditLog` inmutable (solo anexado, bloqueo en `updating` y `deleting`) según `data-model.md` (`AuditLog.action`, `AuditLog.subject_type`, `AuditLog.subject_id`, `AuditLog.actor_id`, `AuditLog.actor`, `AuditLog.before`, `AuditLog.after`, `AuditLog.occurred_at`) en `src/app/Models/AuditLog.php`
- [X] T008 [P] Crear servicio `AuditLogger` con firma `record(...)` compatible con `contracts/auditoria-y-aislamiento.md` y sanitización recursiva de claves sensibles en `src/app/Services/AuditLogger.php`
- [X] T009 [P] Crear middleware `EnsureUserIsActive` para cerrar de inmediato sesiones de usuarios desactivados en `src/app/Http/Middleware/EnsureUserIsActive.php` y registrar el alias `active` en `src/bootstrap/app.php`
- [X] T010 [P] Crear layouts accesibles en español (WCAG 2.2 AA, tokens de `src/resources/css/app.css`) `src/resources/views/layouts/guest.blade.php`, `src/resources/views/layouts/app.blade.php` (con barra lateral, usuario/rol al pie y bloque extensible de menú) y vista de acceso denegado `src/resources/views/errors/403.blade.php`

**Checkpoint**: Base lista; cada historia de usuario puede implementarse y probarse con TDD.

---

## Fase 3: Historia de usuario 1 - Inicio de sesión, cierre de sesión y recuperación de contraseña (Prioridad: P1)

**Objetivo**: Permitir inicio de sesión con correo normalizado y contraseña, rechazo a cuentas inactivas, cierre de sesión, rate limiting y recuperación de contraseña con tokens TTL de un solo uso en MongoDB.

**Prueba independiente**: Ejecutar `AuthServiceTest`, `PasswordResetServiceTest`, `AuthenticationTest` y `PasswordResetTest` cubriendo accesos válidos, inválidos, cuentas desactivadas, logout, tokens válidos/expirados/reutilizados y registros de auditoría.

### Tests de la Historia 1 (escribir primero y comprobar que fallan)

- [X] T011 [P] [US1] Escribir tests unitarios de `AuthService` (normalización de correo, éxito, fallo, inactivo, logout y auditoría) en `src/tests/Unit/AuthServiceTest.php`
- [X] T012 [P] [US1] Escribir tests unitarios de `PasswordResetService` (solicitud, expiración, reutilización, usuario inactivo, sanitización y auditoría) en `src/tests/Unit/PasswordResetServiceTest.php`
- [X] T013 [P] [US1] Escribir tests de integración HTTP de autenticación (login, logout, redirección de invitados, bloqueo de usuario desactivado con sesión activa, rate limiting y dashboard) en `src/tests/Feature/AuthenticationTest.php`
- [X] T014 [P] [US1] Escribir tests de integración HTTP de recuperación de contraseña (respuesta neutra, envío de notificación, restablecimiento exitoso, token inválido/expirado y usuario inactivo) en `src/tests/Feature/PasswordResetTest.php`

### Implementación de la Historia 1

- [X] T015 [P] [US1] Crear modelo `PasswordResetToken` según `data-model.md` (`PasswordResetToken.email`, `PasswordResetToken.token`, `PasswordResetToken.expires_at`, `PasswordResetToken.created_at`) en `src/app/Models/PasswordResetToken.php`
- [X] T016 [P] [US1] Crear notificación en español `ResetPasswordNotification` en `src/app/Notifications/ResetPasswordNotification.php`
- [X] T017 [US1] Implementar `AuthService` en `src/app/Services/AuthService.php`
- [X] T018 [US1] Implementar `PasswordResetService` en `src/app/Services/PasswordResetService.php`
- [X] T019 [P] [US1] Crear Form Requests `LoginRequest` (con rate limiting), `ForgotPasswordRequest` y `ResetPasswordRequest` validando `User.email` y `User.password` según `data-model.md` en `src/app/Http/Requests/LoginRequest.php`, `src/app/Http/Requests/ForgotPasswordRequest.php` y `src/app/Http/Requests/ResetPasswordRequest.php`
- [X] T020 [US1] Implementar controladores delgados `src/app/Http/Controllers/Auth/LoginController.php`, `src/app/Http/Controllers/Auth/PasswordResetController.php` y `src/app/Http/Controllers/DashboardController.php`
- [X] T021 [P] [US1] Crear vistas Blade en español (WCAG 2.2 AA) `src/resources/views/auth/login.blade.php`, `src/resources/views/auth/forgot-password.blade.php`, `src/resources/views/auth/reset-password.blade.php` y `src/resources/views/dashboard.blade.php`
- [X] T022 [US1] Registrar las rutas de autenticación, recuperación e inicio en `src/routes/web.php` preservando `GET /estado`

**Checkpoint**: Historia 1 completa y validada en verde con Pest.

---

## Fase 4: Historia de usuario 2 - Gestión de usuarios y asignación de roles por el Superadmin (Prioridad: P1)

**Objetivo**: Permitir al Superadmin listar, filtrar, crear, editar, cambiar rol, desactivar (con confirmación) y reactivar usuarios con salvaguardas de gobierno y auditoría completa, denegando el acceso a Administradores.

**Prueba independiente**: Ejecutar `UserPoliciesTest`, `UserManagementServiceTest` y `UserManagementTest` verificando CRUD completo, validaciones, protección del último Superadmin y autodesactivación, 403 para Administradores y asientos de auditoría.

### Tests de la Historia 2 (escribir primero y comprobar que fallan)

- [X] T023 [P] [US2] Escribir tests unitarios de `UserPolicy` y `AuditLogPolicy` (acceso permitido y denegado para Superadmin, Administrador e inactivos, e inmutabilidad) en `src/tests/Unit/UserPoliciesTest.php`
- [X] T024 [P] [US2] Escribir tests unitarios de `UserManagementService` (alta, edición, cambio de rol, desactivación, reactivación, bloqueo de autodesactivación y último Superadmin, auditoría sin contraseñas) en `src/tests/Unit/UserManagementServiceTest.php`
- [X] T025 [P] [US2] Escribir tests de integración HTTP de gestión de usuarios (filtros, paginación, validaciones, 403 para Administrador, desactivación que corta sesión activa y reactivación) en `src/tests/Feature/UserManagementTest.php`

### Implementación de la Historia 2

- [X] T026 [P] [US2] Implementar `UserPolicy` en `src/app/Policies/UserPolicy.php`
- [X] T027 [US2] Implementar `UserManagementService` validando reglas de negocio y registrando eventos en `AuditLogger` en `src/app/Services/UserManagementService.php`
- [X] T028 [P] [US2] Crear Form Requests `StoreUserRequest`, `UpdateUserRequest` y `UserFilterRequest` validando `User.name`, `User.email`, `User.password`, `User.role` y `User.active` según `data-model.md` en `src/app/Http/Requests/StoreUserRequest.php`, `src/app/Http/Requests/UpdateUserRequest.php` y `src/app/Http/Requests/UserFilterRequest.php`
- [X] T029 [US2] Implementar controlador delgado `UserController` en `src/app/Http/Controllers/UserController.php` y registrar sus rutas en `src/routes/web.php`
- [X] T030 [P] [US2] Crear vistas Blade accesibles en español `src/resources/views/users/index.blade.php` (con diálogo `<dialog>` de confirmación para desactivar), `src/resources/views/users/create.blade.php` y `src/resources/views/users/edit.blade.php`

**Checkpoint**: Historias 1 y 2 completas y validadas en verde con Pest.

---

## Fase 5: Historia de usuario 3 - Aislamiento por proyecto y principio de mínimo privilegio (Prioridad: P1)

**Objetivo**: Proveer y probar el contrato reutilizable de autorización por proyecto (`ProjectScoped` + `ProjectScopePolicy`) que garantiza que cada gerente solo acceda a proyectos asignados y nunca a proyectos ajenos, mientras el Superadmin consulta en modo lectura sin `Gate::before` global.

**Prueba independiente**: Ejecutar `ProjectScopePolicyTest` y `ProjectIsolationTest` comprobando acceso permitido a proyecto propio, denegado (403 con vista en español) en proyecto ajeno, modo lectura del Superadmin y denegación total a usuarios inactivos.

### Tests de la Historia 3 (escribir primero y comprobar que fallan)

- [X] T031 [P] [US3] Escribir tests unitarios exhaustivos de `ProjectScopePolicy` (gerente propio, gerente ajeno, Superadmin lectura vs gestión, proyecto sin gerente y usuarios inactivos) en `src/tests/Unit/ProjectScopePolicyTest.php`
- [X] T032 [P] [US3] Escribir tests de integración HTTP de aislamiento por proyecto verificando HTTP 200 en proyecto propio y HTTP 403 con vista en español en proyecto ajeno y para Superadmin en acción exclusiva del gerente en `src/tests/Feature/ProjectIsolationTest.php`

### Implementación de la Historia 3

- [X] T033 [P] [US3] Crear contrato `ProjectScoped` según `contracts/auditoria-y-aislamiento.md` en `src/app/Contracts/ProjectScoped.php`
- [X] T034 [US3] Implementar `ProjectScopePolicy` en `src/app/Policies/ProjectScopePolicy.php` y registrarla explícitamente para `ProjectScoped` (sin `Gate::before` global) en `src/app/Providers/AppServiceProvider.php`

**Checkpoint**: Aislamiento por proyecto y mínimo privilegio verificados al 100 % con tests unitarios y de integración.

---

## Fase 6: Historia de usuario 4 - Bitácora de auditoría inmutable y consultable por el Superadmin (Prioridad: P2)

**Objetivo**: Permitir al Superadmin consultar, filtrar y revisar el detalle (`before` y `after`) de la bitácora de auditoría ordenada cronológicamente, bloqueando acceso a Administradores y garantizando inmutabilidad total.

**Prueba independiente**: Ejecutar `AuditLoggerTest` y `AuditLogAccessTest` comprobando escritura, sanitización de secretos, inmutabilidad en modelo y Policy, filtros combinados, estado vacío, validación de rango de fechas y 403 para Administradores.

### Tests de la Historia 4 (escribir primero y comprobar que fallan)

- [X] T035 [P] [US4] Escribir tests unitarios de `AuditLogger` y del modelo `AuditLog` (registro con actor explícito/autenticado/anónimo, sanitización recursiva de secretos, bloqueo de `update` y `delete`) en `src/tests/Unit/AuditLoggerTest.php`
- [X] T036 [P] [US4] Escribir tests de integración HTTP de consulta, filtros (actor, acción, entidad, rango de fechas), detalle `before`/`after`, validación de fechas inválidas y 403 para Administrador en `src/tests/Feature/AuditLogAccessTest.php`

### Implementación de la Historia 4

- [X] T037 [P] [US4] Implementar `AuditLogPolicy` (solo lectura para Superadmin activo; `create`, `update`, `delete` siempre `false`) en `src/app/Policies/AuditLogPolicy.php`
- [X] T038 [P] [US4] Crear `AuditLogFilterRequest` validando filtros y coherencia de rango de fechas en `src/app/Http/Requests/AuditLogFilterRequest.php`
- [X] T039 [US4] Implementar `AuditQueryService` (listado paginado ordenado descendente por `occurred_at`, filtros y catálogos de opciones) en `src/app/Services/AuditQueryService.php`
- [X] T040 [US4] Implementar `AuditLogController` (`index` y `show`) en `src/app/Http/Controllers/AuditLogController.php` y registrar las rutas de solo lectura en `src/routes/web.php`
- [X] T041 [P] [US4] Crear vistas Blade accesibles en español `src/resources/views/audit-logs/index.blade.php` y `src/resources/views/audit-logs/show.blade.php`

**Checkpoint**: Bitácora inmutable y filtrable completa y validada en verde.

---

## Fase 7: Historia de usuario 5 - Datos iniciales de demostración y navegación común (Prioridad: P2)

**Objetivo**: Entregar datos semilla idempotentes (1 Superadmin y 3 Administradores activos) y validar la navegación completa según rol y pantalla 403.

**Prueba independiente**: Ejecutar `UserSeederTest` verificando idempotencia, credenciales válidas y roles correctos de los 4 usuarios semilla.

### Tests de la Historia 5 (escribir primero y comprobar que fallan)

- [X] T042 [P] [US5] Escribir tests de integración de `UserSeeder` (crea 1 Superadmin y 3 Administradores activos, es idempotente y las cuentas inician sesión) en `src/tests/Feature/UserSeederTest.php`

### Implementación de la Historia 5

- [X] T043 [US5] Implementar `UserSeeder` idempotente en `src/database/seeders/UserSeeder.php` y llamarlo desde `src/database/seeders/DatabaseSeeder.php`

**Checkpoint**: Datos semilla y navegación común demostrables en un entorno limpio.

---

## Fase 8: Pulido, calidad, cobertura y validación final

**Propósito**: Compilar activos CSS/JS, asegurar formato, análisis estático, cobertura ≥ 80 %, cero regresiones y cumplimiento de `quickstart.md`.

- [ ] T044 Compilar activos frontend con `npm run build` dentro del contenedor `app` y verificar tokens y contraste AA en `src/resources/css/app.css`
- [ ] T045 Ejecutar migración de índices y `db:seed` en el contenedor `app` para validar el flujo de `specs/002-usuarios-roles/quickstart.md`
- [ ] T046 Ejecutar Laravel Pint (`composer lint`), Larastan nivel 6 (`composer analyse`), suite completa de Pest (`composer test`) y reporte de cobertura (`composer test:coverage`) verificando cobertura ≥ 80 % en Services, Policies y código nuevo
- [ ] T047 Actualizar `docs/equipo/responsables.md` (estado de la fila 002) y añadir una entrada útil en `docs/lecciones-aprendidas.md` si aplica

---

## Dependencias y orden de ejecución

- **Fase 1 (Preparación)** -> bloquea a **Fase 2 (Fundacional)**.
- **Fase 2 (Fundacional)** -> bloquea a **Fases 3 a 7 (Historias US1 a US5)**.
- **Orden recomendado de historias**: `US1` (autenticación) -> `US2` (gestión de usuarios) -> `US3` (aislamiento por proyecto) -> `US4` (consulta de auditoría) -> `US5` (seeders) -> **Fase 8 (Pulido y validación)**.
- Dentro de cada historia: **Tests primero** (deben fallar antes de implementar) -> Modelos/Contratos/Policies -> Services -> Requests/Controllers/Vistas/Rutas -> Validación en verde.

## Estrategia de implementación (MVP incremental)

1. Completar Fases 1 y 2 para tener MongoDB `User`, `AuditLog`, `AuditLogger`, `EnsureUserIsActive` y layouts base.
2. Completar US1 (MVP de acceso y recuperación) y validar con Pest.
3. Completar US2 (gestión de usuarios) y US3 (aislamiento por proyecto) cerrando todos los requisitos P1.
4. Completar US4 (consulta de bitácora) y US5 (seeders) cerrando los requisitos P2.
5. Ejecutar Fase 8 (activos, Pint, Larastan, Pest con cobertura ≥ 80 %), `speckit-converge` y `python3 scripts/spec.py pre-pr --push`.
