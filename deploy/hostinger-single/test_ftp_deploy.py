import os
import runpy
import subprocess
import tempfile
import unittest
from pathlib import Path
from unittest.mock import patch

SCRIPT = Path(__file__).with_name('ftp-deploy.py')
COMMIT = 'a' * 40


class FakeFTP:
    def __init__(self):
        self.files = {
            '/site/laravel/.env': b'private',
            '/site/laravel/artisan': b'old',
            '/site/public_html/index.php': b'old',
            '/site/public_html/storage/.htaccess': b'old',
            '/site/public_html/storage/inventory/photo.jpg': b'photo',
        }

    def connect(self, *args): pass
    def login(self, *args): pass
    def prot_p(self): pass
    def sendcmd(self, *args): pass
    def quit(self): pass
    def mkd(self, *args): pass
    def cwd(self, *args): pass

    def size(self, path):
        import ftplib
        if path not in self.files:
            raise ftplib.error_perm('550 not found')
        return len(self.files[path])

    def retrbinary(self, command, callback):
        callback(self.files[command.removeprefix('RETR ')])

    def storbinary(self, command, stream):
        self.files[command.removeprefix('STOR ')] = stream.read()

    def rename(self, old, new):
        self.files[new] = self.files.pop(old)


class DeploymentTest(unittest.TestCase):
    def setUp(self):
        self.temp = tempfile.TemporaryDirectory()
        self.addCleanup(self.temp.cleanup)
        self.app = Path(self.temp.name) / 'app'
        self.web = Path(self.temp.name) / 'web'
        for name in ['vendor/autoload.php', 'artisan', 'storage/app/private/proof.pdf']:
            path = self.app / name
            path.parent.mkdir(parents=True, exist_ok=True)
            path.write_text('new')
        for name in ['index.php', 'build/manifest.json', 'storage/.htaccess', 'storage/inventory/photo.jpg']:
            path = self.web / name
            path.parent.mkdir(parents=True, exist_ok=True)
            path.write_text('new')
        self.ftp = FakeFTP()
        self.env = {'FTP_HOST': 'valid.example', 'FTP_USERNAME': 'test', 'FTP_PASSWORD': 'secret',
                    'FTP_SITE_ROOT': '/site', 'GITHUB_SHA': COMMIT, 'REVIEWED_COMMIT': COMMIT}

    def run_script(self):
        with patch.dict(os.environ, self.env, clear=True), patch('sys.argv', [str(SCRIPT), str(self.app), str(self.web)]), \
                patch('ftplib.FTP_TLS', return_value=self.ftp):
            runpy.run_path(str(SCRIPT), run_name='__main__')

    def test_preserves_private_environment_and_uploads(self):
        self.run_script()
        self.assertEqual(self.ftp.files['/site/laravel/.env'], b'private')
        self.assertEqual(self.ftp.files['/site/public_html/storage/inventory/photo.jpg'], b'photo')
        self.assertNotIn('/site/laravel/storage/app/private/proof.pdf', self.ftp.files)
        self.assertEqual(self.ftp.files['/site/laravel/.deployed-commit'], (COMMIT + '\n').encode())

    def test_requires_review_for_first_deployment(self):
        self.env['REVIEWED_COMMIT'] = ''
        with self.assertRaises(SystemExit):
            self.run_script()
        self.assertEqual(self.ftp.files['/site/public_html/index.php'], b'old')

    def test_rejects_cached_configuration(self):
        self.ftp.files['/site/laravel/bootstrap/cache/config.php'] = b'old config'
        with self.assertRaises(SystemExit):
            self.run_script()
        self.assertEqual(self.ftp.files['/site/public_html/index.php'], b'old')

    def test_blocks_unreviewed_migration_changes(self):
        self.env['REVIEWED_COMMIT'] = ''
        self.ftp.files['/site/laravel/.deployed-commit'] = (('b' * 40) + '\n').encode()
        with patch('subprocess.run', return_value=subprocess.CompletedProcess([], 0, 'database/migrations/new.php\n', '')):
            with self.assertRaises(SystemExit):
                self.run_script()
        self.assertEqual(self.ftp.files['/site/public_html/index.php'], b'old')


if __name__ == '__main__':
    unittest.main()
