#!/usr/bin/env python3
"""Generador del Diagrama de Gantt Web Interactivo (SYSELL Web v2.0).

Lee docs/sprints/linear_import_issues.json (69 issues CPM) y genera un visor HTML
autocontenido en docs/sprints/gantt-ruta-critica.html siguiendo el Design System
Machi's y Modern Web Guidance (WCAG 2.1 AA, <dialog closedby="any"> con fallback,
SVG de dependencias blockedBy y cero botones de simulación).
"""

from __future__ import annotations

import json
import re
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
INPUT_JSON = ROOT / "docs/sprints/linear_import_issues.json"
OUTPUT_HTML = ROOT / "docs/sprints/gantt-ruta-critica.html"

GITHUB_REPO_ISSUES = "https://github.com/jsondev999/proyecto-tienda-ropa/issues"
LINEAR_ISSUE_BASE = "https://linear.app/sysell/issue"
LINEAR_PROJECT_URL = "https://linear.app/sysell/project/sysell-web-v20-c80ace73ec76"
GITHUB_PR_URL = "https://github.com/jsondev999/proyecto-tienda-ropa/pull/72"


def clean_markdown_text(text: str) -> str:
    """Convierte fragmentos Markdown en texto plano legible sin HTML."""
    if not text:
        return ""
    cleaned = re.sub(r"\[([^\]]+)\]\([^)]+\)", r"\1", text)
    cleaned = cleaned.replace("\\_", "_").replace("\\[", "[").replace("\\]", "]")
    cleaned = re.sub(r"`([^`]+)`", r"\1", cleaned)
    cleaned = re.sub(r"\*\*([^*]+)\*\*", r"\1", cleaned)
    cleaned = re.sub(r"\*([^*]+)\*", r"\1", cleaned)
    cleaned = re.sub(r"\s+", " ", cleaned).strip()
    return cleaned


def extract_short_title(clean_title: str, issue_id: str) -> str:
    """Elimina el prefijo [ID] redundante cuando ya se muestra en la columna ID."""
    prefix = f"[{issue_id}]"
    if clean_title.startswith(prefix):
        return clean_title[len(prefix) :].strip()
    return clean_title


def build_dataset() -> dict:
    """Construye el modelo enriquecido de 69 issues con bloqueos directos e inversos."""
    raw = json.loads(INPUT_JSON.read_text(encoding="utf-8"))
    raw_issues = raw.get("issues", [])

    status_by_id = {item["id"]: item["status"] for item in raw_issues}
    blocks_map: dict[str, list[str]] = {item["id"]: [] for item in raw_issues}
    for item in raw_issues:
        for dep_id in item.get("blocked_by_ids", []):
            if dep_id in blocks_map:
                blocks_map[dep_id].append(item["id"])

    issues_out = []
    for item in raw_issues:
        issue_id = item["id"]
        cpm = item["cpm"]
        es = int(cpm["es"])
        ef = int(cpm["ef"])
        ls = int(cpm["ls"])
        lf = int(cpm["lf"])
        holgura = ls - es
        milestone_full = item["milestone"]
        milestone_code = milestone_full.split(" ")[0].strip()
        linear_id = f"SYS-{int(item['cpm_order']) + 1}"
        blocked_by_ids = list(item.get("blocked_by_ids", []))
        pending_blockers = [
            dep for dep in blocked_by_ids if status_by_id.get(dep) != "Done"
        ]
        blocked_now = item["status"] == "Todo" and len(pending_blockers) > 0
        ready_now = item["status"] == "Todo" and len(pending_blockers) == 0

        title_clean = clean_markdown_text(item["title"])
        short_title = extract_short_title(title_clean, issue_id)
        dod_clean = clean_markdown_text(item.get("dod", ""))

        issues_out.append(
            {
                "cpm_order": int(item["cpm_order"]),
                "id": issue_id,
                "linear_id": linear_id,
                "github_issue": int(item["github_issue"]),
                "github_url": f"{GITHUB_REPO_ISSUES}/{int(item['github_issue'])}",
                "linear_url": f"{LINEAR_ISSUE_BASE}/{linear_id}",
                "milestone_code": milestone_code,
                "milestone": milestone_full,
                "title": title_clean,
                "short_title": short_title,
                "priority": item["priority"],
                "estimate_hours": int(item["estimate_hours"]),
                "assignee": item["assignee_name"],
                "labels": list(dict.fromkeys(item.get("labels", []))),
                "blocked_by_ids": blocked_by_ids,
                "pending_blockers": pending_blockers,
                "blocks_ids": blocks_map.get(issue_id, []),
                "es": es,
                "ef": ef,
                "ls": ls,
                "lf": lf,
                "holgura_hours": holgura,
                "critical_path": bool(cpm["critical_path"]),
                "status": item["status"],
                "blocked_now": blocked_now,
                "ready_now": ready_now,
                "dod": dod_clean,
            }
        )

    total_effort = sum(i["estimate_hours"] for i in issues_out)
    critical_count = sum(1 for i in issues_out if i["critical_path"])
    parallel_count = len(issues_out) - critical_count
    done_count = sum(1 for i in issues_out if i["status"] == "Done")
    in_progress_count = sum(1 for i in issues_out if i["status"] == "In Progress")
    todo_count = sum(1 for i in issues_out if i["status"] == "Todo")
    blocked_now_count = sum(1 for i in issues_out if i["blocked_now"])
    ready_now_count = sum(1 for i in issues_out if i["ready_now"])

    return {
        "project": raw.get("project", "SYSELL Web v2.0"),
        "linear_project_url": LINEAR_PROJECT_URL,
        "github_pr_url": GITHUB_PR_URL,
        "summary": {
            "total_issues": len(issues_out),
            "critical_hours": 94,
            "total_effort_hours": total_effort,
            "speedup": round(total_effort / 94, 2),
            "critical_count": critical_count,
            "parallel_count": parallel_count,
            "done_count": done_count,
            "in_progress_count": in_progress_count,
            "todo_count": todo_count,
            "blocked_now_count": blocked_now_count,
            "ready_now_count": ready_now_count,
        },
        "issues": issues_out,
    }


HTML_TEMPLATE = """<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Diagrama de Gantt CPM — SYSELL Web v2.0 (69 Issues)</title>
  <style>
    :root {
      --bg-canvas: #F7F6F2;
      --bg-surface: #FFFFFF;
      --bg-subtle: #F1EFE9;
      --border-subtle: #E4E2DC;
      --border-strong: #CBD5E1;
      --text-primary: #111827;
      --text-secondary: #4B5563;
      --brand-primary: #0F3D5E;
      --brand-hover: #0A2B43;
      --brand-tint: #EBF3F9;
      --crit-accent: #BE123C;
      --crit-bg: #FFE4E6;
      --crit-border: #FDA4AF;
      --done-text: #166534;
      --done-bg: #DCFCE7;
      --done-border: #86EFAC;
      --prog-text: #92400E;
      --prog-bg: #FEF3C7;
      --prog-border: #FCD34D;
      --block-text: #991B1B;
      --block-bg: #FEE2E2;
      --block-border: #FCA5A5;
      --par-accent: #0369A1;
      --par-bg: #E0F2FE;
      --par-border: #7DD3FC;
      --radius-sm: 8px;
      --radius-md: 12px;
      --radius-pill: 9999px;
      --shadow-card: 0 1px 2px rgb(17 24 39 / 0.05);
      --shadow-dialog: 0 20px 45px rgb(15 23 42 / 0.18);
      --left-col-w: 470px;
      --row-h: 44px;
      --hour-px: 13px;
      --m0-w: 96px;
    }

    *, *::before, *::after { box-sizing: border-box; }

    html, body {
      margin: 0;
      padding: 0;
      background-color: var(--bg-canvas);
      color: var(--text-primary);
      font-family: 'Inter', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
      font-size: 14px;
      line-height: 1.45;
    }

    .tabular {
      font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
      font-variant-numeric: tabular-nums;
    }

    .sr-only {
      position: absolute;
      width: 1px;
      height: 1px;
      padding: 0;
      margin: -1px;
      overflow: hidden;
      clip: rect(0, 0, 0, 0);
      white-space: nowrap;
      border: 0;
    }

    .skip-link {
      position: absolute;
      top: -120px;
      left: 16px;
      z-index: 1000;
      background: var(--brand-primary);
      color: #FFFFFF;
      padding: 10px 16px;
      border-radius: var(--radius-sm);
      font-weight: 600;
      text-decoration: none;
    }
    .skip-link:focus {
      top: 12px;
    }

    :focus-visible {
      outline: 3px solid var(--brand-primary);
      outline-offset: 2px;
    }

    .page-header {
      background: var(--bg-surface);
      border-bottom: 1px solid var(--border-subtle);
      padding: 18px 24px;
    }

    .header-inner {
      max-width: 1800px;
      margin: 0 auto;
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
    }

    .brand-title {
      margin: 0;
      font-family: 'Plus Jakarta Sans', 'Inter', system-ui, sans-serif;
      font-size: 20px;
      font-weight: 700;
      color: var(--text-primary);
      letter-spacing: -0.01em;
    }

    .brand-subtitle {
      margin: 4px 0 0;
      color: var(--text-secondary);
      font-size: 13px;
    }

    .header-links {
      display: flex;
      flex-wrap: wrap;
      gap: 10px;
      align-items: center;
    }

    .btn-link, .btn-secondary, .btn-primary {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      min-height: 36px;
      padding: 7px 14px;
      border-radius: var(--radius-sm);
      font-size: 13px;
      font-weight: 600;
      text-decoration: none;
      cursor: pointer;
      border: 1px solid var(--border-subtle);
      transition: background-color 120ms ease, border-color 120ms ease;
    }

    .btn-link, .btn-secondary {
      background: var(--bg-surface);
      color: var(--text-primary);
    }
    .btn-link:hover, .btn-secondary:hover {
      background: var(--bg-subtle);
      border-color: var(--border-strong);
    }

    .btn-primary {
      background: var(--brand-primary);
      color: #FFFFFF;
      border-color: var(--brand-primary);
    }
    .btn-primary:hover {
      background: var(--brand-hover);
      border-color: var(--brand-hover);
    }

    .kpi-section {
      max-width: 1800px;
      margin: 16px auto 0;
      padding: 0 24px;
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
      gap: 12px;
    }

    .kpi-card {
      background: var(--bg-surface);
      border: 1px solid var(--border-subtle);
      border-radius: var(--radius-md);
      padding: 12px 16px;
      box-shadow: var(--shadow-card);
    }

    .kpi-label {
      font-size: 12px;
      font-weight: 600;
      color: var(--text-secondary);
      text-transform: uppercase;
      letter-spacing: 0.03em;
    }

    .kpi-value {
      margin-top: 4px;
      font-size: 22px;
      font-weight: 700;
      color: var(--text-primary);
    }

    .kpi-meta {
      margin-top: 2px;
      font-size: 12px;
      color: var(--text-secondary);
    }

    .filters-nav {
      max-width: 1800px;
      margin: 14px auto 0;
      padding: 0 24px;
    }

    .filters-panel {
      background: var(--bg-surface);
      border: 1px solid var(--border-subtle);
      border-radius: var(--radius-md);
      padding: 14px 16px;
      box-shadow: var(--shadow-card);
      display: flex;
      flex-wrap: wrap;
      gap: 12px;
      align-items: flex-end;
    }

    .filter-group {
      display: flex;
      flex-direction: column;
      gap: 4px;
      min-width: 145px;
    }

    .filter-group.search-group {
      flex: 1 1 210px;
    }

    .filter-group label {
      font-size: 12px;
      font-weight: 600;
      color: var(--text-secondary);
    }

    .filter-group select,
    .filter-group input[type="search"] {
      height: 36px;
      padding: 6px 10px;
      border-radius: var(--radius-sm);
      border: 1px solid var(--border-strong);
      background: #FFFFFF;
      color: var(--text-primary);
      font-size: 13px;
    }

    .checkbox-group {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      min-height: 36px;
      padding: 0 4px;
      font-size: 13px;
      font-weight: 600;
      color: var(--text-primary);
    }

    .checkbox-group input[type="checkbox"] {
      width: 16px;
      height: 16px;
      accent-color: var(--brand-primary);
      cursor: pointer;
    }

    .legend-bar {
      max-width: 1800px;
      margin: 12px auto 0;
      padding: 0 24px;
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      font-size: 12px;
      color: var(--text-secondary);
    }

    .legend-items {
      display: flex;
      flex-wrap: wrap;
      gap: 14px;
      align-items: center;
    }

    .legend-item {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      font-weight: 500;
      color: var(--text-primary);
    }

    .swatch {
      width: 16px;
      height: 10px;
      border-radius: 3px;
      display: inline-block;
    }

    .swatch-crit { background: var(--crit-accent); }
    .swatch-par { background: var(--par-accent); }
    .swatch-done { background: var(--done-text); }
    .swatch-prog { background: var(--prog-text); }
    .swatch-slack {
      background: repeating-linear-gradient(
        -45deg,
        #CBD5E1,
        #CBD5E1 3px,
        transparent 3px,
        transparent 6px
      );
      border: 1px solid #94A3B8;
    }

    main {
      max-width: 1800px;
      margin: 12px auto 28px;
      padding: 0 24px;
    }

    .gantt-shell {
      background: var(--bg-surface);
      border: 1px solid var(--border-subtle);
      border-radius: var(--radius-md);
      box-shadow: var(--shadow-card);
      overflow: hidden;
    }

    .gantt-scroll {
      position: relative;
      overflow: auto;
      max-height: 72vh;
    }

    .gantt-canvas {
      position: relative;
      width: max-content;
      min-width: 100%;
    }

    .gantt-header-row {
      position: sticky;
      top: 0;
      z-index: 30;
      display: flex;
      background: var(--bg-subtle);
      border-bottom: 2px solid var(--border-strong);
    }

    .gantt-left-head {
      position: sticky;
      left: 0;
      z-index: 40;
      width: var(--left-col-w);
      min-width: var(--left-col-w);
      background: var(--bg-subtle);
      border-right: 2px solid var(--border-strong);
      padding: 10px 14px;
      display: grid;
      grid-template-columns: 44px 96px 1fr 104px;
      gap: 8px;
      align-items: center;
      font-size: 11px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.04em;
      color: var(--text-secondary);
    }

    .timeline-head {
      position: relative;
      display: flex;
      flex-direction: column;
      background: var(--bg-subtle);
    }

    .phase-bands {
      display: flex;
      border-bottom: 1px solid var(--border-subtle);
      font-size: 11px;
      font-weight: 700;
      color: var(--text-primary);
    }

    .phase-band {
      padding: 5px 8px;
      border-right: 1px solid var(--border-strong);
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }
    .phase-band.m0 { background: #EDE9FE; color: #4C1D95; }
    .phase-band.m1 { background: #E0F2FE; color: #0C4A6E; }
    .phase-band.m2 { background: #DCFCE7; color: #14532D; }
    .phase-band.m3 { background: #FEF3C7; color: #78350F; }
    .phase-band.m4 { background: #FFE4E6; color: #881337; }

    .hour-ticks {
      position: relative;
      height: 24px;
      font-size: 11px;
      color: var(--text-secondary);
    }

    .hour-tick {
      position: absolute;
      top: 0;
      bottom: 0;
      border-left: 1px dashed var(--border-strong);
      padding: 4px 0 0 4px;
      white-space: nowrap;
    }

    .gantt-body {
      position: relative;
    }

    .arrows-layer {
      position: absolute;
      top: 0;
      left: var(--left-col-w);
      pointer-events: none;
      z-index: 15;
    }

    .gantt-row {
      display: flex;
      height: var(--row-h);
      border-bottom: 1px solid var(--border-subtle);
      background: var(--bg-surface);
      transition: opacity 140ms ease, background-color 140ms ease;
    }

    .gantt-row:nth-child(even) {
      background: #FCFBF8;
    }

    .gantt-row:hover {
      background: var(--brand-tint);
    }

    .gantt-row.is-dimmed {
      opacity: 0.24;
    }

    .gantt-row.is-selected {
      background: #E0F2FE;
      outline: 2px solid var(--brand-primary);
      outline-offset: -2px;
    }

    .gantt-row.is-blocker {
      background: #FFF1F2;
    }

    .gantt-row.is-dependent {
      background: #F0FDF4;
    }

    .row-left {
      position: sticky;
      left: 0;
      z-index: 20;
      width: var(--left-col-w);
      min-width: var(--left-col-w);
      background: inherit;
      border-right: 2px solid var(--border-strong);
      padding: 4px 12px;
      display: grid;
      grid-template-columns: 44px 96px 1fr 104px;
      gap: 8px;
      align-items: center;
    }

    .cpm-order {
      font-size: 12px;
      color: var(--text-secondary);
      font-weight: 600;
    }

    .id-cell {
      display: flex;
      flex-direction: column;
      gap: 2px;
    }

    .task-id-btn {
      background: none;
      border: none;
      padding: 0;
      margin: 0;
      text-align: left;
      font-weight: 700;
      font-size: 12px;
      color: var(--brand-primary);
      cursor: pointer;
      text-decoration: underline;
      text-decoration-color: transparent;
    }

    .task-id-btn:hover {
      text-decoration-color: var(--brand-primary);
    }

    .id-sub {
      font-size: 11px;
      color: var(--text-secondary);
    }

    .title-cell {
      min-width: 0;
      display: flex;
      flex-direction: column;
    }

    .title-btn {
      background: none;
      border: none;
      padding: 0;
      text-align: left;
      font-size: 12.5px;
      font-weight: 600;
      color: var(--text-primary);
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
      cursor: pointer;
    }

    .title-btn:hover {
      color: var(--brand-primary);
    }

    .meta-line {
      font-size: 11px;
      color: var(--text-secondary);
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .status-badge {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 4px;
      padding: 3px 8px;
      border-radius: var(--radius-pill);
      font-size: 11px;
      font-weight: 700;
      border: 1px solid transparent;
      white-space: nowrap;
    }

    .status-done {
      background: var(--done-bg);
      color: var(--done-text);
      border-color: var(--done-border);
    }

    .status-progress {
      background: var(--prog-bg);
      color: var(--prog-text);
      border-color: var(--prog-border);
    }

    .status-blocked {
      background: var(--block-bg);
      color: var(--block-text);
      border-color: var(--block-border);
    }

    .status-ready {
      background: var(--brand-tint);
      color: var(--brand-primary);
      border-color: #BFDBFE;
    }

    .row-track {
      position: relative;
      flex: 0 0 auto;
    }

    .grid-guide {
      position: absolute;
      top: 0;
      bottom: 0;
      border-left: 1px dashed #E2E8F0;
      pointer-events: none;
    }

    .grid-guide.gate {
      border-left: 1.5px solid #94A3B8;
    }

    .slack-bar {
      position: absolute;
      top: 14px;
      height: 16px;
      border-radius: 4px;
      border: 1px dashed #64748B;
      background: repeating-linear-gradient(
        -45deg,
        rgb(148 163 184 / 0.25),
        rgb(148 163 184 / 0.25) 4px,
        rgb(255 255 255 / 0.4) 4px,
        rgb(255 255 255 / 0.4) 8px
      );
      pointer-events: none;
    }

    .task-bar {
      position: absolute;
      top: 8px;
      height: 28px;
      border-radius: 6px;
      border: 1.5px solid transparent;
      padding: 0 7px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 4px;
      font-size: 11px;
      font-weight: 700;
      cursor: pointer;
      color: #FFFFFF;
      box-shadow: 0 1px 2px rgb(15 23 42 / 0.14);
      z-index: 20;
      overflow: hidden;
      white-space: nowrap;
    }

    .task-bar.bar-crit {
      background: var(--crit-accent);
      border-color: #881337;
    }

    .task-bar.bar-par {
      background: var(--par-accent);
      border-color: #075985;
    }

    .task-bar.bar-done {
      background: var(--done-text);
      border-color: #14532D;
    }

    .task-bar.bar-progress {
      background: #B45309;
      border-color: #78350F;
    }

    .task-bar:hover {
      filter: brightness(1.06);
      transform: translateY(-1px);
    }

    .arrow-path {
      fill: none;
      stroke: #94A3B8;
      stroke-width: 1.35;
      opacity: 0.65;
      transition: opacity 120ms ease, stroke-width 120ms ease;
    }

    .arrow-path.is-dimmed {
      opacity: 0.08;
    }

    .arrow-path.is-blocker {
      stroke: #BE123C;
      stroke-width: 2.3;
      opacity: 1;
    }

    .arrow-path.is-dependent {
      stroke: #0F3D5E;
      stroke-width: 2.3;
      opacity: 1;
    }

    .empty-state {
      padding: 36px 24px;
      text-align: center;
      color: var(--text-secondary);
    }

    dialog#issue-dialog {
      width: min(720px, calc(100vw - 32px));
      max-height: calc(100vh - 40px);
      border: 1px solid var(--border-subtle);
      border-radius: var(--radius-md);
      padding: 0;
      background: var(--bg-surface);
      color: var(--text-primary);
      box-shadow: var(--shadow-dialog);
      overscroll-behavior: contain;
    }

    dialog#issue-dialog::backdrop {
      background: rgb(15 23 42 / 0.55);
      backdrop-filter: blur(2px);
      overflow: hidden;
      overscroll-behavior: contain;
    }

    .dialog-header {
      padding: 18px 22px;
      border-bottom: 1px solid var(--border-subtle);
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 12px;
      background: var(--bg-subtle);
    }

    .dialog-title {
      margin: 0;
      font-size: 17px;
      font-weight: 700;
      color: var(--text-primary);
    }

    .dialog-close {
      min-width: 36px;
      min-height: 36px;
      border-radius: var(--radius-sm);
      border: 1px solid var(--border-strong);
      background: #FFFFFF;
      color: var(--text-primary);
      font-weight: 700;
      cursor: pointer;
    }

    .dialog-body {
      padding: 18px 22px;
      overflow-y: auto;
      display: grid;
      gap: 14px;
    }

    .dialog-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
      gap: 10px;
    }

    .detail-box {
      background: var(--bg-canvas);
      border: 1px solid var(--border-subtle);
      border-radius: var(--radius-sm);
      padding: 8px 10px;
    }

    .detail-box-label {
      font-size: 11px;
      font-weight: 700;
      text-transform: uppercase;
      color: var(--text-secondary);
    }

    .detail-box-val {
      margin-top: 2px;
      font-size: 13px;
      font-weight: 700;
      color: var(--text-primary);
    }

    .chip-list {
      display: flex;
      flex-wrap: wrap;
      gap: 6px;
      margin-top: 6px;
    }

    .dep-chip {
      display: inline-flex;
      align-items: center;
      gap: 4px;
      padding: 4px 10px;
      border-radius: var(--radius-pill);
      border: 1px solid var(--border-strong);
      background: var(--bg-surface);
      color: var(--brand-primary);
      font-size: 12px;
      font-weight: 700;
      cursor: pointer;
    }

    .dep-chip:hover {
      background: var(--brand-tint);
    }

    .dialog-footer {
      padding: 14px 22px;
      border-top: 1px solid var(--border-subtle);
      display: flex;
      flex-wrap: wrap;
      justify-content: space-between;
      align-items: center;
      gap: 10px;
      background: var(--bg-canvas);
    }

    @media (max-width: 900px) {
      :root {
        --left-col-w: 310px;
      }
      .gantt-left-head,
      .row-left {
        grid-template-columns: 36px 82px 1fr;
      }
      .status-col-hide {
        display: none;
      }
    }
  </style>
</head>
<body>
  <a class="skip-link" href="#main-content">Saltar al diagrama de Gantt</a>
  <div id="live-status" class="sr-only" aria-live="polite" aria-atomic="true"></div>

  <header class="page-header">
    <div class="header-inner">
      <div>
        <h1 class="brand-title">SYSELL Web v2.0 — Diagrama de Gantt &amp; Cadena de Bloqueos CPM</h1>
        <p class="brand-subtitle">
          69 issues sincronizadas entre Linear (SYS-2..SYS-70) y GitHub (#3..#71) · Horizonte crítico 94 h sobre 234 h totales (aceleración 2.49×)
        </p>
      </div>
      <div class="header-links">
        <a class="btn-link" href="ruta_critica_y_dependencias.md">Tabla CPM (.md)</a>
        <a class="btn-link" href="https://linear.app/sysell/project/sysell-web-v20-c80ace73ec76" target="_blank" rel="noopener noreferrer">Abrir Proyecto en Linear</a>
        <a class="btn-primary" href="https://github.com/jsondev999/proyecto-tienda-ropa/pull/72" target="_blank" rel="noopener noreferrer">Ver PR #72 en GitHub</a>
      </div>
    </div>
  </header>

  <section class="kpi-section" aria-label="Indicadores de la Ruta Crítica">
    <article class="kpi-card">
      <div class="kpi-label">Issues Totales CPM</div>
      <div class="kpi-value tabular" id="kpi-total">69</div>
      <div class="kpi-meta" id="kpi-critical-split">34 críticas (0h) · 35 paralelas</div>
    </article>
    <article class="kpi-card">
      <div class="kpi-label">Camino Crítico / Esfuerzo</div>
      <div class="kpi-value tabular" id="kpi-hours">94 h / 234 h</div>
      <div class="kpi-meta">Compresión paralela de 2.49×</div>
    </article>
    <article class="kpi-card">
      <div class="kpi-label">Progreso Actual</div>
      <div class="kpi-value tabular" id="kpi-progress">3 Done · 5 En curso</div>
      <div class="kpi-meta" id="kpi-todo">61 en Todo</div>
    </article>
    <article class="kpi-card">
      <div class="kpi-label">Estado de Bloqueos Hoy</div>
      <div class="kpi-value tabular" id="kpi-blockers">—</div>
      <div class="kpi-meta">Calculado en tiempo real según predecesoras Done</div>
    </article>
  </section>

  <nav class="filters-nav" aria-label="Filtros del diagrama Gantt">
    <div class="filters-panel">
      <div class="filter-group">
        <label for="filter-milestone">Milestone / Sprint</label>
        <select id="filter-milestone">
          <option value="ALL">Todos (M0–M4)</option>
          <option value="M0">M0 — Entry Gate (Sprint 0)</option>
          <option value="M1">M1 — Base &amp; Catálogo (Sprint 1)</option>
          <option value="M2">M2 — Inventario &amp; Kardex (Sprint 2)</option>
          <option value="M3">M3 — POS &amp; Tickets (Sprint 3)</option>
          <option value="M4">M4 — Offline, Web &amp; Cierre (Sprint 4)</option>
        </select>
      </div>

      <div class="filter-group">
        <label for="filter-cpm">Tipo CPM</label>
        <select id="filter-cpm">
          <option value="ALL">Todas las tareas</option>
          <option value="CRIT">Solo Ruta Crítica (Holgura 0h)</option>
          <option value="PAR">Solo Carriles Paralelos (Holgura &gt; 0h)</option>
        </select>
      </div>

      <div class="filter-group">
        <label for="filter-status">Estado / Bloqueo</label>
        <select id="filter-status">
          <option value="ALL">Todos los estados</option>
          <option value="DONE">Done (Completadas)</option>
          <option value="IN_PROGRESS">In Progress (En curso)</option>
          <option value="READY">Listas para iniciar (0 bloqueadores)</option>
          <option value="BLOCKED">Bloqueadas hoy (esperan Done)</option>
        </select>
      </div>

      <div class="filter-group">
        <label for="filter-assignee">Responsable</label>
        <select id="filter-assignee">
          <option value="ALL">Todo el equipo</option>
          <option value="Aron C.">Aron C. (Tech Lead)</option>
          <option value="Luis C.">Luis C. (UI/UX &amp; FE)</option>
          <option value="Giorgini D.">Giorgini D. (QA &amp; SM)</option>
          <option value="Johan M.">Johan M. (PO / PM)</option>
        </select>
      </div>

      <div class="filter-group search-group">
        <label for="filter-search">Buscar ID, SYS, #GH o texto</label>
        <input id="filter-search" type="search" placeholder="Ej: TSK-09.2, SYS-43, #44, POS..." />
      </div>

      <div class="filter-group" style="min-width: 120px;">
        <label for="filter-zoom">Escala (Zoom)</label>
        <select id="filter-zoom">
          <option value="10">Compacto</option>
          <option value="13" selected>Normal</option>
          <option value="18">Amplio</option>
        </select>
      </div>

      <label class="checkbox-group" for="toggle-arrows">
        <input id="toggle-arrows" type="checkbox" checked />
        <span>Mostrar flechas de bloqueo</span>
      </label>

      <button id="btn-reset" type="button" class="btn-secondary">Restablecer</button>
    </div>
  </nav>

  <div class="legend-bar">
    <div class="legend-items" aria-label="Leyenda visual">
      <span class="legend-item"><span class="swatch swatch-crit"></span> Ruta Crítica (0h holgura)</span>
      <span class="legend-item"><span class="swatch swatch-par"></span> Carril Paralelo (holgura &gt; 0h)</span>
      <span class="legend-item"><span class="swatch swatch-done"></span> Done</span>
      <span class="legend-item"><span class="swatch swatch-prog"></span> In Progress</span>
      <span class="legend-item"><span class="swatch swatch-slack"></span> Ventana de holgura (EF → LF)</span>
    </div>
    <div id="visible-counter" class="tabular">Mostrando 69 de 69 issues</div>
  </div>

  <main id="main-content">
    <section class="gantt-shell" aria-label="Cronograma Gantt CPM">
      <div class="gantt-scroll" id="gantt-scroll" tabindex="0">
        <div class="gantt-canvas" id="gantt-canvas">
          <div class="gantt-header-row" id="gantt-header-row">
            <div class="gantt-left-head">
              <span>#</span>
              <span>ID / Refs</span>
              <span>Tarea técnica y responsable</span>
              <span class="status-col-hide">Estado</span>
            </div>
            <div class="timeline-head" id="timeline-head"></div>
          </div>
          <div class="gantt-body" id="gantt-body">
            <svg class="arrows-layer" id="arrows-layer" aria-hidden="true"></svg>
            <div id="rows-container"></div>
          </div>
        </div>
      </div>
    </section>
  </main>

  <dialog id="issue-dialog" closedby="any" aria-labelledby="dialog-title">
    <div class="dialog-header">
      <div>
        <div id="dialog-eyebrow" class="tabular" style="font-size:12px;font-weight:700;color:var(--brand-primary);"></div>
        <h2 id="dialog-title" class="dialog-title"></h2>
      </div>
      <button id="dialog-close-btn" type="button" class="dialog-close" aria-label="Cerrar detalle de issue">✕</button>
    </div>
    <div class="dialog-body" id="dialog-body"></div>
    <div class="dialog-footer" id="dialog-footer"></div>
  </dialog>

  <script id="gantt-data" type="application/json">__GANTT_DATA_JSON__</script>
  <script>
    (function () {
      'use strict';

      const payload = JSON.parse(document.getElementById('gantt-data').textContent);
      const allIssues = payload.issues;
      const issueById = new Map(allIssues.map((it) => [it.id, it]));

      const state = {
        milestone: 'ALL',
        cpm: 'ALL',
        status: 'ALL',
        assignee: 'ALL',
        search: '',
        zoomPx: 13,
        showArrows: true,
        selectedId: null,
        hoveredId: null,
      };

      const elScroll = document.getElementById('gantt-scroll');
      const elTimelineHead = document.getElementById('timeline-head');
      const elRows = document.getElementById('rows-container');
      const elArrows = document.getElementById('arrows-layer');
      const elVisibleCounter = document.getElementById('visible-counter');
      const elLiveStatus = document.getElementById('live-status');
      const elDialog = document.getElementById('issue-dialog');

      const PHASES = [
        { code: 'M0', label: 'M0 Entry (Pre)', startPx: (m0W, px) => 0, widthPx: (m0W, px) => m0W, cls: 'm0' },
        { code: 'M1', label: 'M1 Base & Catálogo (0–25h)', startPx: (m0W, px) => m0W, widthPx: (m0W, px) => 25 * px, cls: 'm1' },
        { code: 'M2', label: 'M2 Inventario (25–43h)', startPx: (m0W, px) => m0W + 25 * px, widthPx: (m0W, px) => 18 * px, cls: 'm2' },
        { code: 'M3', label: 'M3 POS & Tickets (43–65h)', startPx: (m0W, px) => m0W + 43 * px, widthPx: (m0W, px) => 22 * px, cls: 'm3' },
        { code: 'M4', label: 'M4 Offline, Web & UAT (65–94h)', startPx: (m0W, px) => m0W + 65 * px, widthPx: (m0W, px) => 29 * px, cls: 'm4' },
      ];

      function initKpis() {
        const s = payload.summary;
        document.getElementById('kpi-total').textContent = String(s.total_issues);
        document.getElementById('kpi-critical-split').textContent =
          `${s.critical_count} críticas (0h) · ${s.parallel_count} paralelas`;
        document.getElementById('kpi-hours').textContent =
          `${s.critical_hours} h / ${s.total_effort_hours} h`;
        document.getElementById('kpi-progress').textContent =
          `${s.done_count} Done · ${s.in_progress_count} En curso`;
        document.getElementById('kpi-todo').textContent = `${s.todo_count} en Todo`;
        document.getElementById('kpi-blockers').textContent =
          `${s.blocked_now_count} bloqueadas · ${s.ready_now_count} listas`;
      }

      function computeMetrics(issue, m0W, hourPx) {
        if (issue.milestone_code === 'M0') {
          const isGateClose = issue.id === 'S0-04';
          const left = isGateClose ? Math.round(m0W * 0.52) : 6;
          const width = Math.max(36, Math.round(m0W * 0.42));
          return { left, width, slackLeft: left + width, slackWidth: 0 };
        }
        const left = m0W + issue.es * hourPx;
        const width = Math.max(18, (issue.ef - issue.es) * hourPx);
        const slackLeft = m0W + issue.ef * hourPx;
        const slackWidth = Math.max(0, (issue.lf - issue.ef) * hourPx);
        return { left, width, slackLeft, slackWidth };
      }

      function collectAncestors(rootId) {
        const visited = new Set();
        const queue = [...(issueById.get(rootId)?.blocked_by_ids || [])];
        while (queue.length > 0) {
          const cur = queue.shift();
          if (visited.has(cur)) continue;
          visited.add(cur);
          const item = issueById.get(cur);
          if (item) {
            for (const p of item.blocked_by_ids) queue.push(p);
          }
        }
        return visited;
      }

      function collectDescendants(rootId) {
        const visited = new Set();
        const queue = [...(issueById.get(rootId)?.blocks_ids || [])];
        while (queue.length > 0) {
          const cur = queue.shift();
          if (visited.has(cur)) continue;
          visited.add(cur);
          const item = issueById.get(cur);
          if (item) {
            for (const d of item.blocks_ids) queue.push(d);
          }
        }
        return visited;
      }

      function getFilteredIssues() {
        const term = state.search.trim().toLowerCase();
        return allIssues.filter((it) => {
          if (state.milestone !== 'ALL' && it.milestone_code !== state.milestone) return false;
          if (state.cpm === 'CRIT' && !it.critical_path) return false;
          if (state.cpm === 'PAR' && it.critical_path) return false;
          if (state.status === 'DONE' && it.status !== 'Done') return false;
          if (state.status === 'IN_PROGRESS' && it.status !== 'In Progress') return false;
          if (state.status === 'READY' && !it.ready_now) return false;
          if (state.status === 'BLOCKED' && !it.blocked_now) return false;
          if (state.assignee !== 'ALL' && !it.assignee.includes(state.assignee)) return false;
          if (term) {
            const hay = `${it.id} ${it.linear_id} #${it.github_issue} ${it.title} ${it.assignee}`.toLowerCase();
            if (!hay.includes(term)) return false;
          }
          return true;
        });
      }

      function statusBadgeInfo(it) {
        if (it.status === 'Done') return { text: 'Done ✓', cls: 'status-done' };
        if (it.status === 'In Progress') return { text: 'En curso', cls: 'status-progress' };
        if (it.blocked_now) {
          return { text: `Bloqueada (${it.pending_blockers.length})`, cls: 'status-blocked' };
        }
        return { text: 'Lista', cls: 'status-ready' };
      }

      function renderTimelineHead(m0W, hourPx, totalW) {
        elTimelineHead.textContent = '';
        elTimelineHead.style.width = `${totalW}px`;

        const bands = document.createElement('div');
        bands.className = 'phase-bands';
        for (const p of PHASES) {
          const band = document.createElement('div');
          band.className = `phase-band ${p.cls}`;
          band.style.width = `${p.widthPx(m0W, hourPx)}px`;
          band.textContent = p.label;
          bands.appendChild(band);
        }

        const ticks = document.createElement('div');
        ticks.className = 'hour-ticks tabular';
        ticks.style.width = `${totalW}px`;

        const m0Tick = document.createElement('div');
        m0Tick.className = 'hour-tick';
        m0Tick.style.left = '6px';
        m0Tick.textContent = 'M0';
        ticks.appendChild(m0Tick);

        for (let h = 0; h <= 94; h += 5) {
          const tick = document.createElement('div');
          tick.className = 'hour-tick';
          tick.style.left = `${m0W + h * hourPx}px`;
          tick.textContent = `${h}h`;
          ticks.appendChild(tick);
        }

        elTimelineHead.appendChild(bands);
        elTimelineHead.appendChild(ticks);
      }

      function renderGantt() {
        const hourPx = state.zoomPx;
        const m0W = Math.max(88, Math.round(hourPx * 7.5));
        const totalW = m0W + 96 * hourPx;
        document.documentElement.style.setProperty('--hour-px', `${hourPx}px`);
        document.documentElement.style.setProperty('--m0-w', `${m0W}px`);

        renderTimelineHead(m0W, hourPx, totalW);

        const filtered = getFilteredIssues();
        elVisibleCounter.textContent = `Mostrando ${filtered.length} de ${allIssues.length} issues`;
        elLiveStatus.textContent = `${filtered.length} issues visibles en el diagrama de Gantt.`;

        elRows.textContent = '';
        if (filtered.length === 0) {
          const empty = document.createElement('div');
          empty.className = 'empty-state';
          empty.textContent = 'Ninguna issue coincide con los filtros actuales. Usa "Restablecer" para ver las 69 tareas.';
          elRows.appendChild(empty);
          elArrows.textContent = '';
          return;
        }

        const rowRects = new Map();
        filtered.forEach((it, idx) => {
          const row = document.createElement('div');
          row.className = 'gantt-row';
          row.dataset.id = it.id;

          const left = document.createElement('div');
          left.className = 'row-left';

          const orderSpan = document.createElement('span');
          orderSpan.className = 'cpm-order tabular';
          orderSpan.textContent = `#${it.cpm_order}`;

          const idCell = document.createElement('div');
          idCell.className = 'id-cell tabular';

          const idBtn = document.createElement('button');
          idBtn.type = 'button';
          idBtn.className = 'task-id-btn';
          idBtn.textContent = it.id;
          idBtn.addEventListener('click', () => openIssueDialog(it.id));

          const idSub = document.createElement('span');
          idSub.className = 'id-sub';
          idSub.textContent = `${it.linear_id} · #${it.github_issue}`;

          idCell.appendChild(idBtn);
          idCell.appendChild(idSub);

          const titleCell = document.createElement('div');
          titleCell.className = 'title-cell';

          const titleBtn = document.createElement('button');
          titleBtn.type = 'button';
          titleBtn.className = 'title-btn';
          titleBtn.title = it.title;
          titleBtn.textContent = it.short_title;
          titleBtn.addEventListener('click', () => openIssueDialog(it.id));

          const metaLine = document.createElement('span');
          metaLine.className = 'meta-line tabular';
          metaLine.textContent =
            `${it.assignee} · ES ${it.es}h → EF ${it.ef}h · Holgura ${it.holgura_hours}h`;

          titleCell.appendChild(titleBtn);
          titleCell.appendChild(metaLine);

          const st = statusBadgeInfo(it);
          const badge = document.createElement('span');
          badge.className = `status-badge status-col-hide ${st.cls}`;
          badge.textContent = st.text;

          left.appendChild(orderSpan);
          left.appendChild(idCell);
          left.appendChild(titleCell);
          left.appendChild(badge);

          const track = document.createElement('div');
          track.className = 'row-track';
          track.style.width = `${totalW}px`;

          [0, 25, 43, 65, 94].forEach((gateH) => {
            const g = document.createElement('div');
            g.className = 'grid-guide gate';
            g.style.left = `${m0W + gateH * hourPx}px`;
            track.appendChild(g);
          });

          for (let h = 5; h < 94; h += 5) {
            if (h === 25 || h === 43 || h === 65) continue;
            const g = document.createElement('div');
            g.className = 'grid-guide';
            g.style.left = `${m0W + h * hourPx}px`;
            track.appendChild(g);
          }

          const metrics = computeMetrics(it, m0W, hourPx);
          rowRects.set(it.id, { idx, ...metrics });

          if (metrics.slackWidth > 2) {
            const slack = document.createElement('div');
            slack.className = 'slack-bar';
            slack.style.left = `${metrics.slackLeft}px`;
            slack.style.width = `${metrics.slackWidth}px`;
            slack.title = `Holgura permitida hasta LF=${it.lf}h (${it.holgura_hours}h)`;
            track.appendChild(slack);
          }

          const bar = document.createElement('button');
          bar.type = 'button';
          let barCls = it.critical_path ? 'bar-crit' : 'bar-par';
          if (it.status === 'Done') barCls = 'bar-done';
          else if (it.status === 'In Progress') barCls = 'bar-progress';
          bar.className = `task-bar ${barCls} tabular`;
          bar.style.left = `${metrics.left}px`;
          bar.style.width = `${metrics.width}px`;
          bar.setAttribute(
            'aria-label',
            `${it.id} (${it.linear_id}): ${it.short_title}. Bloqueada por ${it.blocked_by_ids.length} tareas.`
          );

          const barLabel = document.createElement('span');
          barLabel.textContent = metrics.width >= 68 ? `${it.id} (${it.estimate_hours}h)` : it.id;
          bar.appendChild(barLabel);

          bar.addEventListener('click', () => openIssueDialog(it.id));

          row.addEventListener('mouseenter', () => {
            state.hoveredId = it.id;
            applyChainHighlight();
          });
          row.addEventListener('mouseleave', () => {
            if (state.hoveredId === it.id) {
              state.hoveredId = null;
              applyChainHighlight();
            }
          });

          track.appendChild(bar);
          row.appendChild(left);
          row.appendChild(track);
          elRows.appendChild(row);
        });

        renderArrows(filtered, rowRects, totalW);
        applyChainHighlight();
      }

      function renderArrows(filtered, rowRects, totalW) {
        elArrows.textContent = '';
        const rowHeight = 44;
        const totalH = filtered.length * rowHeight;
        elArrows.setAttribute('width', String(totalW));
        elArrows.setAttribute('height', String(totalH));
        elArrows.setAttribute('viewBox', `0 0 ${totalW} ${totalH}`);
        elArrows.style.display = state.showArrows ? 'block' : 'none';
        if (!state.showArrows) return;

        const svgNs = 'http://www.w3.org/2000/svg';
        const defs = document.createElementNS(svgNs, 'defs');

        const makeMarker = (id, color) => {
          const marker = document.createElementNS(svgNs, 'marker');
          marker.setAttribute('id', id);
          marker.setAttribute('viewBox', '0 0 10 10');
          marker.setAttribute('refX', '8');
          marker.setAttribute('refY', '5');
          marker.setAttribute('markerWidth', '6');
          marker.setAttribute('markerHeight', '6');
          marker.setAttribute('orient', 'auto');
          const poly = document.createElementNS(svgNs, 'polygon');
          poly.setAttribute('points', '0 1, 9 5, 0 9');
          poly.setAttribute('fill', color);
          marker.appendChild(poly);
          return marker;
        };

        defs.appendChild(makeMarker('arrow-default', '#94A3B8'));
        defs.appendChild(makeMarker('arrow-blocker', '#BE123C'));
        defs.appendChild(makeMarker('arrow-dependent', '#0F3D5E'));
        elArrows.appendChild(defs);

        for (const it of filtered) {
          const dst = rowRects.get(it.id);
          if (!dst) continue;
          for (const depId of it.blocked_by_ids) {
            const src = rowRects.get(depId);
            if (!src) continue;
            const x1 = src.left + src.width;
            const y1 = src.idx * rowHeight + rowHeight / 2;
            const x2 = dst.left - 2;
            const y2 = dst.idx * rowHeight + rowHeight / 2;
            const midX = x2 > x1 + 10 ? x1 + (x2 - x1) / 2 : x1 + 8;

            const path = document.createElementNS(svgNs, 'path');
            const d =
              Math.abs(y1 - y2) < 2
                ? `M ${x1} ${y1} L ${x2} ${y2}`
                : `M ${x1} ${y1} L ${midX} ${y1} L ${midX} ${y2} L ${x2} ${y2}`;
            path.setAttribute('d', d);
            path.setAttribute('class', 'arrow-path');
            path.setAttribute('marker-end', 'url(#arrow-default)');
            path.dataset.src = depId;
            path.dataset.dst = it.id;
            elArrows.appendChild(path);
          }
        }
      }

      function applyChainHighlight() {
        const focusId = state.hoveredId || state.selectedId;
        const rows = elRows.querySelectorAll('.gantt-row');
        const paths = elArrows.querySelectorAll('.arrow-path');

        if (!focusId) {
          rows.forEach((r) => r.classList.remove('is-dimmed', 'is-selected', 'is-blocker', 'is-dependent'));
          paths.forEach((p) => {
            p.classList.remove('is-dimmed', 'is-blocker', 'is-dependent');
            p.setAttribute('marker-end', 'url(#arrow-default)');
          });
          return;
        }

        const blockers = collectAncestors(focusId);
        const dependents = collectDescendants(focusId);

        rows.forEach((r) => {
          const id = r.dataset.id;
          r.classList.remove('is-dimmed', 'is-selected', 'is-blocker', 'is-dependent');
          if (id === focusId) r.classList.add('is-selected');
          else if (blockers.has(id)) r.classList.add('is-blocker');
          else if (dependents.has(id)) r.classList.add('is-dependent');
          else r.classList.add('is-dimmed');
        });

        paths.forEach((p) => {
          const src = p.dataset.src;
          const dst = p.dataset.dst;
          p.classList.remove('is-dimmed', 'is-blocker', 'is-dependent');
          if (dst === focusId || (blockers.has(dst) && blockers.has(src))) {
            p.classList.add('is-blocker');
            p.setAttribute('marker-end', 'url(#arrow-blocker)');
          } else if (src === focusId || (dependents.has(src) && dependents.has(dst))) {
            p.classList.add('is-dependent');
            p.setAttribute('marker-end', 'url(#arrow-dependent)');
          } else {
            p.classList.add('is-dimmed');
            p.setAttribute('marker-end', 'url(#arrow-default)');
          }
        });
      }

      function appendDetailBox(parent, label, value) {
        const box = document.createElement('div');
        box.className = 'detail-box';
        const lbl = document.createElement('div');
        lbl.className = 'detail-box-label';
        lbl.textContent = label;
        const val = document.createElement('div');
        val.className = 'detail-box-val tabular';
        val.textContent = value;
        box.appendChild(lbl);
        box.appendChild(val);
        parent.appendChild(box);
      }

      function appendDepSection(parent, heading, ids, emptyLabel) {
        const wrap = document.createElement('div');
        const h = document.createElement('div');
        h.className = 'detail-box-label';
        h.textContent = heading;
        wrap.appendChild(h);

        if (ids.length === 0) {
          const empty = document.createElement('p');
          empty.style.margin = '4px 0 0';
          empty.style.color = 'var(--text-secondary)';
          empty.textContent = emptyLabel;
          wrap.appendChild(empty);
          parent.appendChild(wrap);
          return;
        }

        const list = document.createElement('div');
        list.className = 'chip-list';
        for (const depId of ids) {
          const dep = issueById.get(depId);
          if (!dep) continue;
          const btn = document.createElement('button');
          btn.type = 'button';
          btn.className = 'dep-chip tabular';
          btn.textContent = `${dep.id} · ${dep.linear_id} (${dep.status})`;
          btn.addEventListener('click', () => openIssueDialog(dep.id));
          list.appendChild(btn);
        }
        wrap.appendChild(list);
        parent.appendChild(wrap);
      }

      function openIssueDialog(issueId) {
        const it = issueById.get(issueId);
        if (!it) return;
        state.selectedId = issueId;
        applyChainHighlight();

        const targetRow = elRows.querySelector(`[data-id="${CSS.escape(issueId)}"]`);
        if (targetRow) targetRow.scrollIntoView({ block: 'nearest', behavior: 'smooth' });

        document.getElementById('dialog-eyebrow').textContent =
          `#${it.cpm_order} CPM · ${it.id} · ${it.linear_id} · GitHub #${it.github_issue} · ${it.milestone}`;
        document.getElementById('dialog-title').textContent = it.short_title;

        const body = document.getElementById('dialog-body');
        body.textContent = '';

        const grid = document.createElement('div');
        grid.className = 'dialog-grid';
        appendDetailBox(grid, 'Estado', it.blocked_now ? `Bloqueada (${it.status})` : it.status);
        appendDetailBox(grid, 'Responsable', it.assignee);
        appendDetailBox(grid, 'Estimación', `${it.estimate_hours} h (${it.priority})`);
        appendDetailBox(grid, 'Ventana CPM', `ES=${it.es}h EF=${it.ef}h | LS=${it.ls}h LF=${it.lf}h`);
        appendDetailBox(grid, 'Holgura / Crítica', `${it.holgura_hours} h · ${it.critical_path ? 'Ruta Crítica' : 'Paralela'}`);
        body.appendChild(grid);

        const dodBox = document.createElement('div');
        dodBox.className = 'detail-box';
        const dodLabel = document.createElement('div');
        dodLabel.className = 'detail-box-label';
        dodLabel.textContent = 'Definition of Done (DoD)';
        const dodVal = document.createElement('div');
        dodVal.style.marginTop = '4px';
        dodVal.textContent = it.dod || 'Sin descripción DoD registrada.';
        dodBox.appendChild(dodLabel);
        dodBox.appendChild(dodVal);
        body.appendChild(dodBox);

        appendDepSection(
          body,
          `Bloqueada por (Predecesoras — ${it.blocked_by_ids.length})`,
          it.blocked_by_ids,
          'Sin predecesoras: puede iniciar inmediatamente.'
        );
        appendDepSection(
          body,
          `Desbloquea a (Sucesoras — ${it.blocks_ids.length})`,
          it.blocks_ids,
          'Issue terminal de cierre.'
        );

        const footer = document.getElementById('dialog-footer');
        footer.textContent = '';

        const linksWrap = document.createElement('div');
        linksWrap.style.display = 'flex';
        linksWrap.style.gap = '8px';
        linksWrap.style.flexWrap = 'wrap';

        const aLinear = document.createElement('a');
        aLinear.className = 'btn-primary';
        aLinear.href = it.linear_url;
        aLinear.target = '_blank';
        aLinear.rel = 'noopener noreferrer';
        aLinear.textContent = `Abrir ${it.linear_id} en Linear`;

        const aGh = document.createElement('a');
        aGh.className = 'btn-link';
        aGh.href = it.github_url;
        aGh.target = '_blank';
        aGh.rel = 'noopener noreferrer';
        aGh.textContent = `Abrir #${it.github_issue} en GitHub`;

        linksWrap.appendChild(aLinear);
        linksWrap.appendChild(aGh);

        const btnCloseFoot = document.createElement('button');
        btnCloseFoot.type = 'button';
        btnCloseFoot.className = 'btn-secondary';
        btnCloseFoot.textContent = 'Cerrar';
        btnCloseFoot.addEventListener('click', () => elDialog.close());

        footer.appendChild(linksWrap);
        footer.appendChild(btnCloseFoot);

        if (!elDialog.open) elDialog.showModal();
      }

      document.getElementById('dialog-close-btn').addEventListener('click', () => elDialog.close());

      elDialog.addEventListener('close', () => {
        state.selectedId = null;
        applyChainHighlight();
      });

      // Fallback obligatorio Modern Web Guidance para light-dismiss en navegadores sin closedBy
      if (!('closedBy' in HTMLDialogElement.prototype)) {
        elDialog.addEventListener('click', (event) => {
          if (event.target !== elDialog) return;
          const rect = elDialog.getBoundingClientRect();
          const inside =
            rect.top <= event.clientY &&
            event.clientY <= rect.top + rect.height &&
            rect.left <= event.clientX &&
            event.clientX <= rect.left + rect.width;
          if (!inside) elDialog.close();
        });
      }

      document.getElementById('filter-milestone').addEventListener('change', (e) => {
        state.milestone = e.target.value;
        renderGantt();
      });
      document.getElementById('filter-cpm').addEventListener('change', (e) => {
        state.cpm = e.target.value;
        renderGantt();
      });
      document.getElementById('filter-status').addEventListener('change', (e) => {
        state.status = e.target.value;
        renderGantt();
      });
      document.getElementById('filter-assignee').addEventListener('change', (e) => {
        state.assignee = e.target.value;
        renderGantt();
      });
      document.getElementById('filter-search').addEventListener('input', (e) => {
        state.search = e.target.value;
        renderGantt();
      });
      document.getElementById('filter-zoom').addEventListener('change', (e) => {
        state.zoomPx = Number(e.target.value) || 13;
        renderGantt();
      });
      document.getElementById('toggle-arrows').addEventListener('change', (e) => {
        state.showArrows = e.target.checked;
        elArrows.style.display = state.showArrows ? 'block' : 'none';
      });
      document.getElementById('btn-reset').addEventListener('click', () => {
        state.milestone = 'ALL';
        state.cpm = 'ALL';
        state.status = 'ALL';
        state.assignee = 'ALL';
        state.search = '';
        state.zoomPx = 13;
        state.showArrows = true;
        state.selectedId = null;
        document.getElementById('filter-milestone').value = 'ALL';
        document.getElementById('filter-cpm').value = 'ALL';
        document.getElementById('filter-status').value = 'ALL';
        document.getElementById('filter-assignee').value = 'ALL';
        document.getElementById('filter-search').value = '';
        document.getElementById('filter-zoom').value = '13';
        document.getElementById('toggle-arrows').checked = true;
        renderGantt();
      });

      if (typeof ResizeObserver !== 'undefined') {
        const ro = new ResizeObserver(() => {
          if (state.showArrows) renderGantt();
        });
        ro.observe(elScroll);
      }

      initKpis();
      renderGantt();
    })();
  </script>
</body>
</html>
"""


def main() -> None:
    dataset = build_dataset()
    serialized = json.dumps(dataset, ensure_ascii=False).replace("</", "<\\/")
    html = HTML_TEMPLATE.replace("__GANTT_DATA_JSON__", serialized)
    OUTPUT_HTML.write_text(html, encoding="utf-8")
    print(
        f"Generado {OUTPUT_HTML.relative_to(ROOT)} con {dataset['summary']['total_issues']} issues "
        f"({dataset['summary']['blocked_now_count']} bloqueadas hoy, {dataset['summary']['ready_now_count']} listas)."
    )


if __name__ == "__main__":
    main()
