"""Build a reproducible Moodle ZIP from this project's files only."""
from pathlib import Path
from zipfile import ZipFile, ZipInfo, ZIP_DEFLATED
from hashlib import sha256
import subprocess
import re
import xml.etree.ElementTree as ET
root = Path(__file__).resolve().parent.parent
plugin = root / 'edukorsplayer'
for p in sorted(plugin.rglob('*.php')):
    subprocess.run(['php', '-l', str(p)], check=True, capture_output=True)
schema = ET.parse(plugin / 'db/install.xml')
for field in schema.findall('.//FIELD'):
    if 'LENGTH' in field.attrib:
        assert field.attrib['LENGTH'].isdigit(), field.attrib
for name in ['version.php', 'lib.php', 'view.php', 'mod_form.php', 'db/access.php', 'db/install.xml', 'lang/en/edukorsplayer.php']:
    assert (plugin / name).is_file(), name
release = re.search(r"\$plugin->release = '(\d+\.\d+\.\d+)-poc';", (plugin / 'version.php').read_text())
assert release, 'Plugin release must identify the package version'
out = root / f'dist/mod_edukorsplayer-{release.group(1)}.zip'
out.parent.mkdir(exist_ok=True)
with ZipFile(out, 'w', ZIP_DEFLATED, compresslevel=9) as archive:
    for p in sorted(plugin.rglob('*')):
        if not p.is_file() or p.name.startswith('.'):
            continue
        entry = ZipInfo('edukorsplayer/' + p.relative_to(plugin).as_posix(), (2026, 10, 24, 0, 0, 0))
        entry.compress_type = ZIP_DEFLATED
        entry.external_attr = 0o100644 << 16
        archive.writestr(entry, p.read_bytes())
digest = sha256(out.read_bytes()).hexdigest()
out.with_suffix('.zip.sha256').write_text(digest + '  ' + out.name + '\n')
with ZipFile(out) as archive:
    assert archive.testzip() is None
    assert all(n.startswith('edukorsplayer/') for n in archive.namelist())
print(f'{out.relative_to(root)} ({out.stat().st_size:,} bytes)\nSHA256 {digest}')
