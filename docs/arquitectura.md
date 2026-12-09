# Arquitectura

Visión de conjunto del Gestor de proyectos PMBOK: cómo se organiza el código, cómo se ejecuta con Docker, cómo se verifica cada cambio en CI y cómo se observa en producción. Las decisiones que lo justifican están en [`docs/decisions/`](decisions/) y el modelo de datos en [`modelo-de-datos.md`](modelo-de-datos.md).

## 1. Capas de la aplicación (Laravel MVC)

El código vive en `src/`. Cada petición recorre las mismas capas y cada capa tiene una sola responsabilidad (constitución, principio VII).

```mermaid
flowchart LR
    U[Navegador<br/>Blade + Tailwind + JS] --> R[Rutas<br/>routes/web.php]
    R --> M[Middleware<br/>sesión, usuario activo,<br/>métricas]
    M --> C[Controllers<br/>delgados]
    C --> FR[Form Requests<br/>validación]
    C --> P[Policies<br/>autorización por proyecto]
    C --> S[Services<br/>lógica de negocio]
    S --> MO[Modelos<br/>mongodb/laravel-mongodb]
    MO --> DB[(MongoDB 8.0)]
    S --> A[AuditLogger<br/>bitácora]
    A --> DB
    C --> V[Vistas Blade<br/>componentes]
    V --> U
```

| Capa | Dónde | Responsabilidad |
|---|---|---|
| Rutas y middleware | `routes/`, `app/Http/Middleware/` | Autenticación, usuario activo y registro de métricas por petición. |
| Controllers | `app/Http/Controllers/` | Reciben la petición, delegan y devuelven la vista. No contienen reglas de negocio. |
| Form Requests | `app/Http/Requests/` | Validan la entrada y definen los mensajes en español. |
| Policies | `app/Policies/` | Autorización: el Superadmin ve todo y cada Administrador solo sus proyectos (`ProjectScopePolicy`). |
| Services | `app/Services/` | Reglas de negocio: motor de fases (`PhaseEngine`), entregables, líneas base, valor ganado (EVM), KPIs y CMI. Aquí se exige la cobertura de al menos 80 %. |
| Modelos | `app/Models/` | Colecciones de MongoDB. Los hijos de un proyecto usan el trait `ProjectScoped` para aislar los datos por proyecto. |
| Vistas | `resources/views/` | Blade con componentes reutilizables y Tailwind con los tokens de [`context/design/design-guidelines.md`](../context/design/design-guidelines.md). |

### Módulos por fase PMBOK

El motor de fases es el núcleo: ordena las cinco fases, exige los entregables de cada una y bloquea el avance hasta cumplirlos. Cada fase completa sus entregables solo a través del contrato del motor ([`motor-fases.md`](../specs/003-portafolio-fases/contracts/motor-fases.md)).

```mermaid
flowchart LR
    I[Inicio<br/>interesados, acta] --> PL[Planificación<br/>plan, líneas base, RACI,<br/>riesgos]
    PL --> E[Ejecución<br/>tareas, horas,<br/>incidentes, entregas]
    E --> SC[Seguimiento y control<br/>EVM, cambios, versiones]
    SC --> CI[Cierre<br/>informe, lecciones,<br/>archivo]
    MF{{PhaseEngine<br/>DeliverableService}} -.rige.-> I
    MF -.rige.-> PL
    MF -.rige.-> E
    MF -.rige.-> SC
    MF -.rige.-> CI
    CMI[CMI / Balanced Scorecard<br/>13 KPIs, portafolio] -.lee.-> E
    CMI -.lee.-> SC
```

## 2. Entorno Docker

Nadie necesita PHP, Composer ni MongoDB instalados: todo corre con Docker Compose (constitución, principio XIII). Hay dos modos.

```mermaid
flowchart TB
    subgraph DEV[Desarrollo: src/compose.yaml]
        APP[app<br/>artisan serve :8000]
        MDB[(mongodb)]
        APP --> MDB
        subgraph PERF[Perfiles opcionales]
            SQ[sonarqube<br/>calidad]
            PR[prometheus]
            GR[grafana]
            CA[cadvisor]
            K6[k6]
        end
    end
    subgraph PROD[Producción: src/compose.prod.yaml]
        APPP[app<br/>FrankenPHP<br/>:8080 público / :9180 interno]
        MDBP[(mongodb)]
        PRP[prometheus<br/>solo 127.0.0.1]
        GRP[grafana<br/>alertas]
        CAP[cadvisor]
        INIT[grafana-init<br/>usuario de solo lectura]
        APPP --> MDBP
        PRP -- "lee /metrics<br/>con token" --> APPP
        PRP --> CAP
        GRP --> PRP
        INIT --> GRP
    end
```

| Modo | Archivo | Servidor | Notas |
|---|---|---|---|
| Desarrollo | `src/compose.yaml` | `php artisan serve` (imagen `dev`) | Monta el código; `docker compose up -d` y listo. Los perfiles `calidad`, `monitoreo` y `carga` son opcionales. |
| Producción y PR | `src/compose.prod.yaml` | FrankenPHP en modo clásico (imagen `prod`, [ADR-008](decisions/ADR-008-observabilidad-y-servidor-de-produccion.md)) | Imagen publicada en GHCR. Variables obligatorias con `${VAR:?}`. `/metrics` no se sirve en el puerto público. |

## 3. CI/CD (GitHub Actions)

Cada Pull Request a `main` ejecuta el workflow **Calidad** y el workflow **Flujo de equipo**. Al fusionar, **Publicar imagen** sube la versión.

```mermaid
flowchart LR
    PRQ[Pull Request] --> FL[Flujo de equipo<br/>rama al día,<br/>artefactos de la spec]
    PRQ --> V[verificaciones<br/>Pint, Larastan,<br/>tests + cobertura,<br/>SonarQube Quality Gate]
    PRQ --> MON[monitoreo<br/>imagen prod + k6 60 s<br/>métricas + captura]
    V --> INF[informe<br/>un solo comentario en el PR]
    MON --> INF
    INF --> OK{¿Aprobado y<br/>1 revisión?}
    FL --> OK
    OK -- sí --> MERGE[Merge a main]
    MERGE --> PUB[Publicar imagen<br/>prueba de humo<br/>push a GHCR]
```

| Workflow | Cuándo | Qué comprueba |
|---|---|---|
| Calidad / `verificaciones` | PR a `main` | Formato (Pint), análisis estático (Larastan), tests con cobertura, tests de los scripts de CI y SonarQube Cloud con Quality Gate bloqueante. |
| Calidad / `monitoreo` | PR a `main` | Construye la imagen de producción, la levanta con un entorno efímero, ejecuta una prueba de carga de 60 s y mide latencia p95, errores, peticiones por segundo y memoria. Las métricas son informativas; falla solo si el monitoreo no se ejecuta. |
| Calidad / `informe` | Siempre | Publica y actualiza un único comentario con el resumen. |
| Flujo de equipo | PR a `main` | La rama incluye lo último de `main` y la spec tiene sus artefactos. |
| Publicar imagen | Push a `main` | Construye, prueba el arranque y publica `sha-<commit>` y `latest` en GHCR. |

`main` está protegida: exige una aprobación y los checks `verificaciones`, `monitoreo`, `La rama incluye lo último de main` y `Artefactos de la spec y AGENTS.md`.

## 4. Observabilidad

```mermaid
flowchart LR
    REQ[Petición HTTP] --> MW[RecordRequestMetrics]
    MW --> REG[MetricsRegistry<br/>histograma en APCu]
    REG --> EP["/metrics<br/>token Bearer, :9180"]
    PROM[Prometheus<br/>raspa cada 5 s] --> EP
    CAD[cAdvisor<br/>memoria del contenedor] --> PROM
    PROM --> GRAF[Grafana<br/>panel PMBOK · Aplicación]
    GRAF --> ALR[Alertas<br/>errores 5xx mayor al 5 %<br/>p95 mayor a 1 s, 5 min]
    ALR --> DIS[Discord<br/>opcional]
```

- **Una sola métrica propia:** `pmbok_http_request_duration_seconds{route,method,status}`, con la ruta como plantilla (`proyectos/{project}`) para que la cardinalidad no crezca.
- **`/metrics` nunca es público:** el sitio `:8080` responde 404 y el endpoint vive en el puerto interno `:9180`, con token.
- **El mismo panel** se carga en desarrollo, en el PR y en producción desde `src/monitoring/grafana/`.
- **En el PR** el job `monitoreo` captura el panel con el renderizador de Grafana y lo sube como artefacto.

## 5. Decisiones relacionadas

| ADR | Tema |
|---|---|
| [ADR-002](decisions/ADR-002-decisiones-iniciales.md) | Aprobaciones, KPIs, despliegue, SonarCloud, versiones y reparto. |
| [ADR-003](decisions/ADR-003-codigo-en-src.md) | El código de la aplicación vive en `src/`. |
| [ADR-004](decisions/ADR-004-proyecto-documento-agregado.md) | El proyecto es un documento agregado en MongoDB. |
| [ADR-005](decisions/ADR-005-libreria-graficos-y-salud-cmi.md) | Librería de gráficos y cálculo de la salud del CMI. |
| [ADR-006](decisions/ADR-006-congelacion-de-lineas-base.md) | Congelación de líneas base en tres pasos. |
| [ADR-007](decisions/ADR-007-exportacion-y-personalizacion-cmi.md) | Exportación y personalización del CMI. |
| [ADR-008](decisions/ADR-008-observabilidad-y-servidor-de-produccion.md) | Observabilidad con APCu y servidor de producción con FrankenPHP. |
