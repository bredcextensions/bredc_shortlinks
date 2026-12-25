"""Build and check the proposed release entirely offline. Never upload or update refs."""
import hashlib, json, subprocess, sys, tempfile
from pathlib import Path
from xml.etree import ElementTree as ET

base = Path(__file__).resolve().parents[1]
tools = base / 'package'
version = '0.3.0'
filename = f'pkg_bredcshortlinks-{version}.zip'
download = f'https://github.com/bredcextensions/bredc_shortlinks/releases/download/v{version}/{filename}'
channels = [('package-updates.xml','pkg_bredcshortlinks','package','site'),
            ('updates.xml','com_bredcshortlinks','component','administrator')]

def run(*args):
    subprocess.run([sys.executable, *args], check=True)

def prepare(dest):
    dest.mkdir()
    archive = dest / filename
    run(tools/'build-rc10.py',archive,'--version',version)
    run(tools/'verify-rc10.py',archive,version)
    digest = hashlib.sha256(archive.read_bytes()).hexdigest()
    for name,element,kind,client in channels:
        root = ET.Element('updates')
        entry = ET.SubElement(root,'update')
        for key,value in [('name','BREDC Shortlinks'),('element',element),('type',kind),
                          ('client',client),('version',version),('sha256',digest)]:
            ET.SubElement(entry,key).text=value
        ET.SubElement(ET.SubElement(entry,'downloads'),'downloadurl',type='full',format='zip').text=download
        ET.SubElement(ET.SubElement(entry,'tags'),'tag').text='stable'
        ET.SubElement(entry,'targetplatform',name='joomla',version=r'6\.[0-9]+')
        ET.indent(root)
        ET.ElementTree(root).write(dest/name,encoding='utf-8',xml_declaration=True)

def verify(dest):
    for name,element,kind,client in channels:
        root=ET.parse(dest/name).getroot()
        if root.tag!='updates' or len(root)!=1 or root[0].tag!='update':
            raise ValueError(name)
        entry=root[0]
        values=[entry.findtext(k) for k in ['element','type','client','version','tags/tag']]
        urls=entry.findall('downloads/downloadurl')
        if values != [element,kind,client,'0.3.0','stable'] or len(urls)!=1 or urls[0].attrib!={'type':'full','format':'zip'} or urls[0].text!=download:
            raise ValueError('Wrong feed identity or URL')
        if entry.findtext('sha256')!=hashlib.sha256((dest/filename).read_bytes()).hexdigest():
            raise ValueError('Wrong download checksum')
        if entry.find('targetplatform').attrib!={'name':'joomla','version':r'6\.[0-9]+'}:
            raise ValueError('Unexpected Joomla range')

if __name__ == '__main__':
  with tempfile.TemporaryDirectory() as tmp:
    a,b = Path(tmp)/'first',Path(tmp)/'second'
    for directory in (a,b):
        prepare(directory)
        verify(directory)
    for name in (filename,'package-updates.xml','updates.xml'):
        data=(a/name).read_bytes()
        if data!=(b/name).read_bytes():
            raise ValueError('Non-reproducible '+name)
        print('DRY RUN',name,hashlib.sha256(data).hexdigest())
    for name,*_ in channels:
        feed=b/name
        for field in ('element','type','client','version','tags/tag','downloads/downloadurl','sha256','targetplatform','format'):
            tree=ET.parse(a/name)
            if field=='targetplatform':
                tree.find('update/targetplatform').set('version','wrong')
            elif field=='format':
                tree.find('update/downloads/downloadurl').set('format','wrong')
            else:
                tree.find('update/'+field).text='wrong'
            tree.write(feed)
            try:
                verify(b)
            except ValueError:
                continue
            raise RuntimeError('Accepted bad '+name+': '+field)
        feed.write_bytes((a/name).read_bytes())
    verify(b)
    print('PASS both feeds, repeat build, 18 invalid feed cases. No publication.')
