import hashlib, sys
from pathlib import Path
from xml.etree import ElementTree as ET

path = Path(sys.argv[1])
root = ET.parse(path).getroot()
assert root.tag == 'updates' and len(root) == 1
entry = root[0]
identity = {'package-updates.xml': ('pkg_bredcshortlinks','package','site'), 'updates.xml': ('com_bredcshortlinks','component','administrator')}[path.name]
assert tuple(entry.findtext(k) for k in ('element','type','client')) == identity
assert entry.findtext('version') == '0.3.1' and entry.findtext('tags/tag') == 'stable'
assert entry.findtext('downloads/downloadurl') == 'https://github.com/bredcextensions/bredc_shortlinks/releases/download/v0.3.1/pkg_bredcshortlinks-0.3.1.zip'
assert entry.findtext('sha256') == hashlib.sha256(Path('dist/pkg_bredcshortlinks-0.3.1.zip').read_bytes()).hexdigest()
