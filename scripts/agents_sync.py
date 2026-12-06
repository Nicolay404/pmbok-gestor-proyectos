#!/usr/bin/env python3
"""Mantiene AGENTS.md como fuente única de instrucciones para todos los agentes.

Codex CLI y Antigravity CLI leen AGENTS.md de forma nativa. CLAUDE.md es un
envoltorio fijo que solo importa AGENTS.md. Si un agente (por ejemplo Claude Code
con /init o con la memoria "#") escribe reglas en CLAUDE.md, este script las mueve
a la sección "Pendiente de revisar" de AGENTS.md y restaura el envoltorio.

GEMINI.md es heredado de Gemini CLI: Antigravity lo sigue leyendo además de
AGENTS.md, lo que duplicaría las reglas. Si aparece (por ejemplo tras migrar
desde Gemini CLI), su contenido se mueve a AGENTS.md y el archivo se elimina.

Uso:
    python scripts/agents_sync.py --check   # falla si algo no está sincronizado (CI y pre-commit)
    python scripts/agents_sync.py --fix     # mueve el contenido extra y restaura los envoltorios
    python scripts/agents_sync.py --fix --quiet

Solo usa la biblioteca estándar de Python (3.8+). Funciona en Windows, macOS y Linux.
"""
from __future__ import annotations

import argparse
import datetime as _dt
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
AGENTS = ROOT / "AGENTS.md"
MARCADOR_PENDIENTE = "<!-- agents-sync:pendiente -->"

AVISO = (
    "<!-- Archivo gestionado por scripts/agents_sync.py. No escribas reglas aquí: "
    "edita AGENTS.md, que es la fuente única para todos los agentes. "
    "Cualquier texto añadido se moverá a AGENTS.md. -->"
)

# Envoltorio de cada agente: nombre de archivo -> contenido canónico
ENVOLTORIOS: dict[str, str] = {
    "CLAUDE.md": f"{AVISO}\n\n@AGENTS.md\n",
}

# Archivos de instrucciones heredados que no deben existir: su contenido se mueve a AGENTS.md
HEREDADOS = ("GEMINI.md",)


def _normalizar(texto: str) -> str:
    return "\n".join(linea.rstrip() for linea in texto.replace("\r\n", "\n").strip().splitlines())


def _contenido_extra(texto: str, canonico: str) -> str:
    """Devuelve lo que sobra en un envoltorio respecto a su versión canónica."""
    lineas_canonicas = {l.strip() for l in canonico.splitlines() if l.strip()}
    extra = [l.rstrip() for l in texto.replace("\r\n", "\n").splitlines()
             if l.strip() and l.strip() not in lineas_canonicas]
    # Baja dos niveles los encabezados para que no rompan la estructura de AGENTS.md
    extra = ["##" + l if l.lstrip().startswith("#") else l for l in extra]
    return "\n".join(extra).strip()


def revisar() -> list[tuple[str, str, str]]:
    """Lista de (archivo, problema, contenido_extra)."""
    problemas = []
    if not AGENTS.is_file():
        problemas.append(("AGENTS.md", "no existe", ""))
    for nombre, canonico in ENVOLTORIOS.items():
        ruta = ROOT / nombre
        if not ruta.is_file():
            problemas.append((nombre, "no existe", ""))
            continue
        actual = ruta.read_text(encoding="utf-8")
        if _normalizar(actual) != _normalizar(canonico):
            problemas.append((nombre, "tiene contenido distinto del envoltorio", _contenido_extra(actual, canonico)))
    for nombre in HEREDADOS:
        ruta = ROOT / nombre
        if ruta.is_file():
            extra = _contenido_extra(ruta.read_text(encoding="utf-8"), f"{AVISO}\n@AGENTS.md\n@./AGENTS.md")
            problemas.append((nombre, "es un archivo heredado que duplica AGENTS.md", extra))
    return problemas


def arreglar(quiet: bool) -> int:
    if not AGENTS.is_file():
        print("ERROR: falta AGENTS.md; no se puede sincronizar.", file=sys.stderr)
        return 1
    cambios = 0
    texto_agents = AGENTS.read_text(encoding="utf-8")
    for nombre, problema, extra in revisar():
        if nombre == "AGENTS.md":
            continue
        if extra:
            fecha = _dt.date.today().isoformat()
            bloque = f"\n### Desde {nombre} ({fecha})\n\n{extra}\n"
            if MARCADOR_PENDIENTE not in texto_agents:
                texto_agents = texto_agents.rstrip() + f"\n\n## Pendiente de revisar\n\n{MARCADOR_PENDIENTE}\n"
            texto_agents = texto_agents.rstrip() + "\n" + bloque
            if not quiet:
                print(f"Movido a AGENTS.md el contenido extra de {nombre}.")
        if nombre in HEREDADOS:
            (ROOT / nombre).unlink()
            accion = "Eliminado"
        else:
            (ROOT / nombre).write_text(ENVOLTORIOS[nombre], encoding="utf-8", newline="\n")
            accion = "Restaurado"
        cambios += 1
        if not quiet:
            print(f"{accion} {nombre} ({problema}).")
    if cambios:
        AGENTS.write_text(texto_agents, encoding="utf-8", newline="\n")
    elif not quiet:
        print("Todo sincronizado: CLAUDE.md importa AGENTS.md y no hay archivos heredados.")
    return 0


def main() -> int:
    if hasattr(sys.stdout, "reconfigure"):
        sys.stdout.reconfigure(encoding="utf-8")
    parser = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    grupo = parser.add_mutually_exclusive_group(required=True)
    grupo.add_argument("--check", action="store_true", help="solo verificar (código 1 si hay diferencias)")
    grupo.add_argument("--fix", action="store_true", help="mover contenido extra a AGENTS.md, restaurar CLAUDE.md y quitar GEMINI.md")
    parser.add_argument("--quiet", action="store_true", help="no imprimir nada si no hay cambios")
    args = parser.parse_args()

    if args.fix:
        return arreglar(args.quiet)

    problemas = revisar()
    if not problemas:
        if not args.quiet:
            print("OK: AGENTS.md es la fuente única y los envoltorios están sincronizados.")
        return 0
    print("Los archivos de agentes no están sincronizados:")
    for nombre, problema, extra in problemas:
        print(f"  - {nombre}: {problema}")
        if extra:
            for linea in extra.splitlines()[:10]:
                print(f"      | {linea}")
    print("\nEjecuta: python scripts/agents_sync.py --fix  (y revisa la sección 'Pendiente de revisar' de AGENTS.md)")
    return 1


if __name__ == "__main__":
    sys.exit(main())
