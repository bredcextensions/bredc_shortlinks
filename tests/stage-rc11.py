"""Only disposable, fully verified TLS fixtures. No publish step."""
import os, sys, subprocess, hashlib, ssl, http.server, functools
from pathlib import Path
assert os.environ.get('GITHUB_ACTIONS') == 'true'
assert Path.cwd() == Path(os.environ['RUNNER_TEMP'])/'site'
out=Path('../rc11-web')
out.mkdir()
root='https://127.0.0.1:8785/'
tools=Path(os.environ['GITHUB_WORKSPACE'])/'package'
for version in ['0.3.0','0.3.1']:
    filename='pkg_bredcshortlinks-'+version+'.zip'
    subprocess.run([sys.executable,tools/'build-rc11.py',out/filename,'--version',version,'--fixture'],check=True)
    subprocess.run([sys.executable,tools/'verify-rc11.py',out/filename,version,'--fixture'],check=True)
    data=(out/filename).read_bytes()
    for kind,element,client in [('component','com_bredcshortlinks','administrator'),('package','pkg_bredcshortlinks','site')]:
        if kind=='component' and version!='0.3.0': continue
        (out/(kind+'.xml')).write_text(f'''<?xml version="1.0" encoding="utf-8"?>
<updates><update><name>BREDC Shortlinks</name><element>{element}</element><type>{kind}</type><client>{client}</client>
<version>{version}</version><downloads><downloadurl type="full" format="zip">{root}{filename}</downloadurl></downloads>
<sha256>{hashlib.sha256(data).hexdigest()}</sha256><tags><tag>stable</tag></tags>
<targetplatform name="joomla" version="6\\.[0-9]+"/></update></updates>''')

import runpy
release=runpy.run_path(str(tools/'release-dry-run.py'))
candidate=Path('../candidate')
release['prepare'](candidate)
release['verify'](candidate)
asset=release['filename']
mirror=out/'stable'
mirror.mkdir()
dest=mirror/'releases/download/v0.3.0'/asset
dest.parent.mkdir(parents=True)
blob=(candidate/asset).read_bytes()
def publish(data,interrupt=False):
    if dest.exists():
        if dest.read_bytes()!=data:
            raise FileExistsError(asset)
        return
    partial=dest.with_suffix('.partial')
    try:
        partial.write_bytes(data[:1024] if interrupt else data)
        if partial.read_bytes()!=blob:
            raise ValueError('Incomplete delivery')
        os.link(partial,dest)
    finally:
        partial.unlink(missing_ok=True)
try:
    publish(blob,True)
except ValueError:
    assert not dest.exists() and not list(mirror.glob('*.xml'))
else:
    raise AssertionError('Interrupted delivery accepted')
publish(blob)
publish(blob)
try:
    publish(b'wrong')
except FileExistsError:
    assert dest.read_bytes()==blob
else:
    raise AssertionError('Overwrite allowed')
for name,*_ in release['channels']:
    original=(candidate/name).read_bytes()
    (mirror/name).write_bytes(original.replace(release['download'].encode(),(root+dest.relative_to(out).as_posix()).encode()))
print('PASS interrupted delivery, identical retry and immutable asset',hashlib.sha256(blob).hexdigest())

class TestFeed(http.server.SimpleHTTPRequestHandler):
    def do_GET(self):
        if self.path in ('/stable/updates.xml','/stable/package-updates.xml') and Path('../detail-down').exists():
            self.send_error(503,'Controlled detail outage')
            return
        outages=Path('../remaining-errors')
        if self.path=='/stable/updates.xml' and outages.exists():
            n=int(outages.read_text())
            if n>0:
                outages.write_text(str(n-1))
                self.send_error(503,'Controlled discovery outage')
                return
        if self.path == '/component.xml' and Path('../simulate-unavailable').exists():
            self.send_error(503,'Disposable feed temporarily unavailable')
            return
        super().do_GET()

server=http.server.ThreadingHTTPServer(('127.0.0.1',8785),functools.partial(TestFeed,directory=str(out)))
ctx=ssl.SSLContext(ssl.PROTOCOL_TLS_SERVER)
ctx.load_cert_chain('../rc11.crt','../rc11.key')
server.socket=ctx.wrap_socket(server.socket,server_side=True)
server.serve_forever()
