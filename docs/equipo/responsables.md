# Responsables y estado de las specs

Reparto propuesto en [ADR-002 D7](../decisions/ADR-002-decisiones-iniciales.md) para el equipo de 3 (Nicolay, rafapalacios5 y mpguallo); si cambian el reparto, actualicen esta tabla y el ADR. Cada spec tiene **un responsable** que la lleva de `specify` al merge. Puede pedir ayuda, pero es quien decide en su spec y quien abre sus PR. Actualiza tu fila cuando cambie el estado.

**Estados:** Pendiente · Especificando · Planificada · En implementación · En revisión · Integrada

| Spec | Rama | Iteración | Depende de | Responsable | Revisor/a | Estado | PR |
|---|---|---|---|---|---|---|---|
| 000 | `000-constitucion` | 0 | - | Nicolay | rafapalacios5 | Integrada | #2, #4 |
| 001 | `001-base-y-ci` | 1 | 000 | Nicolay | rafapalacios5 | Integrada | #6 |
| 002 | `002-usuarios-roles` | 1 | 001 | rafapalacios5 | mpguallo | Integrada | #10 |
| 003 | `003-portafolio-fases` | 1 | 002 | Nicolay | rafapalacios5 | Integrada | #13 |
| 004 | `004-fase-inicio` | 1 | 003 | mpguallo | Nicolay | Integrada | #15, #16 |
| 005 | `005-cmi-basico` | 1 | 004 | rafapalacios5 | mpguallo | Integrada | #18 |
| 006 | `006-fase-planificacion` | 2 | 004 | mpguallo | Nicolay | Integrada | #19, #21, #22 |
| 007 | `007-fase-ejecucion` | 2 | 006 | mpguallo | Nicolay | Integrada | #24, #25, #26 |
| 008 | `008-seguimiento-control` | 3 | 007 | rafapalacios5 | mpguallo | Integrada | #28 |
| 009 | `009-fase-cierre` | 3 | 008 | mpguallo | Nicolay | Integrada | #30, #31 |
| 010 | `010-cmi-completo` | 4 | 005, 008 | rafapalacios5 | mpguallo | Integrada | #32, #33 |
| 011 | `011-observabilidad` | 4 | 001, 003 | Nicolay | rafapalacios5 | Integrada | #35 |
| 012 | `012-ux-accesibilidad-entrega` | 4 | 009, 010, 011 | Todo el equipo (coordina rafapalacios5) | Revisión cruzada | En revisión | #36, #39, #40 |

## Equipo

| Persona | Usuario de GitHub | Agente principal | Specs |
|---|---|---|---|
| Nicolay | @Nicolay404 | Claude Code | 000, 001, 003, 011 |
| rafapalacios5 | rafapalacios5 | Por confirmar | 002, 005, 008, 010 |
| mpguallo | mpguallo | Por confirmar | 004, 006, 007, 009 |

**Revisión cruzada:** los PR de Nicolay los revisa rafapalacios5, los de rafapalacios5 los revisa mpguallo y los de mpguallo los revisa Nicolay.

**Consejo de reparto:** que cada persona tenga specs de iteraciones distintas, para que nadie quede bloqueada esperando una dependencia. Que quien lleve 001 también lleve 011 (ambas son de CI y pipeline), y que 012 la cierre quien más conozca la interfaz.
