# Modelo de datos: Usuarios, roles, aislamiento y auditoría

**Spec**: `specs/002-usuarios-roles/spec.md` | **Motor**: MongoDB 8.0 (`mongodb/laravel-mongodb` ^5.7)

Este documento describe las colecciones de MongoDB creadas o adaptadas por la spec 002, qué datos se embeben, qué datos se referencian y qué índices se crean con su justificación (principio XI de la constitución).

---

## 1. Colección `users`

Almacena las cuentas autorizadas del sistema (Superadmin y Administrador).

| Campo | Tipo MongoDB | Restricciones | Descripción |
|---|---|---|---|
| `_id` | `ObjectId` | Clave primaria generada por MongoDB | Identificador único del usuario (`$user->getKey()`). |
| `name` | `string` | Obligatorio, mínimo 2, máximo 120 caracteres | Nombre completo visible en la interfaz y en futuros proyectos. |
| `email` | `string` | Obligatorio, formato email válido, máximo 180 caracteres, normalizado (trim + minúsculas), único | Correo único de autenticación y recuperación. |
| `password` | `string` | Obligatorio al crear/restablecer (mínimo 8 caracteres en texto plano), guardado con hash bcrypt de Laravel, oculto en serialización | Contraseña protegida del usuario. |
| `role` | `string` | Obligatorio, valores permitidos: `superadmin`, `manager` | Rol único del usuario (en UI: "Superadmin" y "Administrador"). |
| `active` | `bool` | Obligatorio, valor por defecto `true` | Indica si la cuenta puede iniciar sesión y operar en el sistema. |
| `remember_token` | `string \| null` | Nullable, oculto en serialización | Token de sesión persistente gestionado por Laravel. |
| `created_at` | `UTCDateTime` | Automático | Fecha y hora de creación de la cuenta. |
| `updated_at` | `UTCDateTime` | Automático | Fecha y hora de última modificación. |

**Qué se embebe y qué se referencia**:
- Todo el perfil básico de autenticación reside en un único documento autocontenido (`users`), ya que siempre se lee completo al autenticar o autorizar.
- Futuras colecciones (`projects` en la spec 003) referencian a `users._id` mediante `manager_id` (como string/ObjectId).
- `users` no embebe listas de proyectos ni logs para evitar crecimiento ilimitado del documento y contención de escritura.

**Índices de `users`**:
1. `users_email_unique`: `{ email: 1 }` (`unique: true`). Garantiza unicidad de correo y acelera el inicio de sesión y recuperación.
2. `users_role_active_idx`: `{ role: 1, active: 1 }`. Acelera el listado filtrado por rol/estado, la verificación del último Superadmin activo y el scope `User::query()->managers()->active()` usado por la spec 003.

**Transiciones de estado (`User.active`)**:
- `true` (activo) -> `false` (inactivo): permitido solo si el actor es Superadmin, el objetivo no es el propio actor y permanece al menos un Superadmin activo.
- `false` (inactivo) -> `true` (activo): permitido solo si el actor es Superadmin.
- No existe borrado físico.

---

## 2. Colección `password_reset_tokens`

Almacena tokens temporales de un solo uso para restablecimiento de contraseña.

| Campo | Tipo MongoDB | Restricciones | Descripción |
|---|---|---|---|
| `_id` | `ObjectId` | Clave primaria | Identificador del registro. |
| `email` | `string` | Obligatorio, normalizado (trim + minúsculas), único | Correo del usuario que solicitó el restablecimiento. |
| `token` | `string` | Obligatorio, hash bcrypt del token de 64 caracteres | Valor protegido del token (nunca en texto plano). |
| `expires_at` | `UTCDateTime` | Obligatorio (`created_at + 60 minutos`) | Momento de caducidad del enlace. |
| `created_at` | `UTCDateTime` | Obligatorio | Momento de generación del token. |

**Qué se embebe y qué se referencia**:
- Se almacena en una colección separada (en lugar de embeberse en `users`) para aprovechar un índice TTL nativo de MongoDB que expira documentos automáticamente sin mutar `users.updated_at`.
- Se relaciona con `users` por `email` normalizado; cada nueva solicitud sobrescribe el registro previo para ese correo (solo el último enlace es válido).

**Índices de `password_reset_tokens`**:
1. `password_reset_tokens_email_unique`: `{ email: 1 }` (`unique: true`). Permite búsqueda O(log n) y garantiza a lo sumo un token vigente por correo.
2. `password_reset_tokens_expires_ttl`: `{ expires_at: 1 }` (`expireAfterSeconds: 0`). Elimina automáticamente tokens vencidos en MongoDB.

---

## 3. Colección `audit_logs`

Bitácora de auditoría inmutable (solo anexado) para la spec 002 y todas las specs posteriores.

| Campo | Tipo MongoDB | Restricciones | Descripción |
|---|---|---|---|
| `_id` | `ObjectId` | Clave primaria | Identificador único del asiento de auditoría. |
| `action` | `string` | Obligatorio, máximo 80 caracteres, formato `entidad.evento` (ej. `user.created`, `auth.login_succeeded`, `project.phase_advanced`) | Acción normalizada ejecutada. |
| `subject_type` | `string` | Obligatorio, máximo 60 caracteres (ej. `user`, `project`) | Tipo de entidad sobre la que recayó la acción. |
| `subject_id` | `string` | Obligatorio, máximo 64 caracteres | Identificador de la entidad afectada (o `unknown` en login fallido con correo inexistente). |
| `actor_id` | `string \| null` | Nullable, máximo 64 caracteres | Identificador del usuario que ejecutó la acción (`null` si no había usuario reconocido). |
| `actor` | `object \| null` | Subdocumento embebido nullable: `{ id: string, name: string, email: string, role: string }` | Instantánea histórica del actor en el momento del evento. |
| `before` | `object \| null` | Subdocumento embebido nullable, sanitizado sin claves secretas | Estado previo al cambio (`null` en altas o inicios de sesión). |
| `after` | `object \| null` | Subdocumento embebido nullable, sanitizado sin claves secretas | Estado posterior al cambio (`null` en bajas cuando aplique). |
| `occurred_at` | `UTCDateTime` | Obligatorio | Marca de tiempo exacta del evento en UTC. |

**Qué se embebe y qué se referencia**:
- `actor`, `before` y `after` se **embeben** directamente en cada asiento de `audit_logs`:
  - `actor` captura nombre, correo y rol en el instante de la acción, preservando la veracidad histórica aunque el usuario cambie después de nombre o rol y evitando consultas `$lookup` al renderizar la tabla de auditoría.
  - `before` y `after` aprovechan el esquema flexible de MongoDB para almacenar instantáneas heterogéneas (usuarios hoy; proyectos, actas, líneas base y cambios en las specs 003 a 009) sin migraciones de columnas.
- `actor_id` y `subject_id` se mantienen como campos de primer nivel indexados para filtrar rápidamente por usuario o por proyecto/entidad.

**Índices de `audit_logs`**:
1. `audit_logs_occurred_at_desc`: `{ occurred_at: -1 }`. Ordenamiento cronológico por defecto (más reciente primero).
2. `audit_logs_actor_occurred_idx`: `{ actor_id: 1, occurred_at: -1 }`. Filtrado por usuario actor ordenado por fecha.
3. `audit_logs_action_occurred_idx`: `{ action: 1, occurred_at: -1 }`. Filtrado por tipo de acción ordenado por fecha.
4. `audit_logs_subject_occurred_idx`: `{ subject_type: 1, subject_id: 1, occurred_at: -1 }`. Filtrado por tipo de entidad e historial de una entidad concreta (preparado para historial por proyecto desde la spec 003).

**Regla de inmutabilidad**:
- Solo anexado: la colección nunca admite `update` ni `delete` desde la aplicación (reforzado en rutas, `AuditLogPolicy` y eventos del modelo `AuditLog`).

---

## 4. Contrato en memoria `ProjectScoped` (sin colección en spec 002)

La spec 002 no crea la colección `projects` (pertenece a la spec 003). Define la interfaz PHP `App\Contracts\ProjectScoped`:

- `getProjectId(): string`
- `getProjectManagerId(): ?string`

Cualquier modelo futuro con alcance de proyecto implementa esta interfaz para reutilizar `App\Policies\ProjectScopePolicy` con aislamiento estricto por proyecto.
