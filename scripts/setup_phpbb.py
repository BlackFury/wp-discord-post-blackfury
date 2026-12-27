"""Install pinned official phpBB source into an unserved disposable SQLite fixture."""
from pathlib import Path
import hashlib
import json
import os
import shutil
import subprocess
import urllib.request
import zipfile

ROOT = Path(__file__).resolve().parents[1]
BASE = ROOT / '.test-env'
BOARD = BASE / 'phpbb'
PHP = os.environ.get('PHP_BINARY', 'php')
COMPOSER = os.environ.get('COMPOSER_BINARY', 'composer')
BASE.mkdir(exist_ok=True)
if BOARD.exists() and not (BOARD / '.blackfury-test-only').is_file():
    raise SystemExit('Refusing to overwrite an unmarked phpBB directory')
if not BOARD.exists():
    archive = BASE / 'phpbb-source-3.3.17.zip'
    if not archive.exists():
        request = urllib.request.Request('https://api.github.com/repos/phpbb/phpbb/zipball/release-3.3.17', headers={'User-Agent': 'BlackFury-Relay-tests'})
        archive.write_bytes(urllib.request.urlopen(request, timeout=60).read())
    if hashlib.sha256(archive.read_bytes()).hexdigest() != '44a447fc0163f79dad41ab1ae50a43107b0d57b5e618802ebe83635412601839':
        raise SystemExit('Official phpBB source archive checksum mismatch')
    extract = BASE / 'phpbb-official-source'
    with zipfile.ZipFile(archive) as source:
        for item in source.namelist():
            (extract / item).resolve().relative_to(extract.resolve())
        source.extractall(extract)
    package = next(extract.iterdir()) / 'phpBB'
    package.resolve().relative_to(BASE.resolve())
    BOARD.resolve().relative_to(BASE.resolve())
    package.rename(BOARD)
    (BOARD / '.blackfury-test-only').write_text('Disposable phpBB test fixture; never serve publicly.\n')
    composer_command = [PHP, COMPOSER] if COMPOSER.endswith('.phar') else [COMPOSER]
    subprocess.run(composer_command + ['install', '--no-dev', '--prefer-dist', '--no-interaction', '--no-progress', '--no-plugins', '--no-scripts'], cwd=BOARD, check=True)
    # JSON strings are valid YAML scalar values. All credentials below are synthetic.
    config = BASE / 'phpbb-install.yml'
    config.write_text('installer:\n  admin:\n    name: relay_admin\n    password: SyntheticInstall2026!\n    email: relay@example.invalid\n  board:\n    name: Relay disposable forum\n    description: Synthetic tests only\n    lang: en\n  database:\n    dbms: sqlite3\n    dbhost: ' + json.dumps(str(BOARD / 'relay-test.sqlite3')) + '\n    table_prefix: relay_\n  email:\n    enabled: false\n  server:\n    server_name: localhost\n    server_port: 18877\n    script_path: /\n', encoding='utf-8')
    subprocess.run([PHP, str(BOARD / 'install/phpbbcli.php'), 'install', str(config), '--no-interaction'], cwd=BOARD, check=True)
    (BOARD / 'install').rename(BOARD / 'installer-disabled')
shutil.copytree(ROOT / 'phpbb/blackfury/relay', BOARD / 'ext/blackfury/relay', dirs_exist_ok=True)
subprocess.run([PHP, str(BOARD / 'bin/phpbbcli.php'), 'extension:enable', 'blackfury/relay', '--no-interaction'], cwd=BOARD, check=True)
subprocess.run([PHP, str(BOARD / 'bin/phpbbcli.php'), 'db:migrate', '--no-interaction'], cwd=BOARD, check=True)
print('PHPBB_TEST_ROOT=' + str(BOARD))
