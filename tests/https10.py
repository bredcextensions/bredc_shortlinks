"""Loopback TLS server for the isolated runner only."""
import os, ssl, http.server, pathlib
root = pathlib.Path(os.environ['RUNNER_TEMP'])
assert os.environ['GITHUB_ACTIONS']=='true'
os.chdir(root/'feed')
server = http.server.ThreadingHTTPServer(('127.0.0.1',8199), http.server.SimpleHTTPRequestHandler)
tls = ssl.SSLContext(ssl.PROTOCOL_TLS_SERVER)
tls.load_cert_chain(root/'stage.crt', root/'stage.key')
server.socket = tls.wrap_socket(server.socket, server_side=True)
server.serve_forever()
