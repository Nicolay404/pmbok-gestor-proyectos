# Guía de validación rápida: CMI completo (Spec 010)

Esta guía define los escenarios de verificación manual y automatizada a ejecutar durante la Fase 2 (implementación) sobre el entorno Docker (`cd src`).

## 1. Preparación de entorno (Fase 2)

```bash
cd src
docker compose up -d
docker compose exec app composer install
docker compose exec app npm run build
docker compose exec app php artisan migrate --seed
```

Usuarios de demostración vigentes (de `specs/002-usuarios-roles/quickstart.md`):
- Superadmin (PMO): `pmo@gestor.local`
- Gerente 1: `gerente1@gestor.local`
- Gerente 2: `gerente2@gestor.local`

## 2. Escenarios de validación por historia de usuario

### Escenario 1: Cuatro perspectivas y 13 KPIs del proyecto (US1)
1. Iniciar sesión como gerente asignado a un proyecto en fase de Seguimiento y control (con líneas base congeladas, tareas, registros de trabajo, entregas, cambios, riesgos y lecciones).
2. Abrir `/proyectos/{project}/cmi`.
3. Verificar que se muestran las 4 perspectivas del Balanced Scorecard con los 13 indicadores, sus fórmulas, metas, umbrales y semáforos con texto e icono.
4. Contrastar CPI, SPI, CV, EAC y BAC con `/proyectos/{project}/seguimiento/valor-ganado` (Spec 008): deben coincidir exactamente.
5. Registrar una evaluación de satisfacción del sponsor (puntuación 4) y una sesión de capacitación (8 horas) y comprobar el recálculo inmediato y el registro en `/auditoria`.
6. Abrir el CMI de un proyecto en fase de Inicio (sin líneas base) y verificar que los KPIs EVM muestran "Sin datos" sin errores.

### Escenario 2: Configuración de metas y umbrales por Superadmin (US2)
1. Iniciar sesión como Superadmin y abrir `/configuracion/cmi/indicadores`.
2. Intentar guardar un umbral incoherente (por ejemplo `CPI verde = 0.80`, `ámbar = 0.90`) y comprobar el rechazo con mensaje en español.
3. Guardar `CPI verde = 0.98`, `ámbar = 0.90`, abrir un proyecto con `CPI = 0.96` y comprobar que su semáforo cambió a "En riesgo" (ámbar) tanto en proyecto como en portafolio.
4. Ejecutar "Restablecer valores predeterminados" y comprobar que el semáforo vuelve a "En curso" (verde) y que ambos eventos aparecen en `/auditoria`.

### Escenario 3: Ranking de salud y presupuesto del portafolio (US3)
1. Abrir `/cmi/portafolio` como Superadmin.
2. Comprobar que el ranking de salud ordena los proyectos por puntaje compuesto (0 a 100), permite alternar entre "Mejor salud primero" y "Más críticos primero" y enlaza al CMI de cada proyecto.
3. Verificar que el presupuesto total planificado y el ejecutado coinciden con la suma de las filas por proyecto y muestran el origen presupuestario (línea base congelada frente a plan/acta).
4. Aplicar filtros (`fase`, `salud`, `gerente`) y comprobar actualización consistente en ranking, presupuesto y tabla.

### Escenario 4: Exportación PDF y Excel fiel a la pantalla (US4)
1. En `/proyectos/{project}/cmi` con una fecha de corte o filtro de perspectiva activo, descargar PDF y Excel (`.xlsx`).
2. Abrir ambos archivos y comprobar que contienen exactamente las mismas cifras, metas, semáforos, bloques visibles y filtros de pantalla.
3. Repetir desde `/cmi/portafolio` con `fase=monitoring_control` y verificar que solo incluye proyectos de esa fase y sus totales coherentes.
4. Confirmar entradas `scorecard.exported` en `/auditoria`.

### Escenario 5: Personalización por usuario, teclado y diseños por rol (US5)
1. Como Superadmin, ir a `/configuracion/cmi/disenos`, editar el diseño del rol `Administrador` y marcar `bsc_financial` como obligatorio.
2. Iniciar sesión como Administrador, abrir el CMI de un proyecto propio y abrir el panel "Personalizar tablero".
3. Comprobar que `bsc_financial` figura como "(Obligatorio)" y no puede ocultarse.
4. Usando únicamente teclado (`Tab`, `Enter`, `Space`), ocultar un bloque opcional, mover un bloque con "Mover antes" / "Mover después" y cambiar un bloque de tamaño 2 a 4 columnas.
5. Guardar una vista con nombre ("Revisión ejecutiva") y filtros activos, recargar la página y comprobar que persiste; cargar la vista guardada y luego pulsar "Restablecer diseño" para confirmar retorno al diseño por defecto del rol.

### Escenario 6: Aislamiento, solo lectura y calidad (US6)
1. Como Administrador, intentar visitar `/cmi/portafolio`, `/cmi/portafolio/exportar/pdf`, `/configuracion/cmi/indicadores`, `/configuracion/cmi/disenos` y el CMI o exportaciones de un proyecto de otro gerente: todas deben devolver **403**.
2. Abrir el CMI de un proyecto en estado `Cerrado`: se visualiza y exporta normalmente, pero no permite crear/eliminar satisfacción, capacitación ni cortes manuales.
3. Ejecutar verificaciones automáticas (Fase 2):
```bash
docker compose exec app composer lint
docker compose exec app composer analyse
docker compose exec app composer test:coverage
```
