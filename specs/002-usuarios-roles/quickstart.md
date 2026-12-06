# Guía rápida de validación: Spec 002 (Usuarios, roles, aislamiento y auditoría)

## Prerrequisitos

- Docker Desktop en ejecución.
- Estar en la carpeta `src/` (`cd src`).
- Archivo `src/.env` copiado desde `src/.env.example`.

## 1. Levantar entorno y cargar datos semilla

```bash
cd src
cp -n .env.example .env
docker compose up -d
docker compose exec app php artisan migrate --force
docker compose exec app php artisan db:seed
```

### Usuarios de demostración creados por `UserSeeder`

| Rol | Nombre | Correo | Contraseña inicial |
|---|---|---|---|
| Superadmin (PMO) | Ana Morales (PMO) | `pmo@pmbok.local` | `Pmbok2026!` |
| Administrador (Gerente) | Carlos Mendoza | `gerente1@pmbok.local` | `Pmbok2026!` |
| Administrador (Gerente) | Lucía Herrera | `gerente2@pmbok.local` | `Pmbok2026!` |
| Administrador (Gerente) | Diego Paredes | `gerente3@pmbok.local` | `Pmbok2026!` |

> Nota: Son credenciales únicamente de demostración local, no de producción.

## 2. Validación manual de flujos

1. **Inicio de sesión y recuperación**:
   - Abrir `http://localhost:8000/iniciar-sesion`.
   - Iniciar sesión con `pmo@pmbok.local` / `Pmbok2026!`. Verificar barra lateral con nombre, rol "Superadmin" y enlaces Inicio, Usuarios y Auditoría.
   - Cerrar sesión y probar `http://localhost:8000/recuperar-contrasena` con `gerente1@pmbok.local`. Verificar mensaje neutro y consultar el enlace generado en `src/storage/logs/laravel.log`.
2. **Gestión de usuarios (Superadmin)**:
   - Ir a `/usuarios`, crear un nuevo Administrador, editar su nombre/rol, desactivarlo (confirmando en el diálogo) y comprobar que no puede iniciar sesión.
3. **Aislamiento de roles**:
   - Iniciar sesión con `gerente1@pmbok.local`. Verificar que el menú solo muestra Inicio y Estado del sistema.
   - Navegar directamente a `/usuarios` y `/auditoria`: ambos deben responder HTTP 403 con la pantalla de acceso denegado en español.
4. **Bitácora de auditoría**:
   - Volver como Superadmin a `/auditoria`. Filtrar por actor, acción, tipo de entidad y fechas; abrir el detalle de un registro para inspeccionar `before` y `after` y confirmar que no aparecen contraseñas.
5. **No regresión de Spec 001**:
   - Cerrar sesión y abrir `http://localhost:8000/estado`: sigue respondiendo 200 con estado operativo.

## 3. Verificaciones automatizadas

```bash
cd src
docker compose exec app composer lint
docker compose exec app composer analyse
docker compose exec app composer test
docker compose exec app composer test:coverage
```

Resultados esperados: Pint sin errores, Larastan nivel 6 sin errores, 100 % de tests en verde y cobertura ≥ 80 % en lógica nueva (Services y Policies).
