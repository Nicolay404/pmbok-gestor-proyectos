# Especificación de la funcionalidad: Usuarios, roles, aislamiento y auditoría

**Rama de la funcionalidad**: `002-usuarios-roles`

**Creada**: 2026-12-06

**Estado**: Completa para planificación

**Entrada**: "Necesitamos gestionar el acceso al sistema con dos roles. El Superadmin (líder de la PMO) administra usuarios: los crea, desactiva y asigna el rol de Administrador (gerente de proyecto). Los usuarios inician sesión con correo y contraseña y pueden recuperar la contraseña. Un gerente solo puede ver y gestionar los proyectos que tiene asignados y nunca los de otros gerentes; el Superadmin puede consultar todos. Toda acción relevante del sistema (inicios de sesión, cambios de usuarios y roles y, en el futuro, cambios en proyectos) debe quedar en una bitácora de auditoría con quién, qué, cuándo y los valores anterior y nuevo, consultable y filtrable por el Superadmin."

## Clarifications

### Session 2026-12-06

Análisis de cobertura y consistencia contrastado con la constitución del proyecto, `ADR-002` y el contrato de integración previsto para las siguientes especificaciones:

- Q: ¿Existen roles adicionales (como sponsor, cliente o miembro del equipo) o registro público de cuentas? → A: No. Solo existen los roles Superadmin (líder de la PMO) y Administrador (gerente de proyecto), sin autorregistro público; únicamente el Superadmin crea cuentas.
- Q: ¿Qué sucede cuando un usuario es desactivado mientras mantiene una sesión abierta? → A: No puede volver a iniciar sesión y, si ya tenía una sesión activa, su siguiente petición autenticada se rechaza y su sesión se cierra de inmediato con un mensaje claro.
- Q: ¿Puede un Superadmin desactivarse a sí mismo o dejar el sistema sin ningún Superadmin activo? → A: No. El sistema impide la autodesactivación y cualquier cambio de rol que deje al sistema sin al menos un Superadmin activo.
- Q: ¿Qué sucede con la privacidad al solicitar la recuperación de contraseña y al registrar eventos de auditoría? → A: La solicitud de recuperación siempre muestra un mensaje neutro sin revelar si el correo existe; la bitácora de auditoría nunca registra contraseñas ni tokens sensibles en los valores anteriores o nuevos.
- Q: ¿Cómo se verifica el aislamiento por proyecto antes de que exista el portafolio completo de la spec 003? → A: Esta especificación establece y prueba el mecanismo reutilizable de autorización por proyecto (propiedad del gerente asignado y lectura para el Superadmin) que las especificaciones posteriores aplican a proyectos y entregables.

## Escenarios de usuario y pruebas *(obligatorio)*

### Historia 1 - Inicio de sesión, cierre de sesión y recuperación de contraseña (Prioridad: P1)

Un usuario registrado (Superadmin o Administrador) inicia sesión con su correo electrónico y contraseña para acceder al sistema según su rol, puede cerrar su sesión de forma segura y puede recuperar el acceso mediante un enlace temporal de restablecimiento si olvida su contraseña.

**Por qué esta prioridad**: sin autenticación segura ni recuperación de acceso, ningún rol puede operar en la aplicación ni diferenciarse sus permisos.

**Prueba independiente**: iniciar sesión con credenciales válidas de cada rol, comprobar que las credenciales inválidas o de cuentas desactivadas son rechazadas, cerrar sesión y completar el flujo completo de solicitud y restablecimiento de contraseña.

**Escenarios de aceptación**:

1. **Dado** un usuario activo con credenciales válidas, **cuando** envía su correo y contraseña en la pantalla de inicio de sesión, **entonces** accede a su pantalla inicial con su nombre, su rol visible y las opciones permitidas para ese rol.
2. **Dado** un visitante que intenta entrar con correo o contraseña incorrectos, **cuando** envía el formulario, **entonces** el acceso es rechazado con un mensaje claro que no revela qué dato falló y el intento fallido queda en la bitácora de auditoría.
3. **Dado** un usuario desactivado, **cuando** intenta iniciar sesión con sus credenciales anteriores, **entonces** el acceso es rechazado informando que la cuenta no está activa.
4. **Dado** un usuario autenticado, **cuando** cierra sesión, **entonces** su sesión queda invalidada, se le redirige al inicio de sesión y ya no puede acceder a pantallas protegidas sin volver a autenticarse.
5. **Dado** un usuario activo que olvidó su contraseña, **cuando** solicita recuperación indicando su correo, **entonces** recibe una confirmación neutra (sin revelar si el correo está registrado) y se emite un enlace temporal de un solo uso para definir una nueva contraseña; al completarlo, puede iniciar sesión con la nueva contraseña y el enlace deja de ser válido.
6. **Dado** un visitante no autenticado, **cuando** intenta acceder a cualquier pantalla protegida, **entonces** es redirigido automáticamente a la pantalla de inicio de sesión.

---

### Historia 2 - Gestión de usuarios y asignación de roles por el Superadmin (Prioridad: P1)

El Superadmin (líder de la PMO) administra el directorio de usuarios del sistema: consulta el listado con filtros, crea nuevas cuentas asignando el rol Superadmin o Administrador, edita nombre, correo o rol de cuentas existentes, y desactiva o reactiva usuarios según las necesidades de la organización.

**Por qué esta prioridad**: es la única vía para incorporar gerentes de proyecto, ajustar sus permisos y revocar accesos sin perder trazabilidad histórica.

**Prueba independiente**: iniciar sesión como Superadmin, crear un nuevo gerente, editar sus datos y rol, desactivarlo, verificar que ya no puede iniciar sesión, reactivarlo y comprobar que un Administrador recibe acceso denegado al intentar entrar a la gestión de usuarios.

**Escenarios de aceptación**:

1. **Dado** un Superadmin autenticado, **cuando** accede a la sección de usuarios, **entonces** ve el listado de todas las cuentas con nombre, correo, rol y estado (activo o inactivo), y puede filtrar por texto (nombre o correo), rol y estado.
2. **Dado** un Superadmin autenticado, **cuando** crea un usuario con nombre, correo único, contraseña válida y rol (Superadmin o Administrador), **entonces** la cuenta queda activa, aparece en el listado y puede iniciar sesión inmediatamente.
3. **Dado** un Superadmin autenticado, **cuando** intenta crear o editar un usuario con un correo ya existente o datos incompletos, **entonces** la operación se rechaza con mensajes de validación claros junto a cada campo.
4. **Dado** un Superadmin autenticado, **cuando** cambia el rol o los datos de un usuario existente, **entonces** los cambios se guardan y el evento queda registrado en la bitácora de auditoría con valores anterior y nuevo.
5. **Dado** un Superadmin autenticado, **cuando** desactiva a otro usuario, **entonces** el usuario queda inactivo sin eliminarse su historial, no puede iniciar sesión y, si tenía sesión activa, su siguiente petición es rechazada y su sesión se cierra.
6. **Dado** un Superadmin autenticado, **cuando** intenta desactivarse a sí mismo o cambiar su rol siendo el único Superadmin activo, **entonces** el sistema bloquea la operación con una explicación clara para evitar pérdida de gobierno.
7. **Dado** un Administrador autenticado, **cuando** intenta consultar, crear, editar o desactivar usuarios directamente por URL o formulario, **entonces** recibe una respuesta de acceso denegado en español y no se realiza ningún cambio.

---

### Historia 3 - Aislamiento por proyecto y principio de mínimo privilegio (Prioridad: P1)

El sistema garantiza que cada Administrador (gerente de proyecto) solo pueda consultar y gestionar los recursos de los proyectos que tiene asignados, nunca los de otros gerentes, mientras que el Superadmin puede consultar cualquier proyecto en modo lectura sin adquirir permisos de gestión sobre la operación del gerente.

**Por qué esta prioridad**: el aislamiento entre gerentes es un criterio de aceptación obligatorio del proyecto; una fuga de datos entre proyectos invalida el producto.

**Prueba independiente**: verificar mediante pruebas automatizadas de autorización que un gerente accede a un proyecto propio, recibe acceso denegado al intentar ver o modificar un proyecto asignado a otro gerente, y que el Superadmin puede consultar todos los proyectos en modo lectura.

**Escenarios de aceptación**:

1. **Dado** un Administrador asignado como gerente de un proyecto A, **cuando** solicita consultar o gestionar el proyecto A, **entonces** la autorización es concedida.
2. **Dado** un Administrador asignado solo al proyecto A, **cuando** intenta consultar o gestionar un proyecto B asignado a otro gerente, **entonces** recibe acceso denegado.
3. **Dado** un Superadmin activo, **cuando** solicita consultar cualquier proyecto del portafolio (A o B), **entonces** la autorización de lectura es concedida.
4. **Dado** un Superadmin activo, **cuando** intenta ejecutar una acción de gestión exclusiva del gerente sobre un proyecto, **entonces** la autorización de gestión operativa del proyecto es denegada respetando el modo lectura.
5. **Dado** un usuario inactivo (de cualquier rol), **cuando** se evalúa cualquier permiso sobre proyectos, usuarios o auditoría, **entonces** toda autorización es denegada.

---

### Historia 4 - Bitácora de auditoría inmutable y consultable por el Superadmin (Prioridad: P2)

Toda acción relevante del sistema (inicios de sesión exitosos y fallidos, cierres de sesión, solicitudes y restablecimientos de contraseña, altas, ediciones, cambios de rol, desactivaciones y reactivaciones de usuarios, así como los eventos que registren las futuras funcionalidades de proyectos) queda almacenada en una bitácora de solo anexado con quién realizó la acción, qué acción ocurrió, sobre qué entidad, cuándo sucedió y los valores anterior y nuevo. El Superadmin puede consultar y filtrar esta bitácora.

**Por qué esta prioridad**: la trazabilidad es exigida por la constitución y el marco de gobernanza PMBOK; además habilita el registro uniforme de eventos desde la spec 003 en adelante.

**Prueba independiente**: realizar altas, cambios de rol, desactivaciones e inicios de sesión, consultar la bitácora como Superadmin aplicando filtros por usuario, acción, tipo de entidad y rango de fechas, comprobar que un Administrador recibe acceso denegado y verificar que ningún rol puede editar ni borrar registros de auditoría.

**Escenarios de aceptación**:

1. **Dado** que ocurre una acción relevante (inicio de sesión, fallo de acceso, cierre de sesión, recuperación de contraseña o cambio sobre un usuario), **cuando** la operación concluye, **entonces** se crea una nueva entrada en la bitácora con actor, tipo de acción, entidad afectada, marca de tiempo, valor anterior y valor nuevo, omitiendo siempre contraseñas y tokens.
2. **Dado** un Superadmin autenticado, **cuando** abre la bitácora de auditoría, **entonces** ve las entradas ordenadas de la más reciente a la más antigua con paginación y puede inspeccionar los valores anteriores y nuevos de cada cambio.
3. **Dado** un Superadmin autenticado en la bitácora, **cuando** filtra por usuario actor, tipo de acción, tipo de entidad o rango de fechas, **entonces** el listado muestra únicamente los registros que cumplen todos los filtros activos.
4. **Dado** un Administrador autenticado, **cuando** intenta acceder a la bitácora de auditoría, **entonces** recibe acceso denegado.
5. **Dado** cualquier usuario (incluido el Superadmin), **cuando** intenta modificar o eliminar un registro existente de auditoría, **entonces** el sistema lo impide garantizando la inmutabilidad de la bitácora.

---

### Historia 5 - Datos iniciales de demostración y navegación común accesible (Prioridad: P2)

Al inicializar la aplicación en un entorno limpio, existen cuentas de demostración listas para usar (1 Superadmin y 3 Administradores activos) y un marco de navegación común en español con barra lateral, identificación del usuario y su rol, y pantalla de acceso denegado accesible.

**Por qué esta prioridad**: permite demostrar la especificación inmediatamente sin carga manual de datos y ofrece la estructura común de interfaz sobre la que se montarán las especificaciones 003 a 012.

**Prueba independiente**: ejecutar la carga de datos semilla en una base limpia, iniciar sesión con el Superadmin y con los gerentes de prueba, navegar con teclado por todas las pantallas de la spec 002 y verificar la respuesta visual ante acceso denegado.

**Escenarios de aceptación**:

1. **Dado** un entorno limpio, **cuando** se ejecuta el proceso de carga inicial de datos, **entonces** quedan creados 1 Superadmin y 3 Administradores activos sin duplicarse si el proceso se ejecuta nuevamente.
2. **Dado** un usuario autenticado en escritorio o tableta, **cuando** navega por la interfaz, **entonces** ve en la barra lateral su nombre, su rol y únicamente las opciones permitidas para su rol, con foco visible y navegación completa por teclado.
3. **Dado** un usuario autenticado que intenta acceder a una ruta no permitida, **cuando** el sistema rechaza la petición, **entonces** se muestra una pantalla de acceso denegado en español dentro del diseño de la aplicación con un enlace para volver a su pantalla inicial.

---

### Casos límite

- ¿Qué pasa si un usuario intenta iniciar sesión con el correo en mayúsculas o con espacios al inicio o al final? El correo se normaliza (sin espacios externos y en minúsculas) antes de validar y autenticar, evitando duplicados por diferencias de mayúsculas.
- ¿Qué pasa si se realizan múltiples intentos fallidos de inicio de sesión o de solicitud de recuperación desde la misma dirección o correo en poco tiempo? El sistema aplica limitación de intentos para frenar ataques de fuerza bruta y muestra un mensaje claro indicando cuándo reintentar.
- ¿Qué pasa si un enlace de recuperación de contraseña ya expiró, ya fue utilizado o pertenece a un usuario desactivado? El sistema rechaza el restablecimiento con un mensaje claro sin cambiar la contraseña.
- ¿Qué pasa si un Superadmin edita a un usuario sin modificar ningún campo? La operación responde correctamente sin corromper datos ni crear entradas inconsistentes.
- ¿Qué pasa si se aplican filtros en la bitácora de auditoría sin coincidencias o con una fecha inicial posterior a la fecha final? Si no hay resultados se muestra un estado vacío orientador con opción de limpiar filtros; si el rango de fechas es inválido se muestra un error de validación claro.
- ¿Qué pasa si en la gestión de usuarios se intenta eliminar físicamente a un usuario? No existe borrado destructivo de usuarios; solo se permite desactivar y reactivar para preservar la integridad referencial e histórica de auditoría y proyectos futuros.
- ¿Qué pasa si el único Superadmin activo intenta cambiar su propio rol a Administrador o desactivarse? El sistema impide ambas operaciones con un mensaje de error claro.

## Requisitos *(obligatorio)*

### Requisitos funcionales

- **FR-001**: El sistema DEBE soportar exactamente dos roles de usuario: **Superadmin** (líder de la PMO) y **Administrador** (gerente de proyecto). Cada cuenta tiene exactamente un rol.
- **FR-002**: El sistema DEBE permitir el inicio de sesión mediante correo electrónico y contraseña para usuarios activos, normalizando el correo a minúsculas sin espacios externos.
- **FR-003**: El sistema DEBE impedir el inicio de sesión a usuarios desactivados y cerrar de inmediato cualquier sesión activa perteneciente a un usuario que haya sido desactivado en su siguiente petición protegida.
- **FR-004**: El sistema DEBE permitir cerrar la sesión activa invalidando el estado de sesión y protegiendo la acción contra falsificación de peticiones.
- **FR-005**: El sistema DEBE ofrecer un flujo completo de recuperación de contraseña: solicitud por correo con respuesta neutra (sin revelar existencia de cuentas), generación de enlace temporal de un solo uso con caducidad de 60 minutos y definición de nueva contraseña válida para usuarios activos.
- **FR-006**: El sistema DEBE aplicar limitación de intentos en el inicio de sesión y en la solicitud de recuperación de contraseña para mitigar abusos de fuerza bruta.
- **FR-007**: El sistema NO DEBE ofrecer autorregistro público; únicamente un Superadmin autenticado y activo puede crear, editar, cambiar de rol, desactivar y reactivar cuentas de usuario.
- **FR-008**: La gestión de usuarios DEBE permitir al Superadmin listar usuarios con paginación y filtrar por búsqueda (nombre o correo), rol y estado (activo o inactivo).
- **FR-009**: Al crear o editar usuarios, el sistema DEBE validar obligatoriedad de nombre y correo, formato de correo válido, unicidad de correo sin distinguir mayúsculas, pertenencia del rol al conjunto permitido y fortaleza mínima de contraseña (al menos 8 caracteres al crear o restablecer).
- **FR-010**: El sistema DEBE impedir que un Superadmin se desactive a sí mismo o que cualquier modificación deje al sistema sin al menos un Superadmin activo.
- **FR-011**: El sistema DEBE restringir todas las acciones de gestión de usuarios exclusivamente al rol Superadmin, devolviendo acceso denegado a cualquier Administrador.
- **FR-012**: El sistema DEBE definir y hacer cumplir una autorización reutilizable por proyecto: un Administrador solo puede ver y gestionar proyectos que tiene asignados y recibe acceso denegado sobre proyectos ajenos; un Superadmin puede consultar todos los proyectos en modo lectura y no adquiere permisos globales de escritura sobre la operación del gerente.
- **FR-013**: El sistema DEBE registrar automáticamente en una bitácora de auditoría toda acción relevante: inicios de sesión exitosos y fallidos, cierres de sesión, solicitudes y restablecimientos de contraseña, altas de usuarios, ediciones, cambios de rol, desactivaciones y reactivaciones.
- **FR-014**: Cada entrada de la bitácora de auditoría DEBE almacenar: actor (identificador y nombre/correo cuando exista), acción normalizada, tipo e identificador de la entidad afectada, fecha y hora exacta, valores anteriores (`before`) y valores nuevos (`after`). Nunca DEBE almacenar contraseñas, hashes ni tokens secretos.
- **FR-015**: La bitácora de auditoría DEBE ser de solo anexado: ningún rol ni pantalla puede editar ni eliminar registros existentes, y el mecanismo de escritura DEBE ser reutilizable por futuras especificaciones (como proyectos, fases y líneas base).
- **FR-016**: El Superadmin DEBE poder consultar la bitácora de auditoría ordenada cronológicamente (más reciente primero) con paginación, detalle de cambios y filtros por actor, acción, tipo de entidad y rango de fechas. El Administrador DEBE recibir acceso denegado al intentar consultarla.
- **FR-017**: Todas las vistas de esta especificación DEBEN estar completamente en español, seguir la guía de diseño del proyecto (paleta con acento morado y tokens con contraste AA), ser responsivas para escritorio y tableta, soportar navegación completa por teclado con foco visible y no comunicar ningún estado solo con color.
- **FR-018**: El sistema DEBE mostrar una pantalla dedicada de acceso denegado en español cuando un usuario autenticado intenta acceder a un recurso no autorizado, y redirigir al inicio de sesión cuando el visitante no está autenticado.
- **FR-019**: El sistema DEBE proveer una carga inicial idempotente de datos semilla con 1 Superadmin y 3 Administradores activos para demostración inmediata.
- **FR-020**: La página pública de estado existente (`/estado`) DEBE seguir siendo accesible sin iniciar sesión y sin regresiones.

### Entidades clave

- **Usuario**: persona autorizada para ingresar al sistema. Incluye identificador único, nombre completo, correo electrónico único normalizado, contraseña protegida, rol (`superadmin` o `manager`, mostrados en interfaz como "Superadmin" y "Administrador"), estado activo/inactivo y marcas de tiempo de creación y actualización.
- **Token de recuperación de contraseña**: credencial temporal de un solo uso asociada a un correo electrónico para restablecer contraseña con fecha de expiración.
- **Registro de auditoría**: asiento inmutable de solo anexado que documenta un evento del sistema con identificador, acción, tipo de entidad afectada, identificador de entidad afectada, datos del actor, estado anterior (`before`), estado nuevo (`after`) y fecha/hora de registro.
- **Recurso con alcance de proyecto (contrato de aislamiento)**: abstracción de cualquier recurso perteneciente a un proyecto (con referencia al gerente asignado) que permite aplicar de forma uniforme las reglas de aislamiento y mínimo privilegio entre gerentes y PMO.

## Criterios de éxito *(obligatorio)*

### Resultados medibles

- **SC-001**: El 100 % de las pruebas de autorización y aislamiento confirman que un Administrador accede únicamente a sus proyectos asignados y recibe acceso denegado en el 100 % de los intentos sobre proyectos ajenos, gestión de usuarios y bitácora de auditoría.
- **SC-002**: El 100 % de las acciones de seguridad y administración de usuarios (inicios de sesión, fallos de acceso, cierres de sesión, recuperación de contraseña, altas, ediciones, cambios de rol, desactivaciones y reactivaciones) generan su registro correspondiente en la bitácora sin exponer contraseñas ni tokens.
- **SC-003**: Ninguna acción del sistema permite modificar o eliminar una entrada existente de la bitácora de auditoría (100 % de intentos rechazados).
- **SC-004**: Un Superadmin puede crear un usuario, cambiar su rol, desactivarlo y localizar el registro correspondiente en la bitácora filtrada en menos de 2 minutos desde la interfaz web.
- **SC-005**: Un usuario activo puede iniciar sesión y completar una solicitud de recuperación de contraseña con mensajes claros en español y validaciones en línea, sin revelar existencia de correos en la recuperación.
- **SC-006**: Al ejecutar la carga de datos semilla en un entorno limpio, los 4 usuarios de demostración (1 Superadmin y 3 Administradores) quedan listos para iniciar sesión en un solo comando y sin duplicados al repetirse.
- **SC-007**: Todas las pantallas nuevas cumplen WCAG 2.2 nivel AA en contraste, etiquetas de formulario, navegación por teclado, foco visible y comunicación de estados mediante texto e icono además de color, manteniendo operativa la página `/estado` sin regresiones.

## Supuestos y alcance

### Supuestos

- El envío real de correo SMTP externo queda fuera del alcance de desarrollo local; en entorno local el sistema registra el enlace de recuperación en el canal de correo configurado para desarrollo y en pruebas automatizadas se verifica mediante el envío simulado de notificaciones.
- No se elimina físicamente ningún usuario para preservar la trazabilidad histórica de la bitácora y las asignaciones de proyectos futuras; el ciclo de vida de una cuenta es activo / inactivo.
- La asignación concreta de proyectos reales a gerentes y la pantalla de portafolio pertenecen a la spec 003 (`003-portafolio-fases`); la spec 002 deja listo el contrato de autorización por proyecto, el servicio de auditoría, los usuarios semilla y la navegación base común.

### Fuera de alcance

- Creación, edición o listado de proyectos del portafolio y motor de fases (spec 003).
- Roles adicionales como sponsor, cliente o miembros del equipo de desarrollo (excluidos por constitución y ADR-002).
- Autorregistro público de usuarios, inicio de sesión social (OAuth) o autenticación multifactor (MFA).
- Exportación de la bitácora de auditoría a PDF o Excel.
