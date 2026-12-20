import ftplib
import os
import re
import ssl
import subprocess
import sys
import uuid
from pathlib import Path, PurePosixPath

host = os.environ['FTP_HOST']
user = os.environ['FTP_USERNAME']
password = os.environ['FTP_PASSWORD']
site_root = os.environ['FTP_SITE_ROOT']
root = PurePosixPath(site_root)
if not site_root.startswith('/') or '..' in root.parts or site_root == '/':
    raise SystemExit('FTP_SITE_ROOT must be an absolute site directory.')

app = Path(sys.argv[1]).resolve()
web = Path(sys.argv[2]).resolve()
if not (app / 'vendor/autoload.php').is_file() or not (web / 'build/manifest.json').is_file():
    raise SystemExit('Build artifacts are incomplete.')
if (app / '.env').exists():
    raise SystemExit('Unexpected private file in build artifacts.')

context = ssl.create_default_context()
ftp = ftplib.FTP_TLS(context=context, timeout=30)
ftp.connect(host, 21)
ftp.login(user, password)
ftp.prot_p()
ftp.sendcmd('TYPE I')

def exists(path):
    try:
        ftp.size(path)
        return True
    except ftplib.error_perm as error:
        if str(error).startswith('550'):
            return False
        raise

for required in ['laravel/.env', 'laravel/artisan', 'public_html/index.php', 'public_html/storage/.htaccess']:
    if not exists(str(root / required)):
        raise SystemExit(f'Initial installation is missing or inaccessible: {required}')
if exists(str(root / 'laravel/bootstrap/cache/config.php')):
    raise SystemExit('Cached production config exists; clear it before enabling automatic deployment.')

commit = os.environ['GITHUB_SHA']
if not re.fullmatch(r'[0-9a-f]{40}', commit):
    raise SystemExit('Invalid deployment commit.')
marker = str(root / 'laravel/.deployed-commit')
previous = bytearray()
if exists(marker):
    ftp.retrbinary('RETR ' + marker, previous.extend)
    if len(previous) > 64 or not re.fullmatch(rb'[0-9a-f]{40}\n?', previous):
        raise SystemExit('Invalid previous deployment marker.')
elif os.environ.get('REVIEWED_COMMIT') != commit:
    raise SystemExit('First deployment requires database migration review for this commit.')

if previous and os.environ.get('REVIEWED_COMMIT') != commit:
    old_commit = previous.decode().strip()
    result = subprocess.run(['git', 'diff', '--name-only', old_commit, commit, '--', 'database/migrations/'],
                            capture_output=True, text=True, check=True)
    if result.stdout.strip():
        raise SystemExit('Migration files changed since the last deployment; review the database first.')

def ensure_directory(path):
    current = '/'
    for part in PurePosixPath(path).parts[1:]:
        current = str(PurePosixPath(current) / part)
        try:
            ftp.mkd(current)
        except ftplib.error_perm:
            ftp.cwd(current)

def upload(source, destination):
    for file in sorted(source.rglob('*')):
        if not file.is_file():
            continue
        relative = file.relative_to(source).as_posix()
        if destination == 'laravel' and (relative == '.env' or relative.startswith('storage/')):
            continue
        if destination == 'public_html' and relative.startswith('storage/') and relative != 'storage/.htaccess':
            continue
        target = root / destination / relative
        ensure_directory(str(target.parent))
        temporary = str(target) + '.upload-' + uuid.uuid4().hex
        with file.open('rb') as content:
            ftp.storbinary('STOR ' + temporary, content)
        ftp.rename(temporary, str(target))

upload(app, 'laravel')
upload(web, 'public_html')
from io import BytesIO

temporary = marker + '.upload-' + uuid.uuid4().hex
ftp.storbinary('STOR ' + temporary, BytesIO((commit + '\n').encode()))
ftp.rename(temporary, marker)
ftp.quit()
print('Upload completed. Verify the website and review its logs if needed.')
