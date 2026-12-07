# Contrato esperado de la spec 002 (usuarios, roles, aislamiento y auditoría)

**Para:** la persona responsable de la spec 002 (rafapalacios5) y quien implemente la 003.

La spec 003 se planifica antes de que exista la 002. Este documento lista **solo** lo que la 003 usa de la 002, para que su plan lo respete o avise si no encaja. Si la 002 elige nombres distintos, basta con ajustar estas pocas piezas en el PR de la 003; nada más depende de la 002.

## Verificación contra la 002 integrada (PR #10, 2026-12-06)

La 002 cumple este contrato ([su contrato](../../002-usuarios-roles/contracts/auditoria-y-aislamiento.md)). Diferencias y añadidos que la 003 adopta:

- Las rutas autenticadas usan el middleware `['auth', 'active']` (el alias `active` cierra la sesión de un usuario desactivado).
- El rol del gerente se guarda como `manager` (`App\Enums\UserRole::Manager`), con etiqueta "Administrador".
- La 002 ya ofrece `App\Contracts\ProjectScoped` (`getProjectId()`, `getProjectManagerId()`) y `App\Policies\ProjectScopePolicy` (`viewAny`, `view`, `manage`). El modelo `Project` de la 003 implementa `ProjectScoped`, y `ProjectPolicy` delega en `ProjectScopePolicy` las reglas de ver y gestionar y añade las propias (crear, editar, cambiar estado, retroceder).
- No hay `Gate::before` global: el Superadmin queda en modo lectura, como pide FR-005.
- Layout autenticado: `layouts/app.blade.php`; vista 403 en español: `errors/403.blade.php`.
- Usuarios de demostración: `pmo@pmbok.local` y `gerente1` a `gerente3@pmbok.local` (`UserSeeder`).

## 1. Modelo de usuario

`App\Models\User` sobre MongoDB (`mongodb/laravel-mongodb`), colección `users`.

| Lo que usa la 003 | Forma esperada | Para qué |
|---|---|---|
| Identificador | `_id` (ObjectId), accesible como `$user->getKey()` | `projects.manager_id`, `created_by`, `recorded_by`, `completed_by` |
| Nombre visible | `$user->name` | Portafolio, ficha del proyecto, historial de fases |
| Rol Superadmin | `$user->isSuperadmin(): bool` | Policies |
| Rol Administrador (gerente) | `$user->isManager(): bool` | Policies y validación de asignación (FR-003) |
| Usuario activo | `$user->active: bool` (o `isActive(): bool`) | Solo se asigna un gerente activo (FR-003); aviso de proyectos con gerente desactivado |
| Consulta de gerentes activos | `User::query()->managers()->active()` (scopes) o equivalente | Selector de gerente al crear o reasignar |

Un usuario tiene **un** rol. La 003 no crea ni modifica usuarios.

## 2. Autenticación

- Guard `web` por sesión y middleware `auth` de Laravel. Todas las rutas de la 003 van dentro de `auth`.
- Un usuario desactivado no puede iniciar sesión, y si tiene sesión abierta, su siguiente petición la cierra.
- Una ruta de inicio de sesión con nombre `login` (la usa el redirect por defecto de Laravel).

## 3. Autorización

- La 002 registra sus Policies con el descubrimiento automático de Laravel; la 003 añade `ProjectPolicy`, `DeliverableTemplatePolicy` y `ProjectStatusSettingPolicy` con el mismo mecanismo.
- La 003 **no** usa `Gate::before` para dar todo al Superadmin: el Superadmin tiene modo lectura en entregables y fases (FR-005), así que cada habilidad se decide explícitamente. Se pide a la 002 que tampoco lo registre de forma global, o que lo limite a sus propias habilidades.
- Una respuesta 403 se muestra con una vista de error en español del layout común (la 002 o la 003 la crean; quien llegue primero).

## 4. Bitácora de auditoría

Un servicio inyectable, por ejemplo `App\Services\AuditLogger`, con una operación de este estilo:

```php
public function record(
    string $action,          // p. ej. 'project.created', 'project.phase_advanced'
    string $subjectType,     // p. ej. 'project', 'deliverable_template', 'project_status'
    string $subjectId,
    ?array $before,          // valores anteriores (null en altas)
    ?array $after,           // valores nuevos (null en bajas)
    ?User $actor = null,     // por defecto, el usuario autenticado
): void;
```

- Solo anexado; ningún rol edita ni borra entradas (principio III).
- La 003 llama a `record` después de cada escritura con éxito (research R8). Acciones que emitirá: `project.created`, `project.updated`, `project.manager_changed`, `project.status_changed`, `project.phase_advanced`, `project.phase_rejected`, `project.phase_retreated`, `deliverable.completed`, `deliverable.reopened`, `deliverable.added`, `deliverable.removed`, `deliverable_template.created`, `deliverable_template.updated`, `deliverable_template.deactivated`, `project_status.updated`.
- La consulta y los filtros de la bitácora son de la 002; la 003 solo escribe.

## 5. Datos semilla de demostración

- Un Superadmin y al menos **dos** gerentes activos con correos conocidos (documentados en el `quickstart.md` de la 002).
- Un seeder de usuarios que la 003 pueda ejecutar antes del suyo (`DatabaseSeeder` llama primero a los de la 002).
- Para la fábrica de tests: `User::factory()->superadmin()` y `User::factory()->manager()` (o estados equivalentes), y `->inactive()`.

## 6. Interfaz común

- Layout autenticado (`layouts/app.blade.php` o similar) con barra lateral y un hueco para el menú de cada spec. La 003 añade las entradas "Portafolio" y, para el Superadmin, "Configuración > Plantilla de entregables" y "Configuración > Estados de proyecto".

## Qué hace la 003 si la 002 aún no está en `main`

No se implementa código de la 003 que dependa de esta superficie hasta que la 002 esté integrada (roadmap). Al empezar `implement`, lo primero es contrastar este documento con el código real de la 002 y anotar las diferencias en el PR.
