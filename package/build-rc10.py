"""Offline RC10 and stable candidate builder. No upload, tag, or feed changes."""
from pathlib import Path
from xml.etree import ElementTree as ET
from zipfile import ZipFile, ZipInfo, ZIP_STORED
from io import BytesIO
import argparse, hashlib, os

parser = argparse.ArgumentParser()
parser.add_argument('output', type=Path)
parser.add_argument('--version', choices=['0.3.0-RC10','0.3.0','0.3.1'], default='0.3.0-RC10')
parser.add_argument('--fixture', action='store_true')
args = parser.parse_args()
version = args.version
rc = '0.3.0-RC10'
base = Path(__file__).resolve().parents[1]
legacy = 'https://raw.githubusercontent.com/bredcextensions/bredc_shortlinks/main/updates.xml'
target = legacy.replace('updates.xml','package-updates.xml')
endpoint = target
if args.fixture:
    if os.getenv('GITHUB_ACTIONS') != 'true' or not args.output.resolve().is_relative_to(Path(os.environ['RUNNER_TEMP']).resolve()) or version == rc:
        parser.error('Fixtures are confined to the disposable runner')
    endpoint = 'https://127.0.0.1:8785/package.xml'
elif version == '0.3.1':
    parser.error('Follow-up version is only for rehearsal')

def pack(files):
    buf = BytesIO()
    with ZipFile(buf, 'w') as archive:
        for name, data in sorted(files.items()):
            archive.writestr(ZipInfo(name), data, ZIP_STORED)
    return buf.getvalue()

paths = (base/'package/rc10-files.txt').read_text().splitlines()
if len(paths) != 45 or len(set(paths)) != 45:
    raise ValueError('Unexpected member inventory')
groups = {'src':{},'article-plugin':{},'package':{}}
for path in paths:
    group, name = path.split('/',1)
    source = base/path
    if not source.resolve().is_relative_to(base/group) or source.is_symlink():
        raise ValueError(path)
    data = source.read_bytes()
    if name.endswith(('.xml','.php')):
        data = data.replace(rc.encode(),version.encode())
    if name in ('pkg_bredcshortlinks.xml','bredcshortlinks.xml'):
        xml = ET.fromstring(data)
        if xml.findtext('version') != version:
            raise ValueError(path)
        if version != rc:
            kind = xml.get('type')
            if kind == 'component':
                xml.remove(xml.find('updateservers'))
            elif kind == 'plugin':
                xml.find('description').text = xml.findtext('description').replace(' Testing only.', '')
            elif kind == 'package':
                xml.find('description').text = xml.findtext('description').removeprefix('Testing build. ')
                ET.SubElement(ET.SubElement(xml,'updateservers'),'server',type='extension',priority='1',name='BREDC Shortlinks Package').text = endpoint
            data = ET.tostring(xml,encoding='utf-8',xml_declaration=True)
    if args.fixture and path == 'package/script.php':
        data = data.replace(legacy.encode(),b'https://127.0.0.1:8785/component.xml').replace(target.encode(),endpoint.encode())
    groups[group][name] = data

outer = groups['package']
outer[f'packages/com_bredcshortlinks-{version}.zip'] = pack(groups['src'])
outer[f'packages/plg_content_bredcshortlinks-{version}.zip'] = pack(groups['article-plugin'])
blob = pack(outer)
with args.output.open('xb') as out:
    out.write(blob)
print(hashlib.sha256(blob).hexdigest(), args.output)
