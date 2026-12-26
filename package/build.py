"""Rebuild the combined installer with deterministic ZIP metadata."""
from pathlib import Path
from zipfile import ZipFile, ZipInfo, ZIP_STORED
from io import BytesIO
import argparse, hashlib
parser=argparse.ArgumentParser()
parser.add_argument('output',type=Path)
args=parser.parse_args()
base=Path(__file__).resolve().parents[1]
version='0.4.0-beta5'

def pack(files):
    buf = BytesIO()
    with ZipFile(buf, 'w') as archive:
        for name, data in sorted(files.items()):
            archive.writestr(ZipInfo(name), data, ZIP_STORED)
    return buf.getvalue()

paths = (base/'package/files.txt').read_text().splitlines()
if len(paths) != 58 or len(set(paths)) != 58:
    raise ValueError('Unexpected member inventory')
groups = {'task':{},'button':{},'src':{},'article-plugin':{},'package':{}}
for path in paths:
    group, name = path.split('/',1)
    source = base/path
    if not source.resolve().is_relative_to(base/group) or source.is_symlink():
        raise ValueError(path)
    data = source.read_bytes()
    groups[group][name] = data

outer = groups['package']
outer[f'packages/com_bredcshortlinks-{version}.zip'] = pack(groups['src'])
outer[f'packages/plg_content_bredcshortlinks-{version}.zip'] = pack(groups['article-plugin'])
outer[f'packages/plg_editors-xtd_bredclinkbutton-{version}.zip'] = pack(groups['button'])
outer[f'packages/plg_task_bredclinkcare-{version}.zip'] = pack(groups['task'])
blob = pack(outer)
with args.output.open('xb') as out:
    out.write(blob)
print(hashlib.sha256(blob).hexdigest(), args.output)
