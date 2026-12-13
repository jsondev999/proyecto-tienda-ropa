#!/usr/bin/env python3
"""
Sincronizador Idempotente de Backlog CPM (5 Milestones + 69 Issues) hacia GitHub
y Generador de Manifiesto Ordenado para Linear (docs/sprints/linear_import_issues.json).
"""

from __future__ import annotations

import json
import re
import subprocess
import sys
import time
from pathlib import Path
from typing import Any, Dict, List

ROOT = Path(__file__).resolve().parent.parent
REPO = "jsondev999/proyecto-tienda-ropa"

MILESTONES = {
    "M0": {
        "title": "M0 — Entry Gate (Sprint 0)",
        "description": "Entry Gate (3 días, 0 SP): Gobernanza TBD/HRT, OpenAPI 3.1.0 certificado, Wireframes/Maquetación y Scaffolding Docker 12-Factor.",
    },
    "M1": {
        "title": "M1 — Base & Catálogo (Sprint 1)",
        "description": "Sprint 1 (24 SP / 68 h): Clean Architecture + CQRS, Auth Sanctum/RF-06, RBAC Usuarios, Catálogos Maestros RF-74 y Prendas/SKU.",
    },
    "M2": {
        "title": "M2 — Inventario & Kardex (Sprint 2)",
        "description": "Sprint 2 (23 SP / 52 h): Auditoría Inmutable INSERT ONLY, Stock Multilocal, Kardex/Transferencias ACID y Alertas de Reposición.",
    },
    "M3": {
        "title": "M3 — POS & Tickets (Sprint 3)",
        "description": "Sprint 3 (23 SP / 48 h): Terminal POS rápida, pagos declarativos mixtos, tickets internos sin SUNAT (RF-76) y anulación supervisada.",
    },
    "M4": {
        "title": "M4 — Offline, Web & Cierre (Sprint 4)",
        "description": "Sprint 4 (24 SP / 66 h): Modo Offline PWA/IndexedDB + sync client_uuid, Catálogo Digital Público, Reportes BI PDF/XLSX y UAT.",
    },
}

LABELS = [
    ("task", "Tarea técnica del backlog CPM", "1d76db"),
    ("impediment", "Bloqueo técnico o funcional > 2h", "b60205"),
    ("critical-path", "Ruta Crítica CPM (Holgura = 0h)", "d93f0b"),
    ("parallel-safe", "Carril paralelo con holgura (> 0h)", "0e8a16"),
    ("mvp-unidad2", "Incluida o iniciada en Slice Vertical MVP v0.1.0", "5319e7"),
    ("M0-entry-gate", "Milestone M0 — Entry Gate", "cfd3d7"),
    ("M1-auth", "Módulo M1 — Seguridad, Auth y RBAC", "c2e0c6"),
    ("M2-inventario", "Módulo M2 — Catálogos, Inventario y Kardex", "fef2c0"),
    ("M3-pos-offline", "Módulo M3 — Terminal POS y Offline", "f9d0c4"),
    ("M4-reportes", "Módulo M4 — Reportes y Auditoría", "bfdadc"),
    ("M5-catalogo-web", "Módulo M5 — Catálogo Digital Público", "d4c5f9"),
    ("backend", "Capa Backend PHP / MySQL", "0052cc"),
    ("frontend", "Capa Frontend React / TypeScript", "fbca04"),
    ("qa", "Pruebas TDD / IEEE 829 / OWASP", "006b75"),
    ("devops", "Infraestructura Docker / CI/CD / GitHub", "212529"),
]

COMPLETED_IN_MVP = {"S0-01", "S0-02", "S0-03"}
PARTIAL_IN_MVP = {"S0-04", "TSK-01.1", "TSK-01.3", "TSK-09.2", "TSK-15.1"}


def gh_api(endpoint: str, method: str = "GET", payload: Dict[str, Any] | None = None) -> Any:
    cmd = ["gh", "api", endpoint]
    if method != "GET":
        cmd.extend(["-X", method])
    inp = None
    if payload is not None:
        cmd.extend(["--input", "-"])
        inp = json.dumps(payload, ensure_ascii=False)
    proc = subprocess.run(cmd, input=inp, capture_output=True, text=True, check=False)
    if proc.returncode != 0:
        raise RuntimeError(f"gh api {method} {endpoint} failed: {proc.stderr.strip()}")
    return json.loads(proc.stdout) if proc.stdout.strip() else None


def parse_tasks() -> List[Dict[str, Any]]:
    m_txt = (ROOT / "docs/historias_de_usuario/matriz_tasks_sprint_backlog.md").read_text(encoding="utf-8")
    r_txt = (ROOT / "docs/sprints/ruta_critica_y_dependencias.md").read_text(encoding="utf-8")

    m_data: Dict[str, Dict[str, str]] = {}
    for line in m_txt.splitlines():
        m = re.match(r"^\|\s*`(S0-\d+|TSK-[A-Z0-9.]+)`\s*\|(.*)\|$", line)
        if m:
            cols = [c.strip() for c in m.group(2).split("|")]
            tid = m.group(1)
            if tid.startswith("S0-"):
                m_data[tid] = {"desc": cols[0], "disc": cols[1], "resp": cols[2], "est": "0d", "dod": cols[4]}
            else:
                m_data[tid] = {"desc": cols[0], "disc": cols[1], "resp": cols[2], "est": cols[3], "dod": cols[5]}

    tasks: List[Dict[str, Any]] = []
    for line in r_txt.splitlines():
        m = re.match(r"^\|\s*`(S0-\d+|TSK-[A-Z0-9.]+)`\s*\|(.*)\|$", line)
        if m:
            cols = [c.strip() for c in m.group(2).split("|")]
            tid = m.group(1)
            ms = cols[0]
            hu = cols[1].replace("`", "")
            resp = cols[2]
            est = cols[3]
            dep_raw = cols[4]
            es = int(cols[5])
            ef = int(cols[6])
            ls = int(cols[7])
            lf = int(cols[8])
            holgura = cols[9]
            critica = "SÍ" in cols[10]
            paralela = cols[11]
            deps = re.findall(r"(S0-\d+|TSK-[A-Z0-9.]+)", dep_raw)
            md = m_data[tid]
            tasks.append({
                "id": tid,
                "milestone_key": ms,
                "hu": hu,
                "resp": resp,
                "est": est,
                "est_hours": int(est[:-1]) if est.endswith("h") else 0,
                "deps": deps,
                "es": es,
                "ef": ef,
                "ls": ls,
                "lf": lf,
                "holgura": holgura,
                "critica": critica,
                "paralela": paralela,
                "desc": md["desc"],
                "disc": md["disc"],
                "dod": md["dod"],
            })

    # Orden topológico estricto respetando (es, critica desc, id)
    by_id = {t["id"]: t for t in tasks}
    ordered: List[Dict[str, Any]] = []
    placed = set()
    remaining = set(by_id.keys())
    while remaining:
        ready = [
            by_id[tid] for tid in remaining
            if all(d in placed for d in by_id[tid]["deps"])
        ]
        if not ready:
            raise RuntimeError(f"Ciclo detectado en dependencias: {remaining}")
        ready.sort(key=lambda t: (t["es"], 0 if t["critica"] else 1, t["id"]))
        nxt = ready[0]
        ordered.append(nxt)
        placed.add(nxt["id"])
        remaining.remove(nxt["id"])
    return ordered


def infer_labels(task: Dict[str, Any]) -> List[str]:
    lbls = ["task", "critical-path" if task["critica"] else "parallel-safe"]
    tid = task["id"]
    hu = task["hu"]
    disc = task["disc"].lower()

    if tid in COMPLETED_IN_MVP or tid in PARTIAL_IN_MVP:
        lbls.append("mvp-unidad2")

    if task["milestone_key"] == "M0":
        lbls.append("M0-entry-gate")
    elif hu in {"HU-01", "HU-02"}:
        lbls.append("M1-auth")
    elif hu in {"HU-03", "HU-04", "HU-05", "HU-06", "HU-07", "HU-08"}:
        lbls.append("M2-inventario")
    elif hu in {"HU-09", "HU-10", "HU-11", "HU-12", "HU-13", "HU-14"}:
        lbls.append("M3-pos-offline")
    elif hu in {"HU-15", "HU-16"}:
        lbls.append("M5-catalogo-web")
    elif hu in {"HU-17", "HU-18"}:
        lbls.append("M4-reportes")
    else:
        lbls.append("devops")

    if "qa" in disc or "seguridad" in disc:
        lbls.append("qa")
    elif "frontend" in disc or "ui/ux" in disc:
        lbls.append("frontend")
    elif "devops" in disc or "git" in disc or "infra" in disc:
        lbls.append("devops")
    else:
        lbls.append("backend")

    return lbls


def main() -> int:
    dry_run = "--dry-run" in sys.argv
    tasks = parse_tasks()
    print(f"Tareas CPM ordenadas topológicamente: {len(tasks)}")

    ms_numbers: Dict[str, int] = {}
    gh_issue_map: Dict[str, int] = {}

    if not dry_run:
        existing_ms = gh_api(f"repos/{REPO}/milestones?state=all&per_page=100")
        by_title_ms = {m["title"]: m["number"] for m in existing_ms}
        for key, meta in MILESTONES.items():
            if meta["title"] in by_title_ms:
                ms_numbers[key] = by_title_ms[meta["title"]]
            else:
                created = gh_api(f"repos/{REPO}/milestones", "POST", meta)
                ms_numbers[key] = created["number"]
                print(f"  + Milestone creado #{created['number']}: {meta['title']}")

        existing_labels = gh_api(f"repos/{REPO}/labels?per_page=100")
        existing_label_names = {l["name"] for l in existing_labels}
        for name, desc, color in LABELS:
            if name not in existing_label_names:
                gh_api(f"repos/{REPO}/labels", "POST", {"name": name, "description": desc, "color": color})
                print(f"  + Label creada: {name}")

        existing_issues = []
        page = 1
        while True:
            batch = gh_api(f"repos/{REPO}/issues?state=all&per_page=100&page={page}")
            if not batch:
                break
            existing_issues.extend(batch)
            if len(batch) < 100:
                break
            page += 1

        existing_by_tid: Dict[str, Dict[str, Any]] = {}
        for iss in existing_issues:
            m = re.match(r"^\[(S0-\d+|TSK-[A-Z0-9.]+)\]", iss["title"])
            if m:
                existing_by_tid[m.group(1)] = iss
                gh_issue_map[m.group(1)] = iss["number"]

        for idx, t in enumerate(tasks, 1):
            tid = t["id"]
            if tid in existing_by_tid:
                continue

            blocked_refs = [f"#{gh_issue_map[d]} (`{d}`)" for d in t["deps"] if d in gh_issue_map]
            blocked_text = ", ".join(blocked_refs) if blocked_refs else "Ninguna (desbloqueada al inicio)"
            clean_desc = re.sub(r"\s+", " ", t["desc"]).strip()
            short_title = clean_desc if len(clean_desc) <= 78 else clean_desc[:75] + "..."
            title = f"[{tid}] {short_title}"

            body = "\n".join([
                f"### {tid} — {t['desc']}",
                "",
                f"- **Milestone:** {MILESTONES[t['milestone_key']]['title']}",
                f"- **Historia / Paquete:** `{t['hu']}`",
                f"- **Disciplina / Capa:** {t['disc']}",
                f"- **Responsable sugerido:** {t['resp']}",
                f"- **Estimación:** `{t['est']}`",
                f"- **Cronograma CPM:** `ES={t['es']}h` · `EF={t['ef']}h` · `LS={t['ls']}h` · `LF={t['lf']}h` · **Holgura:** `{t['holgura']}` · **Ruta Crítica:** `{'SÍ' if t['critica'] else 'No'}`",
                f"- **Paralelismo:** {t['paralela']}",
                "",
                f"#### 🔒 Dependencias Estrictas (`Blocked By`)",
                f"Blocked by: {blocked_text}",
                "",
                "#### ✅ Definition of Done (DoD)",
                f"- [ ] {t['dod']}",
                "- [ ] Pruebas unitarias/integración TDD (`RED → GREEN → REFACTOR`, cobertura `>= 80%` en backend) en verde.",
                "- [ ] Rama efímera TBD (`< 24 h`) revisada bajo protocolo HRT (`OBS-01..N`, cierre `LGTM`) con CI en verde.",
            ])

            created = gh_api(
                f"repos/{REPO}/issues",
                "POST",
                {
                    "title": title,
                    "body": body,
                    "milestone": ms_numbers[t["milestone_key"]],
                    "labels": infer_labels(t),
                },
            )
            num = created["number"]
            gh_issue_map[tid] = num
            print(f"  [{idx:02d}/{len(tasks)}] Creada #{num}: {title}")

            if tid in COMPLETED_IN_MVP:
                gh_api(
                    f"repos/{REPO}/issues/{num}/comments",
                    "POST",
                    {"body": "✅ **Completado en `v0.1.0-mvp` (`feature/unidad2-gobernanza-mvp-cicd`):** Entregable verificado al 100/100 por `scripts/verify_unidad2.py`."},
                )
                gh_api(f"repos/{REPO}/issues/{num}", "PATCH", {"state": "closed"})
            elif tid in PARTIAL_IN_MVP:
                gh_api(
                    f"repos/{REPO}/issues/{num}/comments",
                    "POST",
                    {"body": "🟡 **Avance parcial en Slice Vertical MVP (`v0.1.0-mvp`):** Núcleo PHP 8.2+ Clean Architecture/CQRS, pruebas TDD (94.19 % cobertura) y Dockerfile implementados; permanece abierta para expansión completa de Sprints 1–4 / React PWA."},
                )
            time.sleep(0.55)

    # Exportar manifiesto ordenado para Linear
    linear_export = []
    for order, t in enumerate(tasks, 1):
        tid = t["id"]
        status = "Done" if tid in COMPLETED_IN_MVP else ("In Progress" if tid in PARTIAL_IN_MVP else "Todo")
        linear_export.append({
            "cpm_order": order,
            "id": tid,
            "github_issue": gh_issue_map.get(tid),
            "milestone": MILESTONES[t["milestone_key"]]["title"],
            "title": f"[{tid}] {t['desc']}",
            "priority": "Urgent" if t["critica"] else ("High" if t["milestone_key"] in {"M0", "M1"} else "Medium"),
            "estimate_hours": t["est_hours"],
            "assignee_name": t["resp"],
            "labels": infer_labels(t),
            "blocked_by_ids": t["deps"],
            "blocked_by_github": [gh_issue_map[d] for d in t["deps"] if d in gh_issue_map],
            "cpm": {
                "es": t["es"],
                "ef": t["ef"],
                "ls": t["ls"],
                "lf": t["lf"],
                "holgura": t["holgura"],
                "critical_path": t["critica"],
            },
            "status": status,
            "dod": t["dod"],
        })

    out_path = ROOT / "docs/sprints/linear_import_issues.json"
    out_path.write_text(json.dumps({"project": "SYSELL Web v2.0", "total_issues": len(linear_export), "issues": linear_export}, indent=2, ensure_ascii=False) + "\n", encoding="utf-8")
    print(f"✅ Manifiesto Linear generado en {out_path.relative_to(ROOT)} ({len(linear_export)} issues).")
    return 0


if __name__ == "__main__":
    sys.exit(main())
