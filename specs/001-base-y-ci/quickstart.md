# Guía rápida de validación: spec 001

## Requisitos previos

- Docker Desktop (o Docker Engine con Compose v2) y Git. No se necesita PHP, Composer ni MongoDB.
- Una vez por repositorio: proyecto creado en SonarQube Cloud, secreto `SONAR_TOKEN` en GitHub (Settings > Secrets and variables > Actions) y Quality Gate con cobertura de código nuevo ≥ 80 % y duplicación < 3 % asignado al proyecto.

## 1. Levantar el sistema (historia 3)

```bash
cd src   # el código de la aplicación vive en src/ (ADR-003); todos los comandos se ejecutan desde aquí
cp .env.example .env
docker compose up -d
docker compose logs -f app   # la primera vez instala dependencias y compila activos (unos minutos)
```

Abrir http://localhost:8000/estado. **Esperado:** "Operativo", "Aplicación: Responde", "Base de datos: Responde" y la versión.

Validar la falla: `docker compose stop mongodb` y recargar. **Esperado:** código 503, "Con fallas" y "Base de datos: No responde", sin mensajes técnicos. Restaurar con `docker compose start mongodb`.

## 2. Verificaciones locales (historia 4)

```bash
docker compose exec app composer lint          # Pint --test
docker compose exec app composer analyse       # Larastan
docker compose exec app composer test          # Pest
docker compose exec app composer test:coverage # Pest con cobertura
```

Opcional: `docker compose --profile calidad up -d sonarqube` y abrir http://localhost:9000.

**Esperado:** mismos resultados que el pipeline del PR.

## 3. Pipeline del PR (historias 1 y 2)

1. Abrir un PR de prueba con un cambio mínimo y cubierto por tests. **Esperado:** en 10 minutos o menos aparece el comentario de [contracts/comentario-pr.md](contracts/comentario-pr.md) en ✅ y el PR es integrable con una aprobación.
2. Subir un commit con código sin tests. **Esperado:** el mismo comentario se actualiza, el Quality Gate aparece ❌ y el PR queda bloqueado.
3. Subir un commit con un test que falla. **Esperado:** el comentario lista el nombre del test fallido y el PR queda bloqueado.

Cerrar el PR de prueba sin fusionarlo y guardar las capturas como evidencia.
