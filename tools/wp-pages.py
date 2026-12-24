#!/usr/bin/env python3
"""
Re-sync the three course pages on mahmoodzarif.com with the static
course-*.html source (run by CI, mode=wp-pages).

wp-install seeded the pages once; branding/design updates landed in the
static files afterwards. This tool rebuilds the seed from the CURRENT
files and pushes an update (wp_update_post) through a one-time tokened
runner on the host — same proven pattern as wp-plugins.

Flow:
  1. build seed from course-*.html (extract_course, shared with wp-install)
  2. upload mz-pages-{token}.php runner
  3. trigger it: updates/creates the pages, then self-deletes
  4. print "WP PAGES done: slug=updated, ..." for the run summary

Credentials: FTP_* only (same secrets as ftp-sync). No DB access needed —
everything happens inside WordPress itself.
"""
from __future__ import annotations

import base64
import importlib.util
import json
import re
import secrets
import tempfile
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent

# reuse helpers from the installer (same directory, no importable name)
_spec = importlib.util.spec_from_file_location(
    "wpi", str(Path(__file__).with_name("wp-install.py"))
)
wpi = importlib.util.module_from_spec(_spec)
_spec.loader.exec_module(wpi)

log, die, env = wpi.log, wpi.die, wpi.env
http_get, run_ftp, probe_base = wpi.http_get, wpi.run_ftp, wpi.probe_base
make_seed = wpi.make_seed


def pages_source(token: str, seed_b64: str) -> str:
    return f"""<?php
// One-time course-page updater — self-deletes after running.
if (!isset($_GET['t']) || !hash_equals('{token}', (string) $_GET['t'])) {{
    http_response_code(404);
    exit('not found');
}}
require dirname(__FILE__) . '/wp-load.php';

$seed = json_decode(base64_decode('{seed_b64}'), true);
$out = array();
if (is_array($seed)) {{
    foreach ($seed as $p) {{
        $existing = get_page_by_path($p['slug']);
        if ($existing) {{
            $id = wp_update_post(array(
                'ID'           => $existing->ID,
                'post_title'   => $p['title'],
                'post_content' => $p['content'],
            ));
            $out[$p['slug']] = is_wp_error($id) ? 'error: ' . $id->get_error_message() : 'updated';
        }} else {{
            $id = wp_insert_post(array(
                'post_type'    => 'page',
                'post_status'  => 'publish',
                'post_name'    => $p['slug'],
                'post_title'   => $p['title'],
                'post_content' => $p['content'],
            ));
            if ($id && !is_wp_error($id)) {{
                update_post_meta($id, '_mz_course', '1');
                $out[$p['slug']] = 'created';
            }} else {{
                $out[$p['slug']] = 'error';
            }}
        }}
    }}
}}
echo json_encode(array('ok' => true, 'pages' => $out), JSON_UNESCAPED_UNICODE);
@unlink(__FILE__);
exit;
"""


def main() -> None:
    if not env("FTP_HOST"):
        die("FTP_HOST environment variable is required")

    seed = make_seed()
    if not seed:
        die("empty seed — course-*.html missing?")
    log(f"seed pages: {[p['slug'] for p in seed]}")

    work = Path(tempfile.mkdtemp(prefix="mz-pages-"))
    payload = work / "payload"
    payload.mkdir()

    token = secrets.token_urlsafe(16)
    script_name = f"mz-pages-{token}.php"
    seed_b64 = base64.b64encode(
        json.dumps(seed, ensure_ascii=False).encode("utf-8")
    ).decode("ascii")
    (payload / script_name).write_text(
        pages_source(token, seed_b64), encoding="utf-8"
    )
    log(f"payload ready: script {script_name}")

    # --- upload (single file) ---
    run_ftp(["push", "--source", str(payload)], "push")

    # --- trigger ---
    base = probe_base()
    status, body = http_get(
        f"{base}/{script_name}?t={token}", timeout=180, attempts=3
    )
    text = body.decode("utf-8", "replace")
    log(f"updater response: HTTP {status} -> {text[:500]}")
    if '"ok":true' not in text:
        snippet = re.sub(r"\s+", " ", text)[:400]
        die(f"updater did not confirm success (HTTP {status}): {snippet}")

    pages: dict = {}
    try:
        start, end = text.find("{"), text.rfind("}")
        pages = json.loads(text[start:end + 1]).get("pages", {})
    except Exception:  # noqa: BLE001
        pass
    for slug in [p["slug"] for p in seed]:
        log(f"  {slug}: {pages.get(slug, 'unknown')}")
        if not str(pages.get(slug, "")).startswith(("updated", "created")):
            die(f"page {slug} not updated: {pages.get(slug)}")

    # --- remove stale runners from failed runs ---
    listing = run_ftp(["list"], "list")
    stale = sorted(set(re.findall(r"^\s+(\S*mz-pages\S*\.php)\s+\(", listing, re.M)))
    if script_name in stale:
        stale.remove(script_name)  # already self-deleted on success
    if stale:
        manifest = work / "cleanup.txt"
        manifest.write_text("\n".join(stale) + "\n", encoding="utf-8")
        run_ftp(["delete", "--manifest", str(manifest)], "delete")

    summary = ", ".join(f"{k}={v}" for k, v in pages.items()) or "no results"
    print(f"WP PAGES done: {summary}", flush=True)


if __name__ == "__main__":
    main()
