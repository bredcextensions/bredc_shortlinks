"""Only disposable, fully verified TLS fixtures. No publish step."""
import os, sys, subprocess, hashlib, ssl, http.server, functools
from pathlib import Path
assert os.environ.get('GITHUB_ACTIONS') == 'true'
assert Path.cwd() == Path(os.environ['RUNNER_TEMP'])/'site'
out=Path('../rc7-web')
out.mkdir()
root='https://127.0.0.1:8785/'
tools=Path(os.environ['GITHUB_WORKSPACE'])/'package'
for version in ['0.3.0','0.3.1']:
    filename='pkg_bredcshortlinks-'+version+'.zip'
    subprocess.run([sys.executable,tools/'build-rc7.py',out/filename,'--version',version,'--fixture'],check=True)
    subprocess.run([sys.executable,tools/'verify-rc7.py',out/filename,version,'--fixture'],check=True)
    data=(out/filename).read_bytes()
    for kind,element,client in [('component','com_bredcshortlinks','administrator'),('package','pkg_bredcshortlinks','site')]:
        if kind=='component' and version!='0.3.0': continue
        (out/(kind+'.xml')).write_text(f'''<?xml version="1.0" encoding="utf-8"?>
<updates><update><name>BREDC Shortlinks</name><element>{element}</element><type>{kind}</type><client>{client}</client>
<version>{version}</version><downloads><downloadurl type="full" format="zip">{root}{filename}</downloadurl></downloads>
<sha256>{hashlib.sha256(data).hexdigest()}</sha256><tags><tag>stable</tag></tags>
<targetplatform name="joomla" version="6\\.[0-9]+"/></update></updates>''')

class TestFeed(http.server.SimpleHTTPRequestHandler):
    def do_GET(self):
        if self.path == '/component.xml' and Path('../simulate-unavailable').exists():
            self.send_error(503,'Disposable feed temporarily unavailable')
            return
        super().do_GET()

server=http.server.ThreadingHTTPServer(('127.0.0.1',8785),functools.partial(TestFeed,directory=str(out)))
ctx=ssl.SSLContext(ssl.PROTOCOL_TLS_SERVER)
ctx.load_cert_chain('../rc7.crt','../rc7.key')
server.socket=ctx.wrap_socket(server.socket,server_side=True)
server.serve_forever()
