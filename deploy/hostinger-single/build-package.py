import datetime
import json
import shutil
import subprocess
import tempfile
import zipfile
from pathlib import Path

root = Path(__file__).resolve().parents[2]
output = root / 'storage' / 'app' / 'private'
output.mkdir(parents=True, exist_ok=True)
stamp = datetime.datetime.now().strftime('%Y%m%d-%H%M%S')

if not (root / 'public' / 'build' / 'manifest.json').is_file():
    raise SystemExit('Run npm run build before creating the deployment package.')

with tempfile.TemporaryDirectory(prefix='hostinger-build-', dir=output) as temp:
    staging = Path(temp)
    app = staging / 'laravel'
    web = staging / 'public_html'
    app.mkdir()
    for name in ['app', 'bootstrap', 'config', 'database', 'resources', 'routes', 'public']:
        shutil.copytree(root / name, app / name, ignore=shutil.ignore_patterns(
            'hot', 'storage', '*.sqlite', '*.sqlite3', '*.db', '*.sql', '.env', '.env.*', '*.zip'
        ))
    for name in ['artisan', 'composer.json', 'composer.lock', '.env.example']:
        shutil.copy2(root / name, app / name)
    for name in ['packages.php', 'services.php', 'config.php', 'routes-v7.php', 'events.php']:
        (app / 'bootstrap' / 'cache' / name).unlink(missing_ok=True)
    for name in ['app/private', 'app/public', 'framework/cache/data', 'framework/sessions', 'framework/views', 'logs']:
        (app / 'storage' / name).mkdir(parents=True, exist_ok=True)
    manifest = app / 'composer.json'
    original_manifest = manifest.read_bytes()
    settings = json.loads(original_manifest)
    settings.setdefault('config', {})['optimize-autoloader'] = False
    manifest.write_text(json.dumps(settings, indent=4), encoding='utf-8')
    subprocess.run('composer install --no-dev --no-interaction --prefer-dist',
                   cwd=app, shell=True, check=True)
    manifest.write_bytes(original_manifest)
    shutil.copytree(root / 'public', web, ignore=shutil.ignore_patterns('hot', 'storage'))
    shutil.copy2(root / 'deploy/hostinger-single/index.php', web / 'index.php')
    (web / 'storage').mkdir()
    shutil.copy2(root / 'deploy/hostinger-single/storage/.htaccess', web / 'storage/.htaccess')
    for folder in [app, web]:
        archive = output / f'{folder.name}-{stamp}.zip'
        with zipfile.ZipFile(archive, 'w', zipfile.ZIP_DEFLATED) as bundle:
            for path in folder.rglob('*'):
                if path.is_file():
                    bundle.write(path, path.relative_to(folder))
                elif path.is_dir() and not any(path.iterdir()):
                    bundle.writestr(path.relative_to(folder).as_posix() + '/', '')
        print(archive)
