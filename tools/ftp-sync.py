#!/usr/bin/env python3
"""
FTP sync for mahmoodzarif.com — push / pull / list.

Modes:
  list   - print the remote directory tree (safe probe, no changes)
  push   - upload site files that differ; --force re-uploads everything
  pull   - download remote files that are NEWER than local ones (never reverts)
  local  - print the local files that would be synced (offline check)

Credentials come ONLY from environment variables (never from the repo):
  FTP_HOST, FTP_USER, FTP_PASSWORD   required
  FTP_PORT        default 21
  FTP_REMOTE_DIR  web root; auto-detected when empty
                  (tries public_html / www / htdocs / web, then a
                   home dir that already looks like a web root)
  FTP_TLS         1/true = explicit FTPS (AUTH TLS + protected data channel)
"""
from __future__ import annotations

import argparse
import calendar
import os
import ssl
import sys
import time
import ftplib
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent

# Never sync these directories (repo internals / tooling).
EXCLUDE_DIRS = {
    ".git", ".github", "node_modules", "tools", "__pycache__",
    ".vercel", ".idea", ".vscode", ".cache", ".arena",
    ".mypy_cache", ".ruff_cache", ".pytest_cache", ".tox", ".turbo",
    ".vite", ".next", ".nuxt", ".output", ".parcel-cache",
    ".playwright-cli", ".svelte-kit", ".venv", "venv",
    "build", "dist", "out", "target", "coverage",
}
# Never sync these files.
EXCLUDE_FILES = {".gitignore", ".gitattributes", "sync.log"}
# Common web-root folder names on shared hosting (cPanel etc.).
WEB_DIRS = ("public_html", "www", "htdocs", "web")
# Signs that the home directory itself IS the web root (chrooted accounts).
WEB_ROOT_HINTS = {"index.html", "index.htm", "index.php", "default.html", ".htaccess"}


def local_files() -> list[Path]:
    """Site payload: everything in the repo except internals/tooling."""
    out: list[Path] = []
    for p in sorted(ROOT.rglob("*")):
        rel = p.relative_to(ROOT)
        if any(part in EXCLUDE_DIRS for part in rel.parts):
            continue
        if not p.is_file() or p.name in EXCLUDE_FILES:
            continue
        # skip top-level markdown notes, but keep .htaccess
        if p.parent == ROOT and p.suffix.lower() == ".md":
            continue
        if p.parent == ROOT and p.name.startswith(".") and p.name != ".htaccess":
            continue
        out.append(p)
    return out


class Conn:
    """FTP connection with config, optional TLS, auto web-root detection."""

    def __init__(self) -> None:
        self.host = os.environ.get("FTP_HOST", "")
        self.user = os.environ.get("FTP_USER", "")
        self.password = os.environ.get("FTP_PASSWORD", "")
        self.port = int(os.environ.get("FTP_PORT", "21") or 21)
        self.remote_dir = (os.environ.get("FTP_REMOTE_DIR", "") or "").strip("/")
        self.tls = (os.environ.get("FTP_TLS", "") or "").lower() in ("1", "true", "yes")
        self.ftp: ftplib.FTP | None = None
        self.root = "/"

    # ---------- connection ----------

    def connect(self) -> ftplib.FTP:
        if not (self.host and self.user and self.password):
            sys.exit("FTP_HOST / FTP_USER / FTP_PASSWORD environment variables are required")
        if self.ftp is not None:
            try:
                self.ftp.quit()
            except Exception:
                pass
        if self.tls:
            ctx = ssl.create_default_context()
            ctx.check_hostname = False
            ctx.verify_mode = ssl.CERT_NONE
            ftp: ftplib.FTP = ftplib.FTP_TLS(context=ctx, timeout=45)
        else:
            ftp = ftplib.FTP(timeout=45)
        ftp.connect(self.host, self.port)
        ftp.login(self.user, self.password)
        if self.tls:
            ftp.prot_p()
        ftp.set_pasv(True)
        self._resolve_base(ftp)
        self.root = ftp.pwd()
        self.ftp = ftp
        print(f"remote root: {self.root}", flush=True)
        return ftp

    def require(self) -> ftplib.FTP:
        return self.ftp if self.ftp is not None else self.connect()

    # ---------- web-root resolution ----------

    @staticmethod
    def _home_entries(ftp: ftplib.FTP) -> list[str]:
        try:
            names = ftp.nlst()
        except ftplib.all_errors:
            return []
        out = []
        for n in names:
            base = n.rstrip("/").rsplit("/", 1)[-1]
            if base not in (".", ".."):
                out.append(base)
        return sorted(set(out))

    def _resolve_base(self, ftp: ftplib.FTP) -> None:
        home = self._home_entries(ftp)
        if self.remote_dir:
            try:
                ftp.cwd(self.remote_dir)
                return
            except ftplib.error_perm:
                raise SystemExit(
                    f"FTP_REMOTE_DIR '{self.remote_dir}' not found on {self.host}. "
                    f"Home directory contains: {', '.join(home) or '(empty)'}"
                )
        # 1) common web-root folders
        for cand in WEB_DIRS:
            if cand in home:
                try:
                    ftp.cwd(cand)
                    return
                except ftplib.error_perm:
                    continue  # exists but is not a directory
        # 2) home itself looks like a web root (chrooted account)
        if {e.lower() for e in home} & WEB_ROOT_HINTS:
            return  # stay in home
        raise SystemExit(
            "Could not auto-detect the web root — set the FTP_REMOTE_DIR variable. "
            f"Home directory contains: {', '.join(home) or '(empty)'}"
        )


conn = Conn()


def with_retry(fn, attempts: int = 3, label: str = ""):
    """Run fn(ftp) with reconnect + backoff on transient failures."""
    last: Exception | None = None
    for i in range(attempts):
        try:
            ftp = conn.require()
            ftp.cwd(conn.root)
            return fn(ftp)
        except ftplib.all_errors as e:  # (Error, OSError, EOFError)
            last = e
            print(f"  ! {label} attempt {i + 1}/{attempts} failed: {e}", flush=True)
            time.sleep(3 * (i + 1))
    raise SystemExit(f"FAILED {label}: {last}")


def ensure_dir(ftp: ftplib.FTP, rel_dir: str) -> None:
    """Create rel_dir below the remote root, then return to root.

    All cwd/mkd calls use absolute paths — relative ones would be
    evaluated against the current working directory and nest wrongly.
    """
    if not rel_dir:
        return
    cur = conn.root.rstrip("/")
    for part in rel_dir.split("/"):
        if not part:
            continue
        cur = f"{cur}/{part}"
        try:
            ftp.cwd(cur)
        except ftplib.error_perm:
            try:
                ftp.mkd(cur)
                ftp.cwd(cur)
            except ftplib.error_perm as e:
                print(f"  ! mkdir {cur}: {e}", flush=True)
    ftp.cwd(conn.root)


def remote_tree(ftp: ftplib.FTP) -> list[tuple[str, int]]:
    """Recursive listing of (relative path, size) starting at remote root."""
    entries: list[tuple[str, int]] = []

    def walk(prefix: str) -> None:
        target = prefix if prefix else "."
        try:
            iterator = ftp.mlsd(target, facts=["type", "size"])
        except (ftplib.error_perm, NotImplementedError):
            iterator = None
        if iterator is not None:
            for name, facts in iterator:
                if name in (".", ".."):
                    continue
                rel = f"{prefix}/{name}" if prefix else name
                if facts.get("type") == "dir":
                    walk(rel)
                else:
                    try:
                        size = int(facts.get("size") or 0)
                    except ValueError:
                        size = 0
                    entries.append((rel, size))
            return
        # fallback: nlst + SIZE
        cur_prefix = prefix
        try:
            names = ftp.nlst(cur_prefix if cur_prefix else ".")
        except ftplib.all_errors:
            names = []
        for name in names:
            base = name.rstrip("/").rsplit("/", 1)[-1]
            if base in (".", ".."):
                continue
            rel = f"{cur_prefix}/{base}" if cur_prefix else base
            try:
                ftp.cwd(rel)
            except ftplib.error_perm:
                pass
            else:
                ftp.cwd(conn.root)
                walk(rel)
                continue
            try:
                size = int(ftp.size(rel) or 0)
            except Exception:
                size = 0
            entries.append((rel, size))

    walk("")
    return sorted(entries)


def remote_mdtm(ftp: ftplib.FTP, rel: str) -> float | None:
    """Remote modification time as epoch seconds (UTC), or None."""
    try:
        resp = ftp.sendcmd(f"MDTM {rel}")
    except ftplib.all_errors:
        return None
    if not resp.startswith("213"):
        return None
    stamp = resp[4:].strip().split(".")[0]
    try:
        return float(calendar.timegm(time.strptime(stamp, "%Y%m%d%H%M%S")))
    except ValueError:
        return None


# ---------- commands ----------

def cmd_local() -> None:
    files = local_files()
    total = sum(p.stat().st_size for p in files)
    print(f"local payload: {len(files)} files, {total:,} bytes")
    for p in files:
        print(f"  {p.relative_to(ROOT)}  ({p.stat().st_size:,} B)")


def cmd_list() -> None:
    tree = with_retry(remote_tree, label="list")
    print(f"remote tree @ {conn.host}:{conn.root}  ->  {len(tree)} files")
    for rel, size in tree:
        print(f"  {rel}  ({size:,} B)")


def cmd_push(force: bool) -> None:
    files = local_files()
    remote = dict(with_retry(remote_tree, label="list-before-push"))
    # one-time cleanup: earlier CI runs raced their tee log into the payload
    if "sync.log" in remote:
        def _cleanup(ftp):
            try:
                ftp.delete("sync.log")
                print("  - removed leftover remote sync.log", flush=True)
            except ftplib.all_errors as e:
                print(f"  ! could not remove remote sync.log: {e}", flush=True)
        with_retry(_cleanup, label="cleanup sync.log")
    uploaded = skipped = 0
    sent_bytes = 0
    for p in files:
        rel = p.relative_to(ROOT).as_posix()
        size = p.stat().st_size
        if not force and remote.get(rel) == size:
            skipped += 1
            continue

        def do(ftp, rel=rel, p=p):
            parent = rel.rsplit("/", 1)[0] if "/" in rel else ""
            ensure_dir(ftp, parent)
            with p.open("rb") as f:
                ftp.storbinary(f"STOR {rel}", f)

        with_retry(do, label=f"push {rel}")
        uploaded += 1
        sent_bytes += size
        print(f"  + {rel}  ({size:,} B)", flush=True)
    print(f"PUSH done: uploaded {uploaded} file(s), {sent_bytes:,} bytes; skipped {skipped} unchanged")


def cmd_pull() -> None:
    """Download remote files that are NEWER than the local copy.

    Never overwrites a local file that is newer (or same age) — this
    guarantees a stale hosting copy can never revert repo content.
    """
    tree = with_retry(remote_tree, label="list-before-pull")
    downloaded = 0
    got_bytes = 0
    for rel, size in tree:
        local = ROOT / rel
        if local.exists() and not local.is_file():
            continue
        if local.is_file():
            rmt = with_retry(lambda ftp, rel=rel: remote_mdtm(ftp, rel), label=f"mdtm {rel}")
            if rmt is None:
                continue  # no timestamps: never risk a revert
            if rmt <= local.stat().st_mtime + 1:
                continue  # local is same age or newer → keep local
            if local.stat().st_size == size:
                continue  # remote newer but identical size → nothing to do
        local.parent.mkdir(parents=True, exist_ok=True)

        def do(ftp, rel=rel, local=local):
            ftp.cwd(conn.root)
            with local.open("wb") as f:
                ftp.retrbinary(f"RETR {rel}", f.write)

        with_retry(do, label=f"pull {rel}")
        downloaded += 1
        got_bytes += size
        print(f"  - {rel}  ({size:,} B)", flush=True)
    print(f"PULL done: downloaded {downloaded} file(s), {got_bytes:,} bytes")


def main() -> None:
    ap = argparse.ArgumentParser(description="FTP sync for mahmoodzarif.com")
    ap.add_argument("mode", choices=["list", "push", "pull", "local"])
    ap.add_argument("--force", action="store_true", help="push: re-upload everything")
    args = ap.parse_args()

    if args.mode == "local":
        cmd_local()
        return
    print(f"host={conn.host} tls={conn.tls} remote_dir={conn.remote_dir or '(auto)'} mode={args.mode}", flush=True)
    if args.mode == "list":
        cmd_list()
    elif args.mode == "push":
        cmd_push(force=args.force)
    elif args.mode == "pull":
        cmd_pull()


if __name__ == "__main__":
    main()
