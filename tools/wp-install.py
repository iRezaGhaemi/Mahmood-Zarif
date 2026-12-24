#!/usr/bin/env python3
"""
One-time WordPress installer for mahmoodzarif.com (run by GitHub Actions).

Flow:
  1. download WordPress core + Persian (fa) language pack
  2. build a payload: core + custom theme + wp-config.php + .htaccess
     + a one-time installer script + seeded course pages
  3. upload the payload over FTP (tools/ftp-sync.py push --source)
  4. trigger the installer over HTTPS, verify wp-login.php
  5. delete the installer + the old static site files (manifest)
  6. verify the homepage now serves the theme (RTL/fa)
  7. write admin credentials to MZ_CREDS_OUT (uploaded as a CI artifact)

Credentials come ONLY from environment variables (never from the repo):
  DB_NAME, DB_USER, DB_PASS        required
  DB_HOST                          default: localhost
  FTP_HOST, FTP_USER, FTP_PASSWORD required (shared with ftp-sync)
  MZ_CREDS_OUT                    where to write the credentials file

The admin password is NEVER printed to the log (public repo) — it only
goes to the credentials artifact.
"""
from __future__ import annotations

import base64
import json
import os
import re
import secrets
import shutil
import subprocess
import sys
import tarfile
import tempfile
import time
import urllib.error
import urllib.request
import zipfile
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
FTP_SYNC = ROOT / "tools" / "ftp-sync.py"
SITE_SLUG = "mahmood"
ADMIN_USER = "mahmood"
ADMIN_EMAIL = "admin@mahmoodzarif.com"
BLOG_TITLE = "استاد محمود ظریف"
BLOG_DESC = "استراتژیست و متخصص بازارهای مالی | فارکس و XAU/USD"
COURSES = ("course-basics", "course-gold", "course-mentor")
# WordPress locale for Persian (language packs ship as fa_IR, not fa)
FA_LOCALE = "fa_IR"

# old static site files that must disappear when WordPress takes over
STATIC_CLEANUP = [
    "index.html",
    "course-basics.html",
    "course-gold.html",
    "course-mentor.html",
    "css",
    "js",
    "assets",
    "api",
]

HTACCESS = """# BEGIN WordPress
<IfModule mod_rewrite.c>
RewriteEngine On
RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]
RewriteBase /
RewriteRule ^index\\.php$ - [L]
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule . /index.php [L]
</IfModule>
# END WordPress
"""


def log(msg: str) -> None:
    print(f"WP: {msg}", flush=True)


def die(msg: str) -> None:
    print(f"WP INSTALL failed: {msg}", flush=True)
    raise SystemExit(1)


def env(name: str, default: str = "") -> str:
    return (os.environ.get(name, "") or default).strip()


BROWSER_UA = (
    "Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 "
    "(KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36"
)


def http_get(url: str, timeout: int = 60, attempts: int = 4,
             fatal: bool = True) -> tuple[int, bytes]:
    last: Exception | None = None
    req = urllib.request.Request(url, headers={
        "User-Agent": BROWSER_UA,
        "Accept": "text/html,application/xhtml+xml,application/json;q=0.9,*/*;q=0.8",
        "Accept-Language": "fa,en;q=0.9",
    })
    for i in range(attempts):
        try:
            with urllib.request.urlopen(req, timeout=timeout) as resp:
                return resp.status, resp.read()
        except urllib.error.HTTPError as e:
            return e.code, e.read()
        except Exception as e:  # noqa: BLE001 — network retries
            last = e
            time.sleep(3 * (i + 1))
    if fatal:
        die(f"HTTP request failed: {url} ({last})")
    return 0, b""


def download(url: str, dest: Path, timeout: int = 300, fatal: bool = True) -> bool:
    log(f"downloading {url}")
    last: Exception | None = None
    for i in range(3):
        try:
            with urllib.request.urlopen(url, timeout=timeout) as resp, dest.open("wb") as out:
                shutil.copyfileobj(resp, out)
            log(f"  -> {dest.name} ({dest.stat().st_size:,} bytes)")
            return True
        except Exception as e:  # noqa: BLE001
            last = e
            time.sleep(5 * (i + 1))
    if fatal:
        die(f"download failed: {url} ({last})")
    log(f"  ! download failed (non-fatal): {url} ({last})")
    return False


def probe_base() -> str:
    """Reachability probe: prefer https, fall back to http."""
    for scheme in ("https", "http"):
        url = f"{scheme}://mahmoodzarif.com/"
        try:
            with urllib.request.urlopen(url, timeout=20) as resp:
                resp.read(256)
            log(f"site reachable over {scheme}")
            return f"{scheme}://mahmoodzarif.com"
        except urllib.error.HTTPError:
            log(f"site reachable over {scheme} (HTTP error status is still reachable)")
            return f"{scheme}://mahmoodzarif.com"
        except Exception as e:  # noqa: BLE001
            log(f"{scheme} probe failed: {e}")
    die("cannot reach mahmoodzarif.com over http or https from the runner")
    raise AssertionError


def wp_version() -> str:
    status, body = http_get("https://api.wordpress.org/core/version-check/1.7/", timeout=30)
    if status != 200:
        die(f"version-check API returned {status}")
    try:
        data = json.loads(body)
        return str(data["offers"][0]["version"])
    except Exception as e:  # noqa: BLE001
        die(f"cannot parse version-check response: {e}")
    raise AssertionError


def php_escape(value: str) -> str:
    return value.replace("\\", "\\\\").replace("'", "\\'")


# ---------------------------------------------------------------------------
# offline builders (unit-testable without network)
# ---------------------------------------------------------------------------

def fa_package_url(version: str) -> str:
    """Ask the WP translations API for the Persian (fa_IR) package URL."""
    status, body = http_get(
        f"https://api.wordpress.org/translations/core/1.0/?version={version}",
        timeout=30, attempts=2, fatal=False,
    )
    if status != 200 or not body:
        return ""
    try:
        data = json.loads(body)
        for entry in data.get("translations", []):
            if entry.get("language") == FA_LOCALE and entry.get("package"):
                return str(entry["package"])
    except Exception:  # noqa: BLE001
        return ""
    return ""


def config_source(db_host: str, db_name: str, db_user: str, db_pass: str) -> str:
    salts = "\n".join(
        f"define('{key}', '{secrets.token_urlsafe(48)}');"
        for key in (
            "AUTH_KEY", "SECURE_AUTH_KEY", "LOGGED_IN_KEY", "NONCE_KEY",
            "AUTH_SALT", "SECURE_AUTH_SALT", "LOGGED_IN_SALT", "NONCE_SALT",
        )
    )
    return f"""<?php
define('DB_NAME', '{php_escape(db_name)}');
define('DB_USER', '{php_escape(db_user)}');
define('DB_PASSWORD', '{php_escape(db_pass)}');
define('DB_HOST', '{php_escape(db_host)}');
define('DB_CHARSET', 'utf8mb4');
define('DB_COLLATE', '');

{salts}

$table_prefix = 'wp_';

define('WP_DEBUG', false);
define('FS_METHOD', 'direct');
define('WP_AUTO_UPDATE_CORE', 'minor');

if (!defined('ABSPATH')) {{
    define('ABSPATH', __DIR__ . '/');
}}
require_once ABSPATH . 'wp-settings.php';
"""


def extract_course(file_name: str, slug: str) -> dict:
    """Extract <main> content from a static course page as WP page seed."""
    html = (ROOT / file_name).read_text(encoding="utf-8")
    m = re.search(r"<main[^>]*>(.*)</main>", html, re.S)
    if not m:
        die(f"<main> block not found in {file_name}")
    content = m.group(1).strip()
    t = re.search(r"<title>(.*?)\s*\|\s*استاد محمود ظریف</title>", html)
    title = t.group(1).strip() if t else slug
    # links back to the (soon removed) static home -> site root
    content = content.replace('href="index.html#', 'href="/#')
    content = content.replace('href="index.html"', 'href="/"')
    # asset URLs must be root-relative: pages live at /{slug}/
    content = content.replace('="assets/', '="/wp-content/themes/%s/assets/' % SITE_SLUG)
    return {"slug": slug, "title": title, "content": content}


def make_seed() -> list[dict]:
    return [extract_course(f"{slug}.html", slug) for slug in COURSES]


def installer_source(token: str, admin_password: str, seed_b64: str) -> str:
    return f"""<?php
// One-time WordPress installer — self-deletes after running.
if (!isset($_GET['t']) || !hash_equals('{token}', (string) $_GET['t'])) {{
    http_response_code(404);
    exit('not found');
}}
define('WP_INSTALLING', true);
require dirname(__FILE__) . '/wp-load.php';

$already = is_blog_installed();
if (!$already) {{
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    wp_install('{BLOG_TITLE}', '{ADMIN_USER}', '{ADMIN_EMAIL}', true, '', '{admin_password}', '{FA_LOCALE}');
}}

// Always align the admin password with this run's generated password so
// the credentials artifact is valid even on re-runs (already installed).
$mz_user = get_user_by('login', '{ADMIN_USER}');
if ($mz_user) {{
    wp_set_password('{admin_password}', $mz_user->ID);
}}

switch_theme('{SITE_SLUG}');
update_option('WPLANG', '{FA_LOCALE}');
update_option('timezone_string', 'Asia/Tehran');
update_option('permalink_structure', '/%postname%/');
update_option('blogdescription', '{BLOG_DESC}');
update_option('blog_public', 1);
flush_rewrite_rules();

$seed = json_decode(base64_decode('{seed_b64}'), true);
$created = 0;
if (is_array($seed)) {{
    foreach ($seed as $p) {{
        if (get_page_by_path($p['slug'])) {{
            continue;
        }}
        $id = wp_insert_post(array(
            'post_type'    => 'page',
            'post_status'  => 'publish',
            'post_name'    => $p['slug'],
            'post_title'   => $p['title'],
            'post_content' => $p['content'],
        ));
        if ($id && !is_wp_error($id)) {{
            update_post_meta($id, '_mz_course', '1');
            $created++;
        }}
    }}
}}

echo json_encode(array(
    'ok'      => true,
    'already' => $already,
    'url'     => home_url('/'),
    'pages'   => $created,
    'theme'   => get_option('stylesheet'),
    'locale'  => get_locale(),
));
@unlink(__FILE__);
exit;
"""


def write_installer(payload: Path, seed: list[dict]) -> tuple[str, str]:
    token = secrets.token_urlsafe(16)
    admin_password = secrets.token_urlsafe(16)
    seed_b64 = base64.b64encode(
        json.dumps(seed, ensure_ascii=False).encode("utf-8")
    ).decode("ascii")
    name = f"mz-install-{token}.php"
    (payload / name).write_text(
        installer_source(token, admin_password, seed_b64), encoding="utf-8"
    )
    log(f"installer built: {name}, seed pages: {len(seed)}")
    return name, admin_password


# ---------------------------------------------------------------------------
# payload assembly
# ---------------------------------------------------------------------------

def build_payload(work: Path, version: str) -> tuple[Path, str, str, list[dict]]:
    payload = work / "payload"
    payload.mkdir(parents=True, exist_ok=True)

    # --- WordPress core ---
    tarball = work / "wordpress.tar.gz"
    download("https://wordpress.org/latest.tar.gz", tarball)
    try:
        with tarfile.open(tarball) as tf:
            try:
                tf.extractall(work, filter="data")
            except TypeError:
                tf.extractall(work)
    except Exception as e:  # noqa: BLE001
        die(f"cannot extract WordPress tarball: {e}")
    core = work / "wordpress"
    if not (core / "wp-load.php").is_file():
        die("wordpress/ dir missing wp-load.php after extraction")
    for item in core.iterdir():
        shutil.move(str(item), str(payload / item.name))

    # --- Persian language pack (locale fa_IR; path segment is 'translation') ---
    fa_zip = work / "fa.zip"
    fa_urls = [u for u in (
        fa_package_url(version),
        f"https://downloads.wordpress.org/translation/core/{version}/{FA_LOCALE}.zip",
        f"https://downloads.wordpress.org/translation/core/latest/{FA_LOCALE}.zip",
    ) if u]
    ok = False
    for url in fa_urls:
        if download(url, fa_zip, timeout=120, fatal=False):
            ok = True
            break
    if not ok:
        die(f"Persian language pack download failed ({len(fa_urls)} URLs tried)")
    lang_dir = payload / "wp-content" / "languages"
    lang_dir.mkdir(parents=True, exist_ok=True)
    with zipfile.ZipFile(fa_zip) as zf:
        for member in zf.namelist():
            if member.endswith("/"):
                continue
            parts = member.split("/")
            if "languages" in parts:
                rel = "/".join(parts[parts.index("languages") + 1:])
            elif len(parts) > 1:
                rel = parts[-1]  # unexpected nesting -> flatten
            else:
                rel = parts[0]
            target = lang_dir / rel
            target.parent.mkdir(parents=True, exist_ok=True)
            with zf.open(member) as src, target.open("wb") as out:
                shutil.copyfileobj(src, out)
    log(f"Persian pack: {len(list(lang_dir.glob('*.mo')))} .mo files")

    # --- custom theme ---
    theme_src = ROOT / "wp-content" / "themes" / SITE_SLUG
    if not (theme_src / "style.css").is_file():
        die(f"theme not found at {theme_src}")
    theme_dst = payload / "wp-content" / "themes" / SITE_SLUG
    if theme_dst.exists():
        shutil.rmtree(theme_dst)
    shutil.copytree(theme_src, theme_dst)
    log(f"theme copied ({sum(1 for p in theme_dst.rglob('*') if p.is_file())} files)")

    # --- wp-config.php / .htaccess / installer ---
    db_host = env("DB_HOST", "localhost")
    db_name = env("DB_NAME")
    db_user = env("DB_USER")
    db_pass = env("DB_PASS")
    if not (db_name and db_user):
        die("DB_NAME / DB_USER environment variables are required")
    (payload / "wp-config.php").write_text(
        config_source(db_host, db_name, db_user, db_pass), encoding="utf-8"
    )
    (payload / ".htaccess").write_text(HTACCESS, encoding="utf-8")

    seed = make_seed()
    installer_name, admin_password = write_installer(payload, seed)
    return payload, installer_name, admin_password, seed


def run_ftp(args: list[str], label: str) -> str:
    log(f"ftp-sync {' '.join(args)}")
    proc = subprocess.run(
        [sys.executable, str(FTP_SYNC)] + args,
        cwd=str(ROOT),
        capture_output=True,
        text=True,
    )
    sys.stdout.write(proc.stdout)
    sys.stderr.write(proc.stderr)
    if proc.returncode != 0:
        die(f"ftp-sync {label} exited with {proc.returncode}")
    return proc.stdout


def main() -> None:
    # fail fast on missing secrets (before any download)
    if not (env("DB_NAME") and env("DB_USER")):
        die("DB_NAME / DB_USER environment variables are required — set the DB secrets first")
    if not env("FTP_HOST"):
        die("FTP_HOST environment variable is required")

    work = Path(tempfile.mkdtemp(prefix="mz-wp-"))
    log(f"workdir: {work}")

    base = probe_base()
    version = wp_version()
    log(f"WordPress {version}")

    payload, installer_name, admin_password, seed = build_payload(work, version)

    # upload everything (core + theme + config + installer)
    run_ftp(["push", "--source", str(payload)], "push")

    # trigger the installer
    token = installer_name[len("mz-install-"):-len(".php")]
    trigger = f"{base}/{installer_name}?t={token}"
    status, body = http_get(trigger, timeout=120, attempts=3)
    text = body.decode("utf-8", "replace")
    log(f"installer response: HTTP {status} -> {text[:300]}")
    if '"ok":true' not in text:
        snippet = re.sub(r"\s+", " ", text)[:400]
        die(f"installer did not confirm success (HTTP {status}): {snippet}")

    # diagnostics: what does the homepage serve right now?
    h_status, h_body = http_get(f"{base}/", timeout=60, attempts=2)
    h_text = h_body.decode("utf-8", "replace")
    if "wp-content/themes/" in h_text:
        log(f"homepage: HTTP {h_status} -> custom theme (WordPress serving)")
    elif "<title>" in h_text and "wp-content" not in h_text:
        log(f"homepage: HTTP {h_status} -> old static site still in place")
    else:
        h_snip = re.sub(r"\s+", " ", h_text)[:200]
        log(f"homepage: HTTP {h_status} -> {h_snip}")

    # sanity: wp-login.php alive + Persian (retry — 507 can be transient
    # resource pressure on shared hosting; include body on final failure)
    login_status, login_body = 0, b""
    for attempt in range(3):
        login_status, login_body = http_get(
            f"{base}/wp-login.php", timeout=60, attempts=2, fatal=False
        )
        login_text = login_body.decode("utf-8", "replace")
        if login_status == 200 and "wp-submit" in login_text:
            break
        log(f"wp-login attempt {attempt + 1}: HTTP {login_status}")
        time.sleep(15)
    waf_markers = (
        "web application firewall", "access denied", "has been blocked",
        "proxy or vpn", "your location",
    )
    blocked_by_waf = any(m in login_text.lower() for m in waf_markers)
    if blocked_by_waf:
        # Their WAF blocks datacenter IPs on login paths — the runner's
        # AWS range is flagged. Residential IPs (the owner's browser) are
        # normally allowed, so this is a warning, not a failure.
        print(
            "::notice::wp-login.php is WAF-blocked from runner IPs "
            "(expected) — install itself succeeded; verify /wp-admin/ "
            "from your own browser.",
            flush=True,
        )
        log("wp-login.php: WAF block from datacenter IP (skipped as fatal)")
    elif login_status != 200 or "wp-submit" not in login_text:
        snippet = re.sub(r"\s+", " ", login_text)[:400]
        die(f"wp-login.php check failed (HTTP {login_status}): {snippet}")
    else:
        log("wp-login.php OK"
            + (" (Persian UI)" if ("ورود به" in login_text or "رمز عبور" in login_text) else ""))

    # remove ALL installer files (this run's + leftovers from failed runs)
    # and the old static site
    listing = run_ftp(["list"], "list")
    stale = sorted({
        m for m in re.findall(r"^\s+(\S*mz-install\S*\.php)\s+\(", listing, re.M)
    })
    if installer_name not in stale:
        stale.append(installer_name)
    log(f"installer files to remove: {', '.join(stale)}")
    manifest = work / "cleanup.txt"
    manifest.write_text(
        "\n".join(STATIC_CLEANUP + stale) + "\n", encoding="utf-8"
    )
    run_ftp(["delete", "--manifest", str(manifest)], "delete")

    # final check: homepage serves the custom theme, RTL
    status, body = http_get(f"{base}/", timeout=60, attempts=3)
    home = body.decode("utf-8", "replace")
    if status != 200:
        die(f"homepage HTTP {status} after cleanup")
    if "wp-content/themes/" + SITE_SLUG not in home:
        log("homepage snippet: " + re.sub(r"\s+", " ", home)[:500])
        die("homepage does not serve the custom theme (PHP error?)")
    if 'dir="rtl"' not in home and 'lang="fa"' not in home:
        die("homepage is not RTL/fa")
    log("homepage serves the theme, RTL/fa OK")

    # credentials file (artifact only — never the log)
    creds_out = env("MZ_CREDS_OUT") or str(work / "wp-credentials.txt")
    Path(creds_out).write_text(
        f"WordPress admin — mahmoodzarif.com\n"
        f"==============================\n"
        f"URL:      {base}/wp-admin/\n"
        f"Username: {ADMIN_USER}\n"
        f"Password: {admin_password}\n"
        f"Language: فارسی (fa) — پیشخوان وردپرس فارسی/RTL\n"
        f"\n"
        f"Generated: {time.strftime('%Y-%m-%d %H:%M:%S UTC', time.gmtime())}\n"
        f"این فایل فقط در artifact گیت‌هاب (۱ روز) ذخیره می‌شود؛ رمز را جایی امن نگه دارید.\n",
        encoding="utf-8",
    )
    log(f"credentials written: {creds_out}")
    print(
        f"WP INSTALL done: WordPress {version} (fa) live at {base}; "
        f"admin user: {ADMIN_USER}; course pages: {len(seed)}; "
        f"credentials artifact: {creds_out}",
        flush=True,
    )


if __name__ == "__main__":
    main()
