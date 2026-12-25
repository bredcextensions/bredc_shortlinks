"""Build a throwaway stable-version fixture inside CI. No upload."""
from pathlib import Path
from zipfile import ZipFile, ZIP_DEFLATED
from io import BytesIO
import os, subprocess, sys
root = Path(os.environ['RUNNER_TEMP'])
assert os.environ['GITHUB_ACTIONS'] == 'true'
target = root/'feed'
target.mkdir()
archive = target/'pkg_bredcshortlinks-0.3.0.zip'
def promote(source):
    out = BytesIO()
    with ZipFile(source) as src, ZipFile(out,'w',ZIP_DEFLATED) as dst:
        for name in src.namelist():
            data = src.read(name)
            if name.endswith('.zip'):
                data = promote(BytesIO(data))
            elif name.endswith('.xml'):
                data = data.replace(b'0.3.0-beta10',b'0.3.0').replace(b'https://updates.invalid/shortlinks.xml', b'https://127.0.0.1:8199/shortlinks.xml')
            dst.writestr(name.replace('0.3.0-beta10','0.3.0'),data)
    return out.getvalue()
archive.write_bytes(promote(root/'stage.zip'))
xml = subprocess.check_output([sys.executable,str(Path(__file__).parents[1]/'package/prepare-feed.py'),str(archive)])
(target/'shortlinks.xml').write_bytes(xml.replace(b'https://github.com/bredcextensions/bredc_shortlinks/releases/download/v0.3.0/',b'https://127.0.0.1:8199/'))
