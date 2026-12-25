"""Create a separate migration rehearsal ZIP. Never modify an installed site or publish."""
import io,sys,zipfile
from pathlib import Path
import xml.etree.ElementTree as ET
from urllib.parse import urlsplit

source,target = map(Path,sys.argv[1:3])
endpoint=sys.argv[3]
url=urlsplit(endpoint)
if url.scheme!='https' or not url.hostname or url.username or url.password or url.query or url.fragment:
    sys.exit('Provide a public HTTPS XML endpoint')
def repack(files):
    buffer=io.BytesIO()
    with zipfile.ZipFile(buffer,'w',zipfile.ZIP_DEFLATED) as z:
        for name,data in files.items():
            z.writestr(name,data)
    return buffer.getvalue()
def read(file):
    with zipfile.ZipFile(file) as z:
        return {name:z.read(name) for name in z.namelist()}
files=read(source)
pkg='pkg_bredcshortlinks.xml'
manifest=ET.fromstring(files[pkg])
if manifest.findtext('packagename')!='bredcshortlinks' or manifest.find('updateservers') is not None:
    sys.exit('Unexpected package')
if '-' in manifest.findtext('version') and not url.hostname.endswith('.invalid'):
    sys.exit('Prereleases may only use a non-resolving .invalid endpoint')
component='packages/'+manifest.find("files/file[@type='component']").text
child=read(io.BytesIO(files[component]))
xml=ET.fromstring(child['bredcshortlinks.xml'])
if xml.findtext('name')!='com_bredcshortlinks': sys.exit('Unexpected component')
xml.remove(xml.find('updateservers'))
child['bredcshortlinks.xml']=ET.tostring(xml,encoding='utf-8',xml_declaration=True)
files[component]=repack(child)
ET.SubElement(ET.SubElement(manifest,'updateservers'),'server',type='extension',priority='1',name='BREDC Shortlinks Package').text=endpoint
files[pkg]=ET.tostring(manifest,encoding='utf-8',xml_declaration=True)
with target.open('xb') as handle:
    handle.write(repack(files))
