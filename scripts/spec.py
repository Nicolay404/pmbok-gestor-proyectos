#!/usr/bin/env python3
"""Asistente del flujo de equipo: una spec = una rama = una carpeta = un responsable.

Comandos:
    python scripts/spec.py lista                 # specs del roadmap y su estado en este repo
    python scripts/spec.py iniciar 004           # actualiza main, crea la rama 004-fase-inicio y prepara la spec
    python scripts/spec.py cambiar 004           # cambia a la rama de una spec existente (local o remota)
    python scripts/spec.py estado                # rama, artefactos, tareas y atraso frente a main
    python scripts/spec.py actualizar            # git fetch + merge de origin/main en tu rama
    python scripts/spec.py verificar             # chequeos de artefactos y AGENTS.md (lo usa el CI)
    python scripts/spec.py pre-pr [--push]       # todo lo anterior antes de abrir o actualizar un PR

La spec 000 es la constitución (rama 000-constitucion).
Solo usa la biblioteca estándar de Python (3.8+) y git.
"""
from __future__ import annotations

import argparse
import json
import re
import shutil
import subprocess
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
ROADMAP = ROOT / "docs" / "roadmap.md"
FEATURE_JSON = ROOT / ".specify" / "feature.json"
RAMA_PRINCIPAL = "main"
REMOTO = "origin"
PATRON_RAMA = re.compile(r"^(\d{3})-[a-z0-9-]+$")
PREFIJOS_LIBRES = ("chore/", "fix/", "docs/", "hotfix/")

# La spec 001 debe fijar aquí el comando de tests del proyecto, por ejemplo:
# TESTS_POR_DEFECTO = "docker compose exec -T app php artisan test"
TESTS_POR_DEFECTO: str | None = "docker compose -f src/compose.yaml exec -T app composer test"

INVOCACION = {
    "Claude Code": "/speckit-{cmd}",
    "Codex CLI": "$speckit-{cmd}",
    "Antigravity": "/speckit-{cmd}",
}


# ----------------------------------------------------------------- utilidades
def _salida_utf8() -> None:
    for flujo in (sys.stdout, sys.stderr):
        if hasattr(flujo, "reconfigure"):
            flujo.reconfigure(encoding="utf-8")


def git(*args: str, check: bool = True) -> subprocess.CompletedProcess:
    res = subprocess.run(["git", *args], cwd=ROOT, capture_output=True, text=True, encoding="utf-8")
    if check and res.returncode != 0:
        raise SystemExit(f"ERROR en 'git {' '.join(args)}':\n{res.stderr.strip() or res.stdout.strip()}")
    return res


def ok(msg: str) -> None:
    print(f"  [ok] {msg}")


def aviso(msg: str) -> None:
    print(f"  [!]  {msg}")


def fallo(msg: str) -> None:
    print(f"  [x]  {msg}")


def rama_actual() -> str:
    return git("rev-parse", "--abbrev-ref", "HEAD").stdout.strip()


def cambios_sin_commit() -> list[str]:
    salida = git("status", "--porcelain", "--untracked-files=no").stdout
    return [l for l in salida.splitlines() if l.strip()]


def existe_rama_local(rama: str) -> bool:
    return git("rev-parse", "--verify", "--quiet", f"refs/heads/{rama}", check=False).returncode == 0


def existe_rama_remota(rama: str) -> bool:
    return git("rev-parse", "--verify", "--quiet", f"refs/remotes/{REMOTO}/{rama}", check=False).returncode == 0


def fetch() -> None:
    res = git("fetch", REMOTO, "--prune", check=False)
    if res.returncode != 0:
        aviso(f"no se pudo hacer git fetch ({res.stderr.strip()}). Se trabaja con lo que hay en local.")


def atraso_frente_a_main() -> tuple[int, int]:
    """(commits de main que faltan en la rama, commits propios de la rama)."""
    res = git("rev-list", "--left-right", "--count", f"{REMOTO}/{RAMA_PRINCIPAL}...HEAD", check=False)
    if res.returncode != 0:
        return (0, 0)
    detras, delante = res.stdout.split()
    return int(detras), int(delante)


def asegurar_hooks() -> None:
    actual = git("config", "--get", "core.hooksPath", check=False).stdout.strip()
    if actual != ".githooks":
        git("config", "core.hooksPath", ".githooks")
        ok("hooks del equipo activados (core.hooksPath = .githooks)")


# ------------------------------------------------------------------ roadmap
def cargar_roadmap() -> dict[str, dict]:
    if not ROADMAP.is_file():
        raise SystemExit(f"ERROR: no existe {ROADMAP.relative_to(ROOT)}")
    texto = ROADMAP.read_text(encoding="utf-8")
    specs: dict[str, dict] = {}
    fila = re.compile(r"^\|\s*(\d{3})\s*\|\s*`([^`]+)`\s*\|\s*([^|]+?)\s*\|\s*(\d)\s*\|\s*([^|]+?)\s*\|", re.M)
    for num, rama, titulo, iteracion, deps in fila.findall(texto):
        specs[num] = {
            "num": num, "rama": rama, "titulo": titulo, "iteracion": iteracion,
            "deps": re.findall(r"\d{3}", deps), "prompt": None, "comando": "specify",
        }
    for bloque in re.split(r"^### ", texto, flags=re.M)[1:]:
        m = re.match(r"(\d{3})\s", bloque)
        p = re.search(r"```text\n/speckit-specify (.+?)\n```", bloque, re.S)
        if m and p and m.group(1) in specs:
            specs[m.group(1)]["prompt"] = p.group(1).strip()
    const = re.search(r"```text\n/speckit-constitution (.+?)\n```", texto, re.S)
    specs["000"] = {
        "num": "000", "rama": "000-constitucion", "titulo": "Constitución del proyecto", "iteracion": "0",
        "deps": [], "prompt": const.group(1).strip() if const else None, "comando": "constitution",
    }
    return specs


def spec_de_rama(rama: str, specs: dict[str, dict]) -> dict | None:
    m = PATRON_RAMA.match(rama)
    return specs.get(m.group(1)) if m else None


def obtener_spec(num: str, specs: dict[str, dict]) -> dict:
    num = num.zfill(3)
    if num not in specs:
        raise SystemExit(f"ERROR: la spec {num} no está en docs/roadmap.md. Disponibles: {', '.join(sorted(specs))}")
    return specs[num]


def carpeta_spec(spec: dict) -> Path:
    return ROOT / "specs" / spec["rama"]


def guardar_feature_json(spec: dict) -> None:
    if spec["num"] == "000":
        return
    FEATURE_JSON.parent.mkdir(parents=True, exist_ok=True)
    FEATURE_JSON.write_text(json.dumps({"feature_directory": f"specs/{spec['rama']}"}, indent=2) + "\n", encoding="utf-8")
    ok(f".specify/feature.json apunta a specs/{spec['rama']}")


def imprimir_siguiente_paso(spec: dict) -> None:
    cmd = spec["comando"]
    print("\nSiguiente paso: abre tu agente en la raíz del repo y ejecuta:\n")
    for agente, plantilla in INVOCACION.items():
        print(f"  {agente:12} {plantilla.format(cmd=cmd)}")
    if spec["num"] == "000":
        cuerpo = spec["prompt"] or "(copia el prompt de la sección 2.1 de docs/roadmap.md)"
    else:
        cuerpo = (f"SPECIFY_FEATURE_DIRECTORY=specs/{spec['rama']}\n"
                  f"{spec['prompt'] or '(copia el prompt de la spec en la sección 4 de docs/roadmap.md)'}")
    print("\nTexto para pegar después del comando:\n")
    print("-" * 78)
    print(cuerpo)
    print("-" * 78)
    if spec["num"] != "000":
        print("\nLuego: clarify -> plan -> checklist (opcional) -> tasks -> analyze -> implement -> converge.")
    print("Antes de abrir el PR: python scripts/spec.py pre-pr")


# ----------------------------------------------------------------- comandos
def cmd_lista(_args) -> int:
    specs = cargar_roadmap()
    print(f"{'ID':4} {'Rama':32} {'It.':4} {'Depende de':12} Carpeta en este checkout")
    for num in sorted(specs):
        s = specs[num]
        carpeta = carpeta_spec(s)
        estado = "constitución" if num == "000" else ("sí" if carpeta.is_dir() else "no")
        print(f"{num:4} {s['rama']:32} {s['iteracion']:4} {','.join(s['deps']) or '-':12} {estado}")
    return 0


def cmd_iniciar(args) -> int:
    specs = cargar_roadmap()
    spec = obtener_spec(args.numero, specs)
    rama = spec["rama"]
    print(f"Iniciando spec {spec['num']} · {spec['titulo']}  (rama {rama})")
    asegurar_hooks()
    pendientes = cambios_sin_commit()
    if pendientes:
        fallo("tienes cambios sin commit en archivos versionados. Haz commit o 'git stash' antes de iniciar.")
        print("\n".join("      " + l for l in pendientes[:15]))
        return 1
    fetch()
    if existe_rama_local(rama) or existe_rama_remota(rama):
        fallo(f"la rama {rama} ya existe. Usa: python scripts/spec.py cambiar {spec['num']}")
        return 1
    git("switch", RAMA_PRINCIPAL)
    if existe_rama_remota(RAMA_PRINCIPAL):
        res = git("merge", "--ff-only", f"{REMOTO}/{RAMA_PRINCIPAL}", check=False)
        if res.returncode != 0:
            fallo(f"tu {RAMA_PRINCIPAL} local tiene commits que no están en {REMOTO}. Nunca hagas commit en main; "
                  "pide ayuda antes de continuar.")
            return 1
        ok(f"{RAMA_PRINCIPAL} actualizado con {REMOTO}/{RAMA_PRINCIPAL}")
    git("switch", "-c", rama)
    ok(f"rama {rama} creada desde {RAMA_PRINCIPAL}")
    guardar_feature_json(spec)
    for dep in spec["deps"]:
        if dep in specs and not carpeta_spec(specs[dep]).is_dir():
            aviso(f"la dependencia {dep} ({specs[dep]['rama']}) aún no está en main. Puedes especificar y planificar, "
                  "pero no implementes código que dependa de ella hasta que se integre.")
    imprimir_siguiente_paso(spec)
    return 0


def cmd_cambiar(args) -> int:
    specs = cargar_roadmap()
    spec = obtener_spec(args.numero, specs)
    rama = spec["rama"]
    asegurar_hooks()
    if cambios_sin_commit():
        fallo("tienes cambios sin commit. Haz commit o 'git stash' antes de cambiar de rama.")
        return 1
    fetch()
    if existe_rama_local(rama):
        git("switch", rama)
    elif existe_rama_remota(rama):
        git("switch", "--track", f"{REMOTO}/{rama}")
    else:
        fallo(f"la rama {rama} no existe. Créala con: python scripts/spec.py iniciar {spec['num']}")
        return 1
    ok(f"en la rama {rama}")
    guardar_feature_json(spec)
    return cmd_estado(args)


def _resumen_artefactos(spec: dict) -> tuple[list[str], int, int, int]:
    carpeta = carpeta_spec(spec)
    if not carpeta.is_dir():
        return [], 0, 0, 0
    nombres = sorted(p.name for p in carpeta.iterdir())
    pendientes_aclarar = 0
    for md in carpeta.rglob("*.md"):
        pendientes_aclarar += md.read_text(encoding="utf-8").count("[NEEDS CLARIFICATION")
    hechas = total = 0
    tasks = carpeta / "tasks.md"
    if tasks.is_file():
        t = tasks.read_text(encoding="utf-8")
        hechas = len(re.findall(r"^\s*- \[[xX]\]", t, re.M))
        total = hechas + len(re.findall(r"^\s*- \[ \]", t, re.M))
    return nombres, pendientes_aclarar, hechas, total


def cmd_estado(_args) -> int:
    specs = cargar_roadmap()
    rama = rama_actual()
    print(f"\nRama actual: {rama}")
    spec = spec_de_rama(rama, specs)
    if spec:
        print(f"Spec: {spec['num']} · {spec['titulo']} (iteración {spec['iteracion']})")
        if spec["num"] != "000":
            nombres, aclarar, hechas, total = _resumen_artefactos(spec)
            print(f"Carpeta: specs/{spec['rama']} -> {', '.join(nombres) if nombres else 'aún no existe'}")
            if aclarar:
                aviso(f"{aclarar} marcas [NEEDS CLARIFICATION] sin resolver")
            if total:
                print(f"Tareas: {hechas}/{total} completadas")
    elif rama == RAMA_PRINCIPAL:
        aviso("estás en main. Crea o cambia a la rama de tu spec antes de trabajar.")
    detras, delante = atraso_frente_a_main()
    print(f"Frente a {REMOTO}/{RAMA_PRINCIPAL}: {delante} commits propios, {detras} commits de main que te faltan")
    if detras and rama == RAMA_PRINCIPAL:
        aviso(f"ejecuta 'git pull --ff-only {REMOTO} {RAMA_PRINCIPAL}' (iniciar y cambiar ya lo hacen por ti)")
    elif detras:
        aviso("ejecuta 'python scripts/spec.py actualizar' para traer los cambios de main")
    sucios = cambios_sin_commit()
    if sucios:
        aviso(f"{len(sucios)} archivos versionados con cambios sin commit")
    return 0


def cmd_actualizar(_args) -> int:
    rama = rama_actual()
    if rama == RAMA_PRINCIPAL:
        fallo("estás en main; este comando es para tu rama de spec.")
        return 1
    if cambios_sin_commit():
        fallo("haz commit de tus cambios antes de traer main.")
        return 1
    fetch()
    detras, _ = atraso_frente_a_main()
    if detras == 0:
        ok(f"tu rama ya incluye todo {REMOTO}/{RAMA_PRINCIPAL}")
        return 0
    print(f"Fusionando {detras} commits de {REMOTO}/{RAMA_PRINCIPAL} en {rama}...")
    res = git("merge", "--no-edit", f"{REMOTO}/{RAMA_PRINCIPAL}", check=False)
    if res.returncode != 0:
        conflictos = git("diff", "--name-only", "--diff-filter=U", check=False).stdout.split()
        fallo("hay conflictos. Resuélvelos (o pide ayuda a tu agente), ejecuta los tests y luego:")
        print("      git add <archivos> && git commit")
        for c in conflictos:
            print(f"      conflicto: {c}")
        return 1
    ok(f"{REMOTO}/{RAMA_PRINCIPAL} integrado en {rama}. Ejecuta los tests antes de continuar.")
    return 0


def cmd_verificar(args) -> int:
    specs = cargar_roadmap()
    rama = args.rama or rama_actual()
    errores = 0
    print(f"Verificando rama {rama}")
    sys.path.insert(0, str(ROOT / "scripts"))
    import agents_sync  # noqa: E402

    if agents_sync.revisar():
        fallo("AGENTS.md y CLAUDE.md no están sincronizados (python scripts/agents_sync.py --fix)")
        errores += 1
    else:
        ok("AGENTS.md es la fuente única de instrucciones")
    pendientes_agents = (ROOT / "AGENTS.md").read_text(encoding="utf-8").count("### Desde ")
    if pendientes_agents:
        aviso(f"AGENTS.md tiene {pendientes_agents} bloque(s) en 'Pendiente de revisar'")

    spec = spec_de_rama(rama, specs)
    if rama.startswith(PREFIJOS_LIBRES):
        ok("rama de mantenimiento: no requiere artefactos de spec")
    elif not spec:
        fallo(f"el nombre de rama '{rama}' no sigue el formato NNN-nombre del roadmap ni {', '.join(PREFIJOS_LIBRES)}")
        errores += 1
    elif spec["num"] == "000":
        if (ROOT / ".specify/memory/constitution.md").read_text(encoding="utf-8").count("[PROJECT_NAME]"):
            fallo("la constitución todavía tiene la plantilla sin completar")
            errores += 1
        else:
            ok("constitución completada")
    else:
        if rama != spec["rama"]:
            aviso(f"el roadmap nombra esta spec '{spec['rama']}'")
        nombres, aclarar, hechas, total = _resumen_artefactos(spec)
        if "spec.md" not in nombres:
            fallo(f"falta specs/{spec['rama']}/spec.md")
            errores += 1
        else:
            ok("spec.md presente")
        if aclarar:
            fallo(f"quedan {aclarar} marcas [NEEDS CLARIFICATION]")
            errores += 1
        for archivo in ("plan.md", "tasks.md"):
            if archivo not in nombres:
                aviso(f"aún no existe {archivo} (válido si el PR solo trae la especificación)")
        if total:
            print(f"  [i]  tareas completadas: {hechas}/{total}")
    print("Resultado:", "OK" if errores == 0 else f"{errores} error(es)")
    return 0 if errores == 0 else 1


def _url_pr(rama: str) -> str | None:
    url = git("remote", "get-url", REMOTO, check=False).stdout.strip()
    m = re.search(r"github\.com[:/](.+?)(?:\.git)?$", url)
    return f"https://github.com/{m.group(1)}/compare/{RAMA_PRINCIPAL}...{rama}?expand=1" if m else None


def cmd_pre_pr(args) -> int:
    asegurar_hooks()
    rama = rama_actual()
    print(f"Preparando PR de la rama {rama}\n")
    if rama == RAMA_PRINCIPAL:
        fallo("no se abren PR desde main.")
        return 1
    print("1) Cambios locales")
    if cambios_sin_commit():
        fallo("tienes cambios sin commit. Haz commit primero.")
        return 1
    ok("árbol de trabajo limpio")
    print(f"\n2) Traer lo último de {REMOTO}/{RAMA_PRINCIPAL}")
    if cmd_actualizar(args) != 0:
        return 1
    print("\n3) Verificaciones")
    if cmd_verificar(argparse.Namespace(rama=rama)) != 0:
        return 1
    print("\n4) Tests")
    comando = args.tests or TESTS_POR_DEFECTO
    if comando:
        print(f"  ejecutando: {comando}")
        if subprocess.run(comando, cwd=ROOT, shell=True).returncode != 0:
            fallo("los tests fallan. Corrígelos antes de abrir el PR.")
            return 1
        ok("tests en verde")
    else:
        aviso("no hay comando de tests configurado todavía (lo fija la spec 001 en TESTS_POR_DEFECTO)")
    print("\n5) Publicar")
    if args.push:
        git("push", "-u", REMOTO, rama)
        ok(f"rama publicada en {REMOTO}")
    else:
        print(f"  git push -u {REMOTO} {rama}")
    spec = spec_de_rama(rama, cargar_roadmap())
    titulo = f"{spec['num']}: {spec['titulo']}" if spec else rama
    if shutil.which("gh"):
        print(f'  gh pr create --base {RAMA_PRINCIPAL} --head {rama} --title "{titulo}" --fill')
    url = _url_pr(rama)
    if url:
        print(f"  o abre: {url}")
    print(f"\nTítulo sugerido del PR: {titulo}. Completa la plantilla y pide revisión a otra persona del equipo.")
    return 0


def main() -> int:
    _salida_utf8()
    parser = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    sub = parser.add_subparsers(dest="comando", required=True)
    sub.add_parser("lista", help="specs del roadmap").set_defaults(func=cmd_lista)
    p = sub.add_parser("iniciar", help="crear la rama de una spec desde main actualizado")
    p.add_argument("numero")
    p.set_defaults(func=cmd_iniciar)
    p = sub.add_parser("cambiar", help="cambiar a la rama de una spec existente")
    p.add_argument("numero")
    p.set_defaults(func=cmd_cambiar)
    sub.add_parser("estado", help="estado de la rama actual").set_defaults(func=cmd_estado)
    sub.add_parser("actualizar", help="fusionar origin/main en la rama actual").set_defaults(func=cmd_actualizar)
    p = sub.add_parser("verificar", help="chequeos de artefactos y AGENTS.md")
    p.add_argument("--rama", help="nombre de rama a verificar (por defecto la actual; el CI lo pasa)")
    p.set_defaults(func=cmd_verificar)
    p = sub.add_parser("pre-pr", help="actualizar con main, verificar, probar y preparar el PR")
    p.add_argument("--push", action="store_true", help="hacer git push al terminar")
    p.add_argument("--tests", help="comando de tests a ejecutar (por defecto TESTS_POR_DEFECTO)")
    p.set_defaults(func=cmd_pre_pr)
    args = parser.parse_args()
    return args.func(args)


if __name__ == "__main__":
    sys.exit(main())
