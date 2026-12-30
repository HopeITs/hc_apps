"""One read-only query against a local copy of a program database."""
import os
import subprocess

MICRO, RELIEF, STUDY = (os.environ.get(k, '') for k in ('MICRO_DB', 'RELIEF_DB', 'STUDY_DB'))  # their names, as in .env
AUTH = ['-u' + os.environ.get('DB_USERNAME', 'root'), '-h' + os.environ.get('DB_HOST', '127.0.0.1'), '-P' + os.environ.get('DB_PORT', '3306')]  # the password, if any, comes in MYSQL_PWD
MYSQL = os.environ.get('MYSQL_BIN', 'C:/xampp/mysql/bin/mysql.exe')


def query(db, sql, timeout=58):
    r = subprocess.run([MYSQL, *AUTH, '--default-character-set=utf8mb4', '-N', '-B', db, '-e', 'set session transaction read only; ' + sql], capture_output=True, timeout=timeout)
    if r.returncode:
        raise SystemExit(r.stderr.decode())
    return [line.split('\t') for line in r.stdout.decode('utf-8').splitlines()]
