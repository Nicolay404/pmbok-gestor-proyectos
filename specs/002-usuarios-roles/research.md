# Investigación técnica: Usuarios, roles, aislamiento y auditoría

**Spec**: `specs/002-usuarios-roles/spec.md` | **Fecha**: 2026-12-06

## R1. Modelo `User` sobre MongoDB con `mongodb/laravel-mongodb` ^5.7

- **Decisión**: Migrar `App\Models\User` para extender `MongoDB\Laravel\Auth\User` (driver `mongodb`, colección `users`) y usar un enum respaldado `App\Enums\UserRole` (`superadmin` y `manager`, mostrados en español como "Superadmin" y "Administrador").
- **Justificación**: La constitución (principios VII y IX) establece MongoDB 8.0 como única base de datos del sistema mediante `mongodb/laravel-mongodb` ^5.7. Extender `MongoDB\Laravel\Auth\User` integra el guard `web` de Laravel de forma nativa, expone `_id` como ObjectId accesible mediante `$user->getKey()` y satisface el contrato esperado por la spec 003 (`isSuperadmin()`, `isManager()`, `isActive()`, scopes `managers()` y `active()`).
- **Alternativas consideradas**:
  - Mantener `Illuminate\Foundation\Auth\User` sobre SQLite: rechazada porque viola el principio VII (MongoDB es la única base de datos).
  - Usar un paquete externo de roles y permisos (como Spatie Permission): rechazada porque el sistema tiene exactamente dos roles fijos (principio IX y ADR-002 D1) y añadir dependencias sin justificación viola el principio VII.

## R2. Recuperación de contraseña nativa en MongoDB

- **Decisión**: Implementar `App\Services\PasswordResetService` junto con el modelo `App\Models\PasswordResetToken` (colección `password_reset_tokens` con índice único en `email` e índice TTL en `expires_at`) y la notificación en español `App\Notifications\ResetPasswordNotification`.
- **Justificación**: Evita inconsistencias del `DatabaseTokenRepository` relacional con timestamps de MongoDB, garantiza tokens de un solo uso con hash (`Hash::make`), expiración exacta de 60 minutos, bloqueo explícito de usuarios desactivados y registro automático de `auth.password_reset_requested` y `auth.password_reset_completed` en `AuditLogger`. En desarrollo local usa `MAIL_MAILER=log` (ya configurado en `src/.env.example`) y en tests usa `Notification::fake()` / `MAIL_MAILER=array`.
- **Alternativas consideradas**:
  - Usar el `PasswordBroker` por defecto sobre `DB::table('password_reset_tokens')`: rechazada por acoplar la limpieza y formatos de fecha al repositorio SQL y dificultar la verificación uniforme de usuarios desactivados y la auditoría en un mismo servicio.

## R3. Invalidación inmediata de sesiones de usuarios desactivados

- **Decisión**: Crear el middleware `App\Http\Middleware\EnsureUserIsActive` (alias `active` en `src/bootstrap/app.php`) aplicado junto a `auth` en todas las rutas protegidas.
- **Justificación**: `SESSION_DRIVER=file` no permite buscar sesiones por `user_id` sin escanear archivos. Validar `$request->user()->isActive()` en cada petición autenticada cierra la sesión (`Auth::logout()`), invalida el ID de sesión, regenera el token CSRF y redirige a `route('login')` con mensaje claro en español. Cumple FR-003 y el contrato esperado por la spec 003.
- **Alternativas consideradas**:
  - Cambiar el driver de sesión a MongoDB para borrar sesiones remotas: rechazada por innecesaria complejidad y por cambiar una decisión de base establecida en la spec 001 (`SESSION_DRIVER=file`).

## R4. Aislamiento por proyecto sin invadir la spec 003

- **Decisión**: Definir la interfaz reutilizable `App\Contracts\ProjectScoped` (`getProjectId(): string` y `getProjectManagerId(): ?string`) y la Policy `App\Policies\ProjectScopePolicy` (registrada para `ProjectScoped`), junto con `App\Policies\UserPolicy` y `App\Policies\AuditLogPolicy`. No registrar un `Gate::before` global para el Superadmin.
- **Justificación**: Cumple los principios II y VIII: prueba de forma exhaustiva el aislamiento entre gerentes (acceso permitido a proyectos propios, 403 en proyectos ajenos, modo lectura del Superadmin y denegación para inactivos) sin crear prematuramente el modelo ni las pantallas del portafolio de proyectos que pertenecen a la spec 003. Además respeta explícitamente la petición del contrato de la spec 003 de no introducir un `Gate::before` global.
- **Alternativas consideradas**:
  - Crear un modelo `Project` completo en la spec 002: rechazada porque invade el alcance de la spec 003 y provocaría conflictos de merge.
  - Usar `Gate::before` devolviendo `true` para Superadmin: rechazada porque otorgaría escritura al Superadmin sobre entregables y fases donde debe tener solo lectura.

## R5. Bitácora de auditoría inmutable y reutilizable

- **Decisión**: Crear el modelo `App\Models\AuditLog` (colección `audit_logs`), el servicio de escritura `App\Services\AuditLogger` con la firma compatible con la spec 003 (`record(string $action, string $subjectType, string $subjectId, ?array $before, ?array $after, ?User $actor = null): void`) y el servicio de consulta `App\Services\AuditQueryService`.
- **Justificación**: Separa escritura reutilizable (inyectable en las specs 002 a 010) de consulta filtrada y paginada para el Superadmin. La inmutabilidad se protege en tres capas: ausencia de rutas de edición o borrado, `AuditLogPolicy` retornando `false` en `update`/`delete` y hooks de modelo (`updating`/`deleting`) que lanzan `LogicException`. `AuditLogger` elimina recursivamente claves sensibles (`password`, `password_confirmation`, `current_password`, `remember_token`, `token`) antes de persistir.
- **Alternativas consideradas**:
  - Usar un paquete de auditoría genérico (como `spatie/laravel-activitylog`): rechazada por principio VII (sin dependencias fuera del stack) y por riesgo de incompatibilidad con `mongodb/laravel-mongodb` ^5.7 y Laravel 13.

## R6. Índices en MongoDB

- **Decisión**: Crear una migración Laravel compatible con MongoDB (`src/database/migrations/2026_12_06_000001_create_spec002_mongodb_indexes.php`) que asegure los índices en `users`, `password_reset_tokens` y `audit_logs`, ejecutada de forma idempotente en arranque/pruebas y documentada en `data-model.md`.
- **Justificación**: `mongodb/laravel-mongodb` soporta `Schema::connection('mongodb')->create(...)` con `unique()`, `index()` y `expire()`. Tener los índices versionados en migraciones garantiza reproducibilidad entre desarrolladores y CI.
- **Alternativas consideradas**:
  - Crear índices manualmente en `mongosh`: rechazada porque rompe el principio XIII (entorno reproducible).

## R7. Interfaz común y accesibilidad (WCAG 2.2 AA)

- **Decisión**: Crear `resources/views/layouts/app.blade.php` (layout autenticado con barra lateral blanca, acento morado `#6D28D9`, usuario y rol visibles al pie y hueco extensible para los menús de futuras specs), `resources/views/layouts/guest.blade.php` (pantallas de acceso centradas y limpias) y `resources/views/errors/403.blade.php`.
- **Justificación**: Reutiliza exactamente los tokens ya definidos en `src/resources/css/app.css` y `context/design/design-guidelines.md`. Mantiene intacto `resources/views/layouts/base.blade.php` y `estado.blade.php` para evitar regresiones en la spec 001. Para confirmar desactivación de usuarios se usa `<dialog>` nativo accesible con manejo de foco y tecla Escape.
- **Alternativas consideradas**:
  - Modificar `layouts/base.blade.php` con navegación autenticada: rechazada porque `estado.blade.php` es pública y no debe depender de sesión ni alterar pruebas existentes.
