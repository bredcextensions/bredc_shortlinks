"""Print candidate XML for a future stable package. Never publish or register a feed."""
from pathlib import Path
import hashlib, re, sys, zipfile
import xml.etree.ElementTree as ET

archive = Path(sys.argv[1])
with zipfile.ZipFile(archive) as z:
    manifest = ET.fromstring(z.read('pkg_bredcshortlinks.xml'))
    version = manifest.findtext('version')
    if not re.fullmatch(r'\d+\.\d+\.\d+',version or ''):
        sys.exit('Only stable versions are eligible.')
    if archive.name != f'pkg_bredcshortlinks-{version}.zip' or manifest.findtext('packagename') != 'bredcshortlinks':
        sys.exit('Wrong package name')
    if z.testzip() or len(set(z.namelist())) != len(z.namelist()):
        sys.exit('Invalid archive')
    for child in manifest.findall('files/file'):
        if 'packages/'+child.text not in z.namelist():
            sys.exit('Missing package member')
root = ET.Element('updates')
entry = ET.SubElement(root,'update')
for key,value in dict(name='BREDC Shortlinks',element='pkg_bredcshortlinks',type='package',client='site',version=version).items():
    ET.SubElement(entry,key).text = value
url = ET.SubElement(ET.SubElement(entry,'downloads'),'downloadurl',type='full',format='zip')
url.text = f'https://github.com/bredcextensions/bredc_shortlinks/releases/download/v{version}/{archive.name}'
ET.SubElement(entry,'sha256').text = hashlib.sha256(archive.read_bytes()).hexdigest()
ET.SubElement(entry,'tags').append(ET.Element('tag'))
entry.find('tags/tag').text = 'stable'
ET.SubElement(entry,'targetplatform',name='joomla',version=r'6\.[0-9]+')
ET.indent(root)
print(ET.tostring(root,encoding='unicode'))
