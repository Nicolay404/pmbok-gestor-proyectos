# Demostración pública en Render con MongoDB Atlas

Guía para publicar la app en una URL pública gratuita ([ADR-009](decisions/ADR-009-demo-publica-render-atlas.md)). El monitoreo con Prometheus y Grafana sigue en `compose.prod.yaml` (ver README, "Producción").

## 1. Base de datos en MongoDB Atlas

1. Crear una cuenta en Atlas y un clúster **M0 (Free)** en AWS, región Oregon (`us-west-2`), la misma que el servicio de Render, para reducir la latencia.
2. **Database Access:** crear un usuario con contraseña larga y el rol `readWrite` sobre la base `pmbok`.
3. **Network Access:** añadir `0.0.0.0/0` (Render no tiene IP de salida fija en el plan gratis).
4. **Connect > Drivers:** copiar la cadena `mongodb+srv://usuario:contraseña@.../?retryWrites=true&w=majority`. Es el valor de `DB_URI`.

## 2. Servicio en Render

1. En Render: **New > Blueprint**, elegir este repositorio y poner **Blueprint Path** = `src/render.yaml`.
2. Completar las variables que pide:
   - `APP_KEY`: `base64:` seguido de la salida de `openssl rand -base64 32`.
   - `APP_URL`: la URL que asigna Render (`https://<nombre>.onrender.com`). Si aún no se conoce, poner un valor provisional y corregirlo tras el primer despliegue.
   - `DB_URI`: la cadena de Atlas.
3. Añadir `TRUSTED_PROXIES=*` (ya viene en el Blueprint): sin ella Laravel genera los enlaces de CSS y JS con `http://` y el navegador los bloquea.
4. Al arrancar, la imagen ejecuta `php artisan migrate --force`, que crea las colecciones y los índices en Atlas.

## 3. Datos de demostración (una vez)

El plan gratis no tiene consola, así que los datos se cargan desde un equipo del equipo con el entorno de desarrollo levantado:

```bash
cd src
docker compose exec -e DB_URI="mongodb+srv://..." app php artisan db:seed --force
```

El seeder es idempotente: repetirlo no duplica datos. Los usuarios de demostración están en `specs/002-usuarios-roles/quickstart.md`.

## 4. Despliegue automático en cada fusión a `main`

1. En Render: **Settings > Deploy Hook**, copiar la URL.
2. En GitHub: **Settings > Secrets and variables > Actions**, crear el secreto `RENDER_DEPLOY_HOOK` con esa URL.
3. Desde entonces, `publicar.yml` llama al hook después de publicar la imagen en GHCR, y Render descarga la nueva `latest`. Sin el secreto el paso se omite.

## Límites del plan gratis

- El servicio se duerme tras 15 minutos sin visitas; la siguiente tarda alrededor de un minuto. Antes de una demo, abrir la URL un par de minutos antes.
- Un reinicio cierra las sesiones abiertas (disco efímero). Los datos están en Atlas y se conservan.
