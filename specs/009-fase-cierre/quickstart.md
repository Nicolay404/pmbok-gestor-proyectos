# Quickstart: Fase de Cierre

Desde `src/`, con `docker compose up -d app mongodb` y `docker compose exec app php artisan migrate --seed`.

1. **Condiciones**: abrir `/proyectos/{id}/cierre` de un proyecto en Cierre con una entrega sin aceptar: la condición aparece incumplida con su enlace y no se puede aprobar.
2. **Cambios pendientes**: registrar una solicitud de cambio pendiente y volver: la condición de cambios incumplida; decidirla y volver: cumplida.
3. **Informe final**: en `/cierre/informe` revisar las cuatro comparaciones, escribir la conclusión y guardar: aparece la versión 1. Guardar de nuevo: versión 2, la 1 se conserva.
4. **Lecciones**: en `/cierre/lecciones` ver las lecciones agrupadas, añadir una y confirmar la consolidación.
5. **Aprobación**: con las tres condiciones cumplidas, registrar la aprobación de Cierre con un interesado activo: el proyecto pasa a Cerrado.
6. **Solo lectura**: abrir el proyecto Cerrado, ver el aviso de archivo y comprobar que no hay acciones de escritura; las rutas de escritura responden 403.
7. **Biblioteca**: abrir `/lecciones`, filtrar por dominio y texto y ver las lecciones del proyecto cerrado, no las de proyectos Activos.

Pruebas: `docker compose exec -T app php artisan test --compact tests/Feature/Closing tests/Unit/Closing`.
