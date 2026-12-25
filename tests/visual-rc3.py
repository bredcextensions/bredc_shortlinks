import json,re,html
from playwright.sync_api import sync_playwright
from pathlib import Path
import base64,shutil
c={str(k):k.read_text() for k in Path('article-plugin').rglob('*') if k.suffix in ('.js','.ini')}
js=c['article-plugin/media/js/editor.js'].split('function scan(')[0]
with sync_playwright() as pw:
 b=pw.chromium.launch(executable_path=shutil.which('google-chrome'))
 for lang in ['nb-NO','en-GB']:
  tr=dict(re.findall(r'PLG_CONTENT_BREDCSHORTLINKS_(\w+)="(.*)"',c[f'article-plugin/language/{lang}/plg_content_bredcshortlinks.ini']))
  for width in [375,960]:
   p=b.new_page(viewport={'width':width,'height':680})
   p.set_content("""<style>body{font:16px/1.5 sans-serif;margin:18px}aside{padding:14px;background:#fff3cd;color:#624700;overflow-wrap:anywhere}summary{margin:12px 0;cursor:pointer}button{margin:12px 0;padding:9px}</style><form><section><div id="box" data-root="https://demo.test/" data-samples='["https://demo.test/link/bredc-route-sample"]' """+' '.join('data-'+k.lower()+'="'+html.escape(tr[k])+'"' for k in ['REPAIR','MISSING','UNLINKED'])+'><aside data-broken></aside><button>'+tr['SCAN']+'</button>'+''.join(f'<div hidden data-linked-url="https://original.test/{i}" data-route="https://demo.test/link/abc{i}" data-id="{i}" data-blocked="{int(i==2)}" data-state="{state}"></div>' for i,state in enumerate(['active','disabled','disabled','deleted']))+'</div></section></form>')
   p.add_script_tag(content=js)
   v=p.evaluate("""() => collect(document.querySelector('#box'),'<a href="/link/abc1">Go</a> {bredcshortlinks id 2} {bredcshortlinks id 3} {bredcshortlinks id 9 text="Link"} https://demo.test/link/other https://example.org/article')""")
   assert v==['https://example.org/article'],v
   p.locator('summary').click()
   text=p.locator('aside').inner_text()
   assert all(x in text for x in ['#1','#2','#3','#9','/other','original.test/1']) and text.count('original.test')==1
   assert p.evaluate('document.body.scrollWidth<=innerWidth')
   if lang=='nb-NO':print('RC3IMG'+str(width)+'='+base64.b64encode(p.screenshot(type='jpeg',quality=75)).decode())
   assert p.evaluate("""() => collect(document.querySelector('#box'),'<code>{bredcshortlinks id 9}</code> https://demo.test/link/abc0').length===0 && document.querySelector('aside').hidden""")
   print(lang,width,'PASS')
