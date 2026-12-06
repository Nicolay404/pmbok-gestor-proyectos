# Contrato de servicios: Auditoría, modelo de usuario y aislamiento por proyecto

**Spec**: `specs/002-usuarios-roles/spec.md`
**Consumidores**: Spec 002 y specs posteriores (003 a 012).

## 1. Superficie de `App\Models\User`

Compatible con el contrato esperado por la spec 003:

- Colección MongoDB `users`, clave primaria `_id` (`$user->getKey()`).
- Atributos públicos: `name`, `email`, `role` (`App\Enums\UserRole`), `active` (`bool`).
- Métodos de rol y estado:
  - `isSuperadmin(): bool`
  - `isManager(): bool`
  - `isActive(): bool`
- Scopes de consulta:
  - `User::query()->active()`
  - `User::query()->managers()`
  - `User::query()->superadmins()`
  - `User::query()->role(UserRole|string $role)`
  - `User::query()->searchTerm(string $term)`
- Estados de `UserFactory`:
  - `User::factory()->superadmin()`
  - `User::factory()->manager()`
  - `User::factory()->inactive()`

## 2. Servicio `App\Services\AuditLogger`

```php
public function record(
    string $action,
    string $subjectType,
    string $subjectId,
    ?array $before,
    ?array $after,
    ?User $actor = null,
): void;
```

**Garantías**:
- Si `$actor` es `null`, intenta resolver `Auth::user()` (solo si es instancia de `App\Models\User`); si no hay usuario autenticado, registra `actor_id = null` y `actor = null`.
- Sanitiza recursivamente `$before` y `$after` eliminando claves sensibles (`password`, `password_confirmation`, `current_password`, `remember_token`, `token`).
- Persiste el asiento en `audit_logs` con `occurred_at` en UTC.
- Catálogo de acciones emitidas por la spec 002:
  - `auth.login_succeeded`
  - `auth.login_failed`
  - `auth.logout`
  - `auth.password_reset_requested`
  - `auth.password_reset_completed`
  - `user.created`
  - `user.updated`
  - `user.role_changed`
  - `user.deactivated`
  - `user.reactivated`

## 3. Aislamiento por proyecto (`App\Contracts\ProjectScoped` y `App\Policies\ProjectScopePolicy`)

```php
interface ProjectScoped
{
    public function getProjectId(): string;

    public function getProjectManagerId(): ?string;
}
```

**Matriz de permisos de `ProjectScopePolicy`**:

| Rol y estado | `viewAny` | `view` (proyecto propio) | `view` (proyecto ajeno) | `manage` (proyecto propio) | `manage` (proyecto ajeno) |
|---|---|---|---|---|---|
| Superadmin activo | Permitido | Permitido (lectura) | Permitido (lectura) | Denegado | Denegado |
| Administrador activo | Permitido | Permitido | Denegado | Permitido | Denegado |
| Usuario inactivo (cualquier rol) | Denegado | Denegado | Denegado | Denegado | Denegado |

**Regla sobre `Gate::before`**:
- La spec 002 no registra ningún `Gate::before` global para el Superadmin, preservando el modo lectura sobre proyectos y entregables en las specs posteriores.
