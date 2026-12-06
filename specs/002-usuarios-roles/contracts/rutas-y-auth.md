# Contrato de rutas, autenticación y gestión de usuarios

**Spec**: `specs/002-usuarios-roles/spec.md`

## 1. Rutas públicas y de acceso (`middleware: guest`)

| Método | Ruta | Nombre | Controlador | Validación | Resultado |
|---|---|---|---|---|---|
| `GET` | `/` | - | Redirección | - | Redirige a `dashboard` si autenticado o a `login` si invitado. |
| `GET` | `/estado` | `estado` | `StatusController` | - | Pública sin cambios (spec 001). |
| `GET` | `/iniciar-sesion` | `login` | `Auth\LoginController@create` | - | Vista de inicio de sesión en español. |
| `POST` | `/iniciar-sesion` | `login.store` | `Auth\LoginController@store` | `LoginRequest` (email, password, remember; rate limit 5/min) | 302 a `dashboard` si válido; 302 con error en `email` si inválido o inactivo; registra `auth.login_succeeded` o `auth.login_failed`. |
| `GET` | `/recuperar-contrasena` | `password.request` | `Auth\PasswordResetController@requestForm` | - | Formulario de solicitud de recuperación. |
| `POST` | `/recuperar-contrasena` | `password.email` | `Auth\PasswordResetController@sendLink` | `ForgotPasswordRequest` (email; `throttle:5,1`) | 302 con mensaje neutro de confirmación; si el usuario existe y está activo envía notificación y registra `auth.password_reset_requested`. |
| `GET` | `/restablecer-contrasena/{token}` | `password.reset` | `Auth\PasswordResetController@resetForm` | Query `email` | Formulario de nueva contraseña con token y correo. |
| `POST` | `/restablecer-contrasena` | `password.update` | `Auth\PasswordResetController@reset` | `ResetPasswordRequest` (token, email, password min 8 confirmed; `throttle:5,1`) | 302 a `login` con confirmación si válido (invalida token, registra `auth.password_reset_completed`); 302 con error si token expirado, inválido o usuario inactivo. |

## 2. Rutas autenticadas (`middleware: ['auth', 'active']`)

Si el usuario autenticado fue desactivado, `EnsureUserIsActive` (`active`) cierra la sesión, invalida el estado y redirige a `route('login')` con un aviso en español.

| Método | Ruta | Nombre | Controlador | Autorización | Resultado |
|---|---|---|---|---|---|
| `POST` | `/cerrar-sesion` | `logout` | `Auth\LoginController@destroy` | Usuario autenticado + CSRF | Registra `auth.logout`, invalida sesión y redirige a `login`. |
| `GET` | `/inicio` | `dashboard` | `DashboardController` | Usuario autenticado y activo | Pantalla inicial según rol (resumen y accesos permitidos). |

## 3. Gestión de usuarios (solo Superadmin, `UserPolicy`)

Cualquier Administrador que acceda a estas rutas recibe HTTP 403 con la vista `errors/403.blade.php`.

| Método | Ruta | Nombre | Controlador | Validación / Policy | Auditoría |
|---|---|---|---|---|---|
| `GET` | `/usuarios` | `users.index` | `UserController@index` | `viewAny` (`User::class`); filtros `search`, `role`, `status` | - |
| `GET` | `/usuarios/crear` | `users.create` | `UserController@create` | `create` (`User::class`) | - |
| `POST` | `/usuarios` | `users.store` | `UserController@store` | `StoreUserRequest` + `create` | `user.created` |
| `GET` | `/usuarios/{user}/editar` | `users.edit` | `UserController@edit` | `update` (`$user`) | - |
| `PUT` | `/usuarios/{user}` | `users.update` | `UserController@update` | `UpdateUserRequest` + `update` | `user.updated` y/o `user.role_changed` |
| `PATCH` | `/usuarios/{user}/desactivar` | `users.deactivate` | `UserController@deactivate` | `deactivate` (`$user`) | `user.deactivated` |
| `PATCH` | `/usuarios/{user}/reactivar` | `users.reactivate` | `UserController@reactivate` | `reactivate` (`$user`) | `user.reactivated` |

## 4. Bitácora de auditoría (solo Superadmin, `AuditLogPolicy`, solo lectura)

No existen rutas de creación manual, edición ni eliminación.

| Método | Ruta | Nombre | Controlador | Autorización / Validación |
|---|---|---|---|---|
| `GET` | `/auditoria` | `audit-logs.index` | `AuditLogController@index` | `viewAny` (`AuditLog::class`); `AuditLogFilterRequest` (`actor_id`, `action`, `subject_type`, `date_from`, `date_to`) |
| `GET` | `/auditoria/{auditLog}` | `audit-logs.show` | `AuditLogController@show` | `view` (`$auditLog`) |
