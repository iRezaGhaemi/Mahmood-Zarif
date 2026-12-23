#!/usr/bin/env python3
"""
Install & activate WordPress plugins on mahmoodzarif.com (run by CI).

Flow:
  1. download plugin zips from wordpress.org (runner side)
  2. build a payload: zips + custom mahmood-sms plugin + one-time
     mz-activate script (unpacks zips on the host with ZipArchive,
     activates everything, cleans up, self-deletes)
  3. upload over FTP (small payload — a few files, not thousands)
  4. trigger the script, verify the mahmood-sms REST status route
  5. print "WP PLUGINS done: ..." for the run summary

Credentials: FTP_* only (same secrets as ftp-sync). No DB access needed —
activation happens inside WordPress itself.
"""
from __future__ import annotations

import importlib.util
import json
import re
import secrets
import shutil
import sys
import tempfile
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent

# wordpress.org slug -> plugin folder (both are the same)
PLUGINS = ["updraftplus", "wordfence", "wordpress-seo"]
CUSTOM_PLUGIN = "mahmood-sms"

# reuse helpers from the installer (same directory, no importable name)
_spec = importlib.util.spec_from_file_location("wpi", str(Path(__file__).with_name("wp-install.py")))
wpi = importlib.util.module_from_spec(_spec)
_spec.loader.exec_module(wpi)

log, die, env = wpi.log, wpi.die, wpi.env
http_get, download, run_ftp = wpi.http_get, wpi.download, wpi.run_ftp
probe_base = wpi.probe_base


def activate_source(token: str, slugs: list[str]) -> str:
    slugs_php = ", ".join("'%s'" % s for s in slugs)
    all_php = ", ".join("'%s'" % s for s in slugs + [CUSTOM_PLUGIN])
    return f"""<?php
// One-time plugin unpacker/activator — self-deletes after running.
if (!isset($_GET['t']) || !hash_equals('{token}', (string) $_GET['t'])) {{
    http_response_code(404);
    exit('not found');
}}
require dirname(__FILE__) . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';

function mz_rrmdir($dir) {{
    if (!is_dir($dir)) {{
        return;
    }}
    foreach (array_diff(scandir($dir), array('.', '..')) as $item) {{
        $path = $dir . '/' . $item;
        if (is_dir($path)) {{
            mz_rrmdir($path);
        }} else {{
            @unlink($path);
        }}
    }}
    @rmdir($dir);
}}

function mz_find_main($dir) {{
    if (!is_dir($dir)) {{
        return null;
    }}
    foreach (glob($dir . '/*.php') as $file) {{
        $head = @file_get_contents($file, false, null, 0, 4096);
        if ($head !== false && strpos($head, 'Plugin Name:') !== false) {{
            return $file;
        }}
    }}
    return null;
}}

$results = array();
$dl = dirname(__FILE__) . '/_mz_dl';
$unpack = WP_PLUGIN_DIR . '/_mz_unpack';

// 1) unpack zips (wordpress.org zips may contain a top folder or be flat)
foreach (array({slugs_php}) as $slug) {{
    $zip_path = $dl . '/' . $slug . '.zip';
    $target = WP_PLUGIN_DIR . '/' . $slug;
    if (is_dir($target)) {{
        $results[$slug] = 'files-present';
        continue;
    }}
    if (!file_exists($zip_path)) {{
        $results[$slug] = 'zip-missing';
        continue;
    }}
    if (!class_exists('ZipArchive')) {{
        $results[$slug] = 'zip-extension-missing';
        continue;
    }}
    mz_rrmdir($unpack);
    $zip = new ZipArchive();
    if ($zip->open($zip_path) !== true) {{
        $results[$slug] = 'zip-open-failed';
        continue;
    }}
    $ok = $zip->extractTo($unpack);
    $zip->close();
    if (!$ok || !is_dir($unpack)) {{
        $results[$slug] = 'extract-failed';
        continue;
    }}
    if (is_dir($unpack . '/' . $slug)) {{
        rename($unpack . '/' . $slug, $target);
        mz_rrmdir($unpack);
    }} else {{
        $entries = array_diff(scandir($unpack), array('.', '..'));
        $dirs = array();
        $files = array();
        foreach ($entries as $e) {{
            if (is_dir($unpack . '/' . $e)) {{
                $dirs[] = $e;
            }} else {{
                $files[] = $e;
            }}
        }}
        if (count($dirs) === 1 && count($files) === 0) {{
            rename($unpack . '/' . $dirs[0], $target);
            mz_rrmdir($unpack);
        }} else {{
            mkdir($target);
            foreach ($entries as $e) {{
                rename($unpack . '/' . $e, $target . '/' . $e);
            }}
            mz_rrmdir($unpack);
        }}
    }}
    @unlink($zip_path);
    $results[$slug] = 'unpacked';
}}

// 2) activate everything (idempotent)
foreach (array({all_php}) as $slug) {{
    $main = mz_find_main(WP_PLUGIN_DIR . '/' . $slug);
    if (!$main) {{
        $results[$slug] = (isset($results[$slug]) ? $results[$slug] . ' / ' : '') . 'main-file-not-found';
        continue;
    }}
    $rel = plugin_basename($main);
    if (is_plugin_active($rel)) {{
        $results[$slug] = 'already-active';
        continue;
    }}
    $err = activate_plugin($rel);
    if (is_wp_error($err)) {{
        $results[$slug] = 'activate-failed: ' . $err->get_error_message();
    }} else {{
        $results[$slug] = 'activated';
    }}
}}

// 3) cleanup payload leftovers
mz_rrmdir($dl);

echo json_encode(array('ok' => true, 'results' => $results), JSON_UNESCAPED_UNICODE);
@unlink(__FILE__);
exit;
"""


def main() -> None:
    if not env("FTP_HOST"):
        die("FTP_HOST environment variable is required")

    work = Path(tempfile.mkdtemp(prefix="mz-plg-"))
    log(f"workdir: {work}")
    base = probe_base()

    # --- download plugin zips (runner side) ---
    dl = work / "_dl"
    dl.mkdir()
    for slug in PLUGINS:
        download(
            f"https://downloads.wordpress.org/plugin/{slug}.latest-stable.zip",
            dl / f"{slug}.zip",
            timeout=300,
        )

    # --- payload ---
    payload = work / "payload"
    (payload / "_mz_dl").mkdir(parents=True)
    for slug in PLUGINS:
        shutil.move(str(dl / f"{slug}.zip"), str(payload / "_mz_dl" / f"{slug}.zip"))

    # custom plugin (also synced by the normal push; included here so a
    # fresh host gets everything in one shot)
    custom_src = ROOT / "wp-content" / "plugins" / CUSTOM_PLUGIN
    if not (custom_src / f"{CUSTOM_PLUGIN}.php").is_file():
        die(f"custom plugin not found: {custom_src}")
    custom_dst = payload / "wp-content" / "plugins" / CUSTOM_PLUGIN
    custom_dst.parent.mkdir(parents=True, exist_ok=True)
    if custom_dst.exists():
        shutil.rmtree(custom_dst)
    shutil.copytree(custom_src, custom_dst)

    token = secrets.token_urlsafe(16)
    script_name = f"mz-activate-{token}.php"
    (payload / script_name).write_text(
        activate_source(token, PLUGINS), encoding="utf-8"
    )
    log(f"payload ready: {len(list(payload.rglob('*')))} entries, script {script_name}")

    # --- upload (a handful of files) ---
    run_ftp(["push", "--source", str(payload)], "push")

    # --- trigger ---
    status, body = http_get(
        f"{base}/{script_name}?t={token}", timeout=180, attempts=3
    )
    text = body.decode("utf-8", "replace")
    log(f"activator response: HTTP {status} -> {text[:500]}")
    if '"ok":true' not in text:
        snippet = re.sub(r"\s+", " ", text)[:400]
        die(f"activator did not confirm success (HTTP {status}): {snippet}")

    results = {}
    try:
        start, end = text.find("{"), text.rfind("}")
        results = json.loads(text[start:end + 1]).get("results", {})
    except Exception:  # noqa: BLE001
        pass
    for slug in PLUGINS + [CUSTOM_PLUGIN]:
        log(f"  {slug}: {results.get(slug, 'unknown')}")

    # --- verify the custom plugin is live via REST ---
    v_status, v_body = http_get(
        f"{base}/wp-json/mahmood-sms/v1/status", timeout=60, attempts=3
    )
    v_text = v_body.decode("utf-8", "replace")
    if v_status != 200 or '"ok":true' not in v_text:
        die(f"mahmood-sms REST status check failed (HTTP {v_status}): {v_text[:200]}")
    log("mahmood-sms REST status OK")

    # --- remove stale activator scripts from failed runs ---
    listing = run_ftp(["list"], "list")
    stale = sorted(set(re.findall(r"^\s+(\S*mz-activate\S*\.php)\s+\(", listing, re.M)))
    if script_name in stale:
        stale.remove(script_name)  # already self-deleted on success
    if stale:
        manifest = work / "cleanup.txt"
        manifest.write_text("\n".join(stale) + "\n", encoding="utf-8")
        run_ftp(["delete", "--manifest", str(manifest)], "delete")

    summary = ", ".join(f"{k}={v}" for k, v in results.items()) or "no results"
    print(f"WP PLUGINS done: {summary}", flush=True)


if __name__ == "__main__":
    main()
