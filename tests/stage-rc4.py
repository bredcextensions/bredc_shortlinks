"""Build disposable stable-shaped archives and feeds for the runner only."""
import hashlib, io, os, sys, zipfile
from pathlib import Path
import xml.etree.ElementTree as ET
assert os.environ.get('GITHUB_ACTIONS') == 'true'
assert Path.cwd() == Path(os.environ['RUNNER_TEMP'])/'site'
out=Path('../rc4-web')
out.mkdir()
root='http://127.0.0.1:8784/'
legacy='https://raw.githubusercontent.com/bredcextensions/bredc_shortlinks/main/updates.xml'
target=legacy.replace('updates.xml','package-updates.xml')
def repack(path,version):
    buf=io.BytesIO()
    with zipfile.ZipFile(path) as src, zipfile.ZipFile(buf,'w',zipfile.ZIP_DEFLATED) as dest:
        for name in src.namelist():
            data=src.read(name)
            if name.endswith('.zip'):
                data=repack(io.BytesIO(data),version)
            elif name=='script.php' and b'private const LEGACY' in data:
                data=data.replace(legacy.encode(),(root+'component.xml').encode()).replace(target.encode(),(root+'package.xml').encode())
            elif name.endswith('.xml'):
                data=data.replace(b'0.3.0-RC4',version.encode())
                if name in ('pkg_bredcshortlinks.xml','bredcshortlinks.xml'):
                    xml=ET.fromstring(data)
                    if xml.get('type')=='component':
                        xml.remove(xml.find('updateservers'))
                    elif xml.get('type')=='package':
                        ET.SubElement(ET.SubElement(xml,'updateservers'),'server',type='extension',priority='1',name='BREDC Shortlinks Package').text=root+'package.xml'
                    data=ET.tostring(xml,encoding='utf-8',xml_declaration=True)
            dest.writestr(name.replace('0.3.0-RC4',version),data)
    return buf.getvalue()
for version in ['0.3.0','0.3.1']:
    data=repack(sys.argv[1],version)
    filename='pkg_bredcshortlinks-'+version+'.zip'
    (out/filename).write_bytes(data)
    for kind,element,client in [('component','com_bredcshortlinks','administrator'),('package','pkg_bredcshortlinks','site')]:
        if kind=='component' and version!='0.3.0': continue
        (out/(kind+'.xml')).write_text(f'''<?xml version="1.0" encoding="utf-8"?>
<updates><update><name>BREDC Shortlinks</name><element>{element}</element><type>{kind}</type><client>{client}</client>
<version>{version}</version><downloads><downloadurl type="full" format="zip">{root}{filename}</downloadurl></downloads>
<sha256>{hashlib.sha256(data).hexdigest()}</sha256><tags><tag>stable</tag></tags>
<targetplatform name="joomla" version="6\\.[0-9]+"/></update></updates>''')
