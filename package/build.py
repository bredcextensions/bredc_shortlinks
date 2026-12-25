"""Run from the repository root. Assemble the testing package without modifying stable assets."""
from pathlib import Path
from zipfile import ZipFile, ZIP_DEFLATED
from hashlib import sha256
import xml.etree.ElementTree as ET

manifest = Path("package/pkg_bredcshortlinks.xml")
component, plugin = [Path("dist") / f.text for f in ET.parse(manifest).findall("files/file")]
assert sha256(component.read_bytes()).hexdigest() == "6372c021942d3260c452ee1332d7c44747aa62dde82eeb5a460cc07d2340b9eb"
src = Path("article-plugin")
version = ET.parse(manifest).findtext("version")
assert ET.parse(src/"bredcshortlinks.xml").findtext("version") == version
with ZipFile(plugin,"w",ZIP_DEFLATED) as z:
    for f in sorted(src.rglob("*")):
        if f.is_file():
            if f.suffix == ".xml":
                ET.parse(f)
            z.write(f,f.relative_to(src))
pkg = Path(f"dist/pkg_bredcshortlinks-{version}.zip")
with ZipFile(pkg,"w",ZIP_DEFLATED) as z:
    z.write(manifest,manifest.name)
    for f in (component,plugin):
        z.write(f,"packages/"+f.name)
for f in (component,plugin,pkg):
    with ZipFile(f) as z:
        assert not z.testzip()
    print(f,sha256(f.read_bytes()).hexdigest())
