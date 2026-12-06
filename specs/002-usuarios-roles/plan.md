# Plan de implementación: Usuarios, roles, aislamiento y auditoría

**Rama**: `002-usuarios-roles` | **Fecha**: 2026-12-06 | **Spec**: [spec.md](spec.md)

**Entrada**: Especificación en `specs/002-usuarios-roles/spec.md` con decisiones de diseño en [research.md](research.md), modelo de datos en [data-model.md](data-model.md) y contratos en `contracts/`.

## Resumen

Implementar la base de identidad, seguridad y trazabilidad de la aplicación sobre Laravel 13 y MongoDB 8.0: modelo `User` en MongoDB con dos roles (`superadmin` y `manager`), inicio y cierre de sesión con limitación de intentos y bloqueo inmediato de cuentas desactivadas, recuperación de contraseña con tokens TTL en MongoDB, CRUD completo de gestión de usuarios para el Superadmin con salvaguardas contra pérdida de gobierno, contrato reutilizable de aislamiento por proyecto (`ProjectScoped` + `ProjectScopePolicy`), bitácora de auditoría inmutable (`AuditLog` + `AuditLogger` + `AuditQueryService`), datos semilla idempotentes (1 Superadmin y 3 Administradores) y layout autenticado accesible en español según la guía de diseño.

## Contexto técnico

**Lenguaje/versión**: PHP 8.4; Node.js 22 LTS (compilación de activos Tailwind CSS 4 con Vite).

**Dependencias principales**: Laravel 13.x, `mongodb/laravel-mongodb` ^5.7, Tailwind CSS 4. Desarrollo y calidad: Pest 4, Larastan 3 (nivel 6), Laravel Pint. No se añaden dependencias nuevas.

**Almacenamiento**: MongoDB 8.0 con colecciones `users`, `password_reset_tokens` y `audit_logs` e índices versionados por migración (ver [data-model.md](data-model.md)).

**Pruebas**: Pest (unitarias y de integración/feature) escritas primero (TDD), con informe de cobertura Clover vía PCOV y objetivo ≥ 80 % en Services y Policies (y en todo código nuevo).

**Plataforma**: Contenedores Linux en Docker Compose (`src/compose.yaml`) y GitHub Actions (`ubuntu-latest`).

**Tipo de proyecto**: Aplicación web monolítica MVC renderizada en servidor con Blade.

**Objetivos de rendimiento**: Listados de usuarios y auditoría paginados (15 y 20 registros por página respectivamente) respaldados por índices en MongoDB; todas las consultas de autenticación y filtros usan campos indexados.

**Restricciones**: Sin secretos en repositorio ni en bitácora de auditoría; protección CSRF en todos los formularios; validación con Form Requests; autorización con Policies sin `Gate::before` global; WCAG 2.2 AA en español.

**Escala/alcance**: 1 spec (1 PR), 3 colecciones MongoDB, 3 Policies, 4 Services, 4 Controllers, 7 Form Requests, 1 Middleware, 1 Notification, 1 Seeder y vistas Blade en español.

## Constitution Check

*Puerta verificada antes de la fase 0 y revalidada después de la fase 1.*

| Principio | Cómo lo cumple el plan | Estado |
|---|---|---|
| I. PMBOK 7 | Esta spec provee el gobierno de roles y trazabilidad base requerido para las fases PMBOK de las specs 003 a 009. | Cumple |
| II. Aislamiento por proyecto | `UserPolicy`, `AuditLogPolicy` y `ProjectScopePolicy` (sobre `ProjectScoped`) autorizan toda acción con tests de acceso permitido y denegado, incluido gerente sobre proyecto ajeno. Sin `Gate::before` global. | Cumple |
| III. Trazabilidad | `AuditLogger` registra quién, qué, cuándo, `before` y `after` sin contraseñas; `AuditLog` es solo anexado en rutas, Policy y hooks de modelo. | Cumple |
| IV. Test-first | Todas las tareas de test en `tasks.md` preceden a sus tareas de implementación (rojo -> verde -> refactorizar); cobertura ≥ 80 % en Services y Policies. | Cumple |
| V. Calidad continua | Pint, Larastan nivel 6, Pest con cobertura y Quality Gate en el PR. | Cumple |
| VI. Usabilidad y accesibilidad | Interfaz en español, WCAG 2.2 AA, etiquetas explícitas, validaciones en línea, foco visible, estados con texto e icono, diálogo `<dialog>` accesible para desactivar usuarios y diseño responsive. | Cumple |
| VII. MVC simple | Controllers delgados, Form Requests para validación, Policies para autorización y Services (`AuthService`, `PasswordResetService`, `UserManagementService`, `AuditLogger`, `AuditQueryService`) para lógica de negocio. Sin dependencias nuevas. | Cumple |
| VIII. Specs pequeñas | Un PR acotado exclusivamente a la spec 002, demostrable con `UserSeeder` (1 Superadmin + 3 Administradores) sin invadir la spec 003. | Cumple |
| IX. ADR-002 | Exactamente 2 roles (`superadmin` y `manager`); versiones fijadas sin cambios. | Cumple |
| X. Diseño coherente | Tokens de `context/design/design-guidelines.md` en `src/resources/css/app.css`, acento morado `#6D28D9`, barra lateral blanca con usuario y rol al pie y semáforo solo para estados con texto e icono. | Cumple |
| XI. Modelo de datos | `data-model.md` documenta colecciones, documentos embebidos (`actor`, `before`, `after`), referencias y todos los índices con justificación. | Cumple |
| XII. Seguridad de base | Hash de contraseñas con Laravel, CSRF en formularios, Form Requests, rate limiting en login y recuperación, sin secretos en repositorio ni auditoría. | Cumple |
| XIII. Entorno reproducible | Todo se ejecuta mediante `docker compose` desde `src/`. | Cumple |
| XIV. SDD y flujo de equipo | Rama `002-usuarios-roles` desde `main` actualizado; ciclo completo hasta `converge` y `pre-pr --push`. | Cumple |
| XV. Idioma | Documentación e interfaz en español sin guion largo; código, clases y archivos en inglés. | Cumple |

**Resultado**: Sin violaciones. Revalidación posterior al diseño: aprobada sin excepciones.

## Arquitectura

```mermaid
flowchart LR
  subgraph Web["Capa HTTP (Laravel MVC)"]
    R["routes/web.php"] --> MW["Middleware auth + active"]
    MW --> C["Controllers delgados"]
    C --> FR["Form Requests"]
    C --> P["Policies: UserPolicy,<br/>AuditLogPolicy, ProjectScopePolicy"]
  end
  subgraph Logic["Services"]
    AS["AuthService"]
    PRS["PasswordResetService"]
    UMS["UserManagementService"]
    AL["AuditLogger (append-only)"]
    AQS["AuditQueryService"]
  end
  subgraph Data["MongoDB 8.0"]
    U[("users")]
    PRT[("password_reset_tokens (TTL)")]
    AUD[("audit_logs")]
  end
  C --> AS & PRS & UMS & AQS
  AS & PRS & UMS --> AL
  AS & UMS --> U
  PRS --> U & PRT
  AL & AQS --> AUD
```

## Estructura del proyecto

### Documentación (esta spec)

```text
specs/002-usuarios-roles/
├── spec.md
├── plan.md
├── research.md
├── data-model.md
├── quickstart.md
├── checklists/
│   └── requirements.md
├── contracts/
│   ├── rutas-y-auth.md
│   └── auditoria-y-aislamiento.md
└── tasks.md
```

### Código fuente (dentro de `src/`)

```text
src/
├── app/
│   ├── Contracts/
│   │   └── ProjectScoped.php
│   ├── Enums/
│   │   └── UserRole.php
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Auth/
│   │   │   │   ├── LoginController.php
│   │   │   │   └── PasswordResetController.php
│   │   │   ├── AuditLogController.php
│   │   │   ├── DashboardController.php
│   │   │   └── UserController.php
│   │   ├── Middleware/
│   │   │   └── EnsureUserIsActive.php
│   │   └── Requests/
│   │       ├── AuditLogFilterRequest.php
│   │       ├── ForgotPasswordRequest.php
│   │       ├── LoginRequest.php
│   │       ├── ResetPasswordRequest.php
│   │       ├── StoreUserRequest.php
│   │       ├── UpdateUserRequest.php
│   │       └── UserFilterRequest.php
│   ├── Models/
│   │   ├── AuditLog.php
│   │   ├── PasswordResetToken.php
│   │   └── User.php
│   ├── Notifications/
│   │   └── ResetPasswordNotification.php
│   ├── Policies/
│   │   ├── AuditLogPolicy.php
│   │   ├── ProjectScopePolicy.php
│   │   └── UserPolicy.php
│   ├── Providers/
│   │   └── AppServiceProvider.php
│   └── Services/
│       ├── AuditLogger.php
│       ├── AuditQueryService.php
│       ├── AuthService.php
│       ├── PasswordResetService.php
│       └── UserManagementService.php
├── bootstrap/
│   └── app.php                         # alias de middleware 'active'
├── database/
│   ├── factories/
│   │   └── UserFactory.php
│   ├── migrations/
│   │   └── 2026_12_06_000001_create_spec002_mongodb_indexes.php
│   └── seeders/
│       ├── DatabaseSeeder.php
│       └── UserSeeder.php
├── resources/
│   └── views/
│       ├── layouts/
│       │   ├── app.blade.php           # layout autenticado común con barra lateral
│       │   └── guest.blade.php         # layout de acceso
│       ├── auth/
│       │   ├── login.blade.php
│       │   ├── forgot-password.blade.php
│       │   └── reset-password.blade.php
│       ├── dashboard.blade.php
│       ├── users/
│       │   ├── index.blade.php
│       │   ├── create.blade.php
│       │   └── edit.blade.php
│       ├── audit-logs/
│       │   ├── index.blade.php
│       │   └── show.blade.php
│       └── errors/
│           └── 403.blade.php
├── routes/
│   └── web.php
└── tests/
    ├── Concerns/
    │   └── CleansMongoCollections.php
    ├── Unit/
    │   ├── AuditLoggerTest.php
    │   ├── AuthServiceTest.php
    │   ├── PasswordResetServiceTest.php
    │   ├── ProjectScopePolicyTest.php
    │   ├── UserManagementServiceTest.php
    │   └── UserPoliciesTest.php
    └── Feature/
        ├── AuditLogAccessTest.php
        ├── AuthenticationTest.php
        ├── PasswordResetTest.php
        ├── ProjectIsolationTest.php
        ├── UserManagementTest.php
        └── UserSeederTest.php
```

## Cambios en archivos compartidos

Cambios mínimos y avisados en el PR:
- `src/app/Models/User.php`: adaptado a `MongoDB\Laravel\Auth\User` con rol y estado activo.
- `src/app/Providers/AppServiceProvider.php`: registro de `Gate::policy(ProjectScoped::class, ProjectScopePolicy::class)`.
- `src/bootstrap/app.php`: alias de middleware `active` (`EnsureUserIsActive`) y redirección de invitados a `route('login')`.
- `src/routes/web.php`: nuevas rutas de autenticación, inicio, usuarios y auditoría, conservando `/estado`.
- `src/database/factories/UserFactory.php` y `src/database/seeders/DatabaseSeeder.php`: estados de rol/activo y llamada a `UserSeeder`.
- `docs/equipo/responsables.md`: actualización de estado de la fila 002 (si corresponde antes del PR).

## Riesgos y mitigaciones

| Riesgo | Mitigación |
|---|---|
| Estado residual en MongoDB entre tests | Trait `CleansMongoCollections` que limpia `users`, `password_reset_tokens` y `audit_logs` en `beforeEach` de los tests de la spec 002 (usando `pmbok_test`). |
| Larastan nivel 6 con modelos de `mongodb/laravel-mongodb` | Tipar explícitamente propiedades con PHPDoc `@property`, evitar magia sin tipar y ejecutar `composer analyse` en cada fase. |
| Exposición accidental de contraseñas o tokens en `audit_logs` | Sanitización recursiva en `AuditLogger` cubierta por tests unitarios y de integración dedicados. |
| Conflictos con la spec 003 | Respetar al 100 % los nombres de métodos, scopes, firma de `AuditLogger::record`, ausencia de `Gate::before` global y hueco de menú del layout común documentados en el contrato esperado por la spec 003. |

## Complexity Tracking

Sin violaciones a la constitución que justificar.
