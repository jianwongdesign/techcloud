"""Verify a TechCloud .wpress backup or rehearse first-party updates in disposable offline containers."""
import argparse
import hashlib
import json
import os
from pathlib import Path
import re
import secrets
import shutil
import subprocess
import tarfile
import tempfile
import time
import zlib

import requests
from bs4 import BeautifulSoup

ROOT = Path(__file__).resolve().parents[1]
IMAGE = "wordpress:php8.3-apache"
DB_IMAGE = "mariadb:11.4"
HEADER = 4377


def unpack(archive, destination):
    checksum = hashlib.sha256()
    crc = count = 0
    required = set()
    with archive.open("rb") as source:
        while True:
            header = source.read(HEADER)
            if len(header) != HEADER:
                raise ValueError("Incomplete archive header")
            checksum.update(header)
            name = header[:255].split(b"\0")[0].decode()
            if not name:
                if header[-8:].lower() != f"{crc:08x}".encode() or source.read(1):
                    raise ValueError("Archive footer checksum or length mismatch")
                break
            prefix = header[281:4369].split(b"\0")[0].decode()
            path = Path(prefix) / name
            if path.is_absolute() or ".." in path.parts:
                raise ValueError("Unexpected archive path")
            if path.as_posix() in {"package.json", "database.sql", "themes/techcloud/style.css"}:
                required.add(path.as_posix())
            keep = path.as_posix() in required or path.as_posix().startswith(("plugins/techcloud-", "themes/techcloud/", "uploads/"))
            size = int(header[255:269].rstrip(b"\0"))
            crc = zlib.crc32(header, crc)
            member_crc = 0
            output = None
            try:
                if keep and destination:
                    target = destination / path
                    target.parent.mkdir(parents=True, exist_ok=True)
                    output = target.open("xb")
                while size:
                    block = source.read(min(size, 512 * 1024))
                    if not block:
                        raise ValueError("Incomplete archive member")
                    checksum.update(block)
                    crc = zlib.crc32(block, crc)
                    member_crc = zlib.crc32(block, member_crc)
                    if output:
                        output.write(block)
                    size -= len(block)
            finally:
                if output:
                    output.close()
            if header[-8:].lower() != f"{member_crc:08x}".encode():
                raise ValueError("Archive member checksum mismatch")
            count += 1
    if len(required) != 3:
        raise ValueError("Missing database, manifest or TechCloud theme")
    return {"sha256": checksum.hexdigest(), "files_verified": count, "bytes": archive.stat().st_size}


def stage(files, work, candidate):
    manifest = json.loads((files / "package.json").read_text())
    version = manifest["WordPress"]["Version"]
    if not re.fullmatch(r"\d+\.\d+(\.\d+)?", version) or manifest["Template"] != "techcloud":
        raise ValueError("Unexpected WordPress version or theme")
    core = work / "core.tar.gz"
    with requests.get(f"https://wordpress.org/wordpress-{version}.tar.gz", stream=True, timeout=45) as response:
        response.raise_for_status()
        with core.open("wb") as target:
            for block in response.iter_content(512 * 1024):
                target.write(block)
    with tarfile.open(core) as tar:
        if any(not (item.isfile() or item.isdir()) for item in tar.getmembers()):
            raise ValueError("Unexpected core package member")
        tar.extractall(work, filter="data")
    site = work / "wordpress"
    checks = requests.get("https://api.wordpress.org/core/checksums/1.0/", params={"version": version, "locale": "en_US"}, timeout=20)
    checks.raise_for_status()
    for name, digest in checks.json()["checksums"].items():
        if hashlib.md5((site / name).read_bytes()).hexdigest() != digest:
            raise ValueError(f"WordPress core mismatch in {name}")
    content = site / "wp-content"
    plugins = [p for p in manifest["Plugins"] if p in {
        "techcloud-content/techcloud-content.php", "techcloud-terms/techcloud-terms.php", "techcloud-sitemap/techcloud-sitemap.php"}]
    if "techcloud-content/techcloud-content.php" not in plugins:
        raise ValueError("The production content plugin is missing")
    for plugin in plugins:
        folder = plugin.split("/")[0]
        source = ROOT / "plugins" / folder if candidate and folder == "techcloud-content" else files / "plugins" / folder
        shutil.copytree(source, content / "plugins" / folder)
    shutil.copytree(files / "themes/techcloud", content / "themes/techcloud")
    shutil.copytree(files / "uploads", content / "uploads", dirs_exist_ok=True)
    password = secrets.token_urlsafe(30)
    env = work / "drill.env"
    env.write_text(f"MARIADB_DATABASE=tc_recovery\nMARIADB_USER=drill\nMARIADB_PASSWORD={password}\nMARIADB_RANDOM_ROOT_PASSWORD=1\n")
    client = work / "client.cnf"
    client.write_text(f"[client]\nuser=drill\npassword={password}\n")
    (site / "wp-config.php").write_text(f"""<?php
define('DB_NAME','tc_recovery'); define('DB_USER','drill'); define('DB_PASSWORD','{password}');
define('DB_HOST','localhost:/run/mysqld/mysqld.sock'); define('DB_CHARSET','utf8mb4'); define('DB_COLLATE','');
$table_prefix='SERVMASK_PREFIX_';
define('WP_HOME','http://127.0.0.1:8080'); define('WP_SITEURL',WP_HOME); define('DISABLE_WP_CRON',true);
define('WP_HTTP_BLOCK_EXTERNAL',true); define('DISALLOW_FILE_MODS',true); define('WP_ENVIRONMENT_TYPE','local');
define('WP_DEBUG_DISPLAY',false); if (!defined('ABSPATH')) define('ABSPATH',__DIR__.'/'); require_once ABSPATH.'wp-settings.php';
""")
    mu = content / "mu-plugins"
    mu.mkdir(exist_ok=True)
    (mu / "drill.php").write_text("<?php\nadd_filter('pre_wp_mail','__return_false');\n" +
        "add_filter('pre_option_active_plugins',static function(){return " + json.dumps(plugins) + ";});\n" +
        "foreach (['template','stylesheet'] as $k) add_filter('pre_option_'.$k,static function(){return 'techcloud';});\n")
    tag = "tc-drill-" + secrets.token_hex(5)
    sock, volume, db, web = [tag + "-" + s for s in ["sock", "site", "db", "web"]]
    def docker(*args, **kw):
        return subprocess.run(["docker", *args], check=True, **kw)
    volumes, containers = [], []
    try:
        for vol in [sock, volume]:
            docker("volume", "create", vol, stdout=subprocess.DEVNULL)
            volumes.append(vol)
        docker("run", "--rm", "-d", "--network", "none", "--name", db, "--env-file", str(env),
               "--tmpfs", "/var/lib/mysql:rw,size=1g", "-v", sock + ":/run/mysqld", DB_IMAGE,
               "--skip-networking", "--event-scheduler=OFF", "--local-infile=OFF", stdout=subprocess.DEVNULL)
        containers.append(db)
        docker("cp", str(client), db + ":/tmp/client.cnf")
        sql = ["exec", "-i", db, "mariadb", "--defaults-extra-file=/tmp/client.cnf", "--default-character-set=utf8mb4", "--binary-mode", "tc_recovery"]
        for _ in range(60):
            if subprocess.run(["docker", *sql, "-e", "SELECT 1"], capture_output=True).returncode == 0:
                break
            time.sleep(1)
        else:
            raise RuntimeError("Isolated database did not start")
        with (files / "database.sql").open("rb") as data:
            imported = subprocess.run(["docker", *sql], stdin=data, capture_output=True)
            if imported.returncode:
                raise RuntimeError("Database restore failed")
        def ownership(info):
            info.uid = info.gid = 33
            info.uname = info.gname = ""
            info.mode = 0o750 if info.isdir() else 0o640
            return info
        with subprocess.Popen(["docker", "run", "--rm", "-i", "--network", "none", "-v", volume + ":/site",
                               "--entrypoint", "tar", IMAGE, "-xf", "-", "-C", "/site"], stdin=subprocess.PIPE) as copier:
            with tarfile.open(fileobj=copier.stdin, mode="w|") as tar:
                tar.add(site, arcname=".", filter=ownership)
            copier.stdin.close()
            if copier.wait():
                raise RuntimeError("Could not populate staging volume")
        docker("run", "--rm", "-d", "--network", "none", "--name", web, "--user", "33:33", "--read-only",
               "--cap-drop", "ALL", "--security-opt", "no-new-privileges", "--tmpfs", "/tmp:rw,nosuid,nodev",
               "-v", sock + ":/run/mysqld:ro", "-v", volume + ":/site:ro", "--entrypoint", "php", IMAGE,
               "-d", "display_errors=Off", "-S", "127.0.0.1:8080", "-t", "/site", "/site/index.php", stdout=subprocess.DEVNULL)
        containers.append(web)
        if candidate:
            php = """require '/site/wp-load.php'; $p=get_page_by_path('shop');
            if (!$p || is_wp_error(wp_update_post(['ID'=>$p->ID,'post_content'=>'[techcloud_equipment_quote]'],true))) exit(1);"""
            docker("exec", web, "php", "-r", php, stdout=subprocess.DEVNULL)
        routes = ["/", "/contact/", "/services/", "/shop/", "/blog/", "/blog/planning-a-backup-recovery-test/"]
        services = {"managed-it-services": "managed-it", "end-user-it-support": "end-user-support",
                    "it-staffing": "staffing", "it-installation-infrastructure-setup": "infrastructure", "project-management": "project-management"}
        for slug in services:
            routes.append(f"/services/{slug}/")
        for path in routes:
            result = docker("exec", web, "curl", "-fsS", "--max-time", "20", "http://127.0.0.1:8080" + path, capture_output=True)
            soup = BeautifulSoup(result.stdout, "html.parser")
            if not soup.h1 or (path == "/contact/" and not soup.select_one("form input[name=tc_nonce]")):
                raise RuntimeError("Restored page incomplete: " + path)
            if candidate and path == "/shop/" and not soup.select_one('form input[name="item"][required]'):
                raise RuntimeError("Missing restored quote form")
            if candidate and path.count("/") == 3 and path.startswith("/services/"):
                slug = path.split("/")[2]
                choice = soup.select_one('option[selected]')
                if (not choice or choice.get("value") != services[slug]) and not soup.select_one(f'main a[href*="service={services[slug]}"]'):
                    raise RuntimeError("Missing service context: " + path)
        return {"core": version, "routes_passed": len(routes), "candidate_plugin": candidate, "external_network": False}
    finally:
        for container in reversed(containers):
            subprocess.run(["docker", "rm", "-f", container], stdout=subprocess.DEVNULL)
        for vol in reversed(volumes):
            subprocess.run(["docker", "volume", "rm", vol], stdout=subprocess.DEVNULL)


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("archive", type=Path)
    mode = parser.add_mutually_exclusive_group()
    mode.add_argument("--restore", action="store_true", help="Restore and check the archived first-party site")
    mode.add_argument("--candidate", action="store_true", help="Test the workspace content plugin against the restored site")
    args = parser.parse_args()
    os.umask(0o077)
    with tempfile.TemporaryDirectory(prefix="tc-private-drill-") as temp:
        work = Path(temp)
        files = work / "files"
        restore = args.restore or args.candidate
        report = unpack(args.archive, files if restore else None)
        if restore:
            report.update(stage(files, work, args.candidate))
        print(json.dumps(report, indent=2))
