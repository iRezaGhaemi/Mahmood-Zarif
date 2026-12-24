#!/usr/bin/env python3
"""
Dump the live homepage HTML + theme_mod values from mahmoodzarif.com
(run by CI, mode=wp-dump) — ground truth for parity audits.

A one-time tokened runner on the host:
  1. reads the six mz_* theme_mods (post-filter values)
  2. fetches the rendered homepage via server-side loopback
  3. writes mz-dump-{token}.php — a viewer that prints the JSON once
     and DELETES ITSELF on first read
  4. self-deletes

The tool triggers the runner and prints "WP DUMP done: file=..." so the
operator can fetch the viewer URL directly. Same upload/trigger pattern
as wp-pages; scoped --only push (never walk the remote tree — it hangs
against this host).
"""
from __future__ import annotations

import importlib.util
import json
import re
import secrets
import tempfile
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent

_spec = importlib.util.spec_from_file_location(
    "wpi", str(Path(__file__).with_name("wp-install.py"))
)
wpi = importlib.util.module_from_spec(_spec)
_spec.loader.exec_module(wpi)

log, die, env = wpi.log, wpi.die, wpi.env
http_get, run_ftp, probe_base = wpi.http_get, wpi.run_ftp, wpi.probe_base

MODS = [
    "mz_telegram_url",
    "mz_telegram_handle",
    "mz_instagram_url",
    "mz_instagram_handle",
    "mz_email",
    "mz_hero_lead",
]


def dump_source(token: str, viewer: str) -> str:
    mods_js = ", ".join(f"'{m}'" for m in MODS)
    return f"""<?php
// One-time homepage dumper — writes a self-deleting viewer, then exits.
if (!isset($_GET['t']) || !hash_equals('{token}', (string) $_GET['t'])) {{
    http_response_code(404);
    exit('not found');
}}
require dirname(__FILE__) . '/wp-load.php';

$out = array('mods' => array());
foreach (array({mods_js}) as $k) {{
    $out['mods'][$k] = get_theme_mod($k);
}}
$r = wp_remote_get(home_url('/'), array('timeout' => 30, 'sslverify' => false));
if (is_wp_error($r)) {{
    $out['home_status'] = 'error: ' . $r->get_error_message();
    $out['home_html'] = '';
}} else {{
    $out['home_status'] = (string) wp_remote_retrieve_response_code($r);
    $out['home_html'] = wp_remote_retrieve_body($r);
}}
$data = json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$php = '<?php header("Content-Type: text/plain; charset=utf-8"); echo '
     . var_export($data, true)
     . '; @unlink(__FILE__);';
file_put_contents(dirname(__FILE__) . '/{viewer}', $php);
echo json_encode(array(
    'ok' => true,
    'file' => '{viewer}',
    'status' => $out['home_status'],
    'bytes' => strlen($out['home_html']),
));
@unlink(__FILE__);
exit;
"""


def main() -> None:
    if not env("FTP_HOST"):
        die("FTP_HOST environment variable is required")

    work = Path(tempfile.mkdtemp(prefix="mz-dump-"))
    payload = work / "payload"
    payload.mkdir()

    token = secrets.token_urlsafe(16)
    # runner keeps the name proven by earlier successful runs (mz-dump-*)
    runner_name = f"mz-dump-{token}.php"
    viewer = f"mz-view-{token}.php"
    (payload / runner_name).write_text(
        dump_source(token, viewer), encoding="utf-8"
    )
    log(f"payload ready: runner {runner_name}, viewer {viewer}")

    push_out = run_ftp(["push", "--source", str(payload), "--only", runner_name], "push")

    # --- verify the runner actually landed at the FTP web root ---
    _fs_spec = importlib.util.spec_from_file_location(
        "fs", str(Path(__file__).with_name("ftp-sync.py"))
    )
    fs = importlib.util.module_from_spec(_fs_spec)
    _fs_spec.loader.exec_module(fs)

    def root_names() -> list[str]:
        ftp = fs.conn.require()
        ftp.cwd(fs.conn.root)
        return [n.rstrip("/").rsplit("/", 1)[-1] for n in ftp.nlst()]

    try:
        names = root_names()
    except Exception as e:  # noqa: BLE001
        die(f"root nlst failed: {e}")
    mz_names = sorted(n for n in names if n.startswith("mz-"))
    log(f"ftp root={fs.conn.root!r} mz-* files: {mz_names}")
    if runner_name not in names:
        log("runner missing after normal push — retrying with --force")
        push_out2 = run_ftp(
            ["push", "--source", str(payload), "--only", runner_name, "--force"],
            "push-force",
        )
        try:
            names = root_names()
        except Exception as e:  # noqa: BLE001
            die(f"root nlst failed after force: {e}")
        if runner_name not in names:
            tail1 = " | ".join(push_out.strip().splitlines()[-3:])
            tail2 = " | ".join(push_out2.strip().splitlines()[-3:])
            die(f"push did not land even with force: {runner_name} missing "
                f"(root={fs.conn.root}, mz-*={sorted(n for n in names if n.startswith('mz-'))}) "
                f"|| normal: {tail1} || force: {tail2}")
        log("force push landed the runner")
    else:
        log("runner present at ftp root")

    base = probe_base()
    status, body = http_get(
        f"{base}/{runner_name}?t={token}", timeout=180, attempts=3
    )
    text = body.decode("utf-8", "replace")
    log(f"runner response: HTTP {status} -> {text[:300]}")
    if '"ok":true' not in text:
        snippet = re.sub(r"\s+", " ", text)[:400]
        die(f"runner did not confirm success (HTTP {status}): {snippet}")

    print(f"WP DUMP done: file={viewer} status-check-in-log", flush=True)
    print(f"  fetch: {base}/{viewer}", flush=True)


if __name__ == "__main__":
    main()
