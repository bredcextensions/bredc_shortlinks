"""Check archive hierarchy, routing, versions and source bytes independently."""
from pathlib import Path
import sys, hashlib, io, zipfile
from xml.etree import ElementTree as ET

base = Path(__file__).resolve().parents[1]
path = Path(sys.argv[1])
version = sys.argv[2]
fixture = sys.argv[3:] == ['--fixture']
rc = '0.3.0-RC11'
legacy = 'https://raw.githubusercontent.com/bredcextensions/bredc_shortlinks/main/updates.xml'
target = legacy.replace('updates.xml','package-updates.xml')
feed = 'https://127.0.0.1:8785/package.xml' if fixture else target

def check(ok, message):
    if not ok:
        raise ValueError(message)

def unpack(file):
    with zipfile.ZipFile(file) as z:
        check(not z.testzip() and len(set(z.namelist())) == len(z.namelist()), 'CRC or duplicate')
        return {n:z.read(n) for n in z.namelist()}

outer = unpack(path)
pkg = ET.fromstring(outer['pkg_bredcshortlinks.xml'])
check(pkg.findtext('packagename') == 'bredcshortlinks' and pkg.findtext('scriptfile') == 'script.php','package')
items = {e.get('type'):e.text for e in pkg.findall('files/file')}
check(items == {'component':f'com_bredcshortlinks-{version}.zip','plugin':f'plg_content_bredcshortlinks-{version}.zip'},'child names')
files = {'package/'+k:v for k,v in outer.items() if not k.startswith('packages/')}
check(len(outer)==4,'outer count')
for kind, root in [('plugin','article-plugin'),('component','src')]:
    child = unpack(io.BytesIO(outer['packages/'+items[kind]]))
    files.update({root+'/'+k:v for k,v in child.items()})
inventory = (base/'package/rc11-files.txt').read_text().splitlines()
check(len(files)==45 and set(files)==set(inventory),'member inventory')
for name, data in files.items():
    original = (base/name).read_bytes()
    if version != rc:
        check(b'0.3.0-RC' not in data and b'Testing only.' not in data and b'Testing build.' not in data,name)
    if name.endswith('bredcshortlinks.xml'):
        manifest = ET.fromstring(data)
        kind = {'package':'package','src':'component','article-plugin':'plugin'}[name.split('/')[0]]
        check(manifest.get('type')==kind and manifest.findtext('version')==version,name)
        expected = {'component':[legacy]} if version==rc else {'package':[feed]}
        check([e.text for e in manifest.findall('updateservers/server')] == expected.get(kind,[]), name+' registration')
        if version!=rc:
            continue
    if fixture and name=='package/script.php':
        original=original.replace(legacy.encode(),b'https://127.0.0.1:8785/component.xml').replace(target.encode(),feed.encode())
    check(data==original.replace(rc.encode(),version.encode()),name)
print('PASS verified 45 files',version,hashlib.sha256(path.read_bytes()).hexdigest())
