import os, subprocess, tempfile
from playwright.sync_api import sync_playwright
from pathlib import Path
with tempfile.TemporaryDirectory() as tmp, sync_playwright() as w:
 b=w.chromium.launch(executable_path=os.getenv('CHROMIUM'),args=['--no-sandbox'])
 p=b.new_page()
 for name in ['en-GB','nb-NO_yes','en-GB_yes_admin']:
  file = Path(tmp) / (name + '.html')
  file.write_bytes(subprocess.check_output([os.getenv('PHP', 'php'), 'tests/dashboard.php', *name.split('_')]))
  p.goto(file.as_uri())
  if name.endswith('admin'):
   assert p.locator('[value=block]').count()==1
   continue
  for width in (840,360):
   p.set_viewport_size(dict(width=width,height=800))
   assert p.evaluate('document.documentElement.scrollWidth<=innerWidth')
   assert p.locator('.bsl-count').inner_text().endswith('42')
   assert p.locator('[data-copy]').is_visible()
   p.locator('[data-copy]').click()
   p.locator('[role=status]').filter(has_text="cop" if name=="en-GB" else "lenk").wait_for(timeout=1500)
   p.locator('[data-qr]').click()
   assert p.locator('canvas').is_visible()
   p.locator('[data-qr]').click()
   p.locator('[popovertarget^=bsl-edit]').first.click()
   assert p.locator('[value=edit]').is_visible()
   p.keyboard.press('Escape')
   if name.startswith('nb'):
    p.locator('[popovertarget^=bsl-delete]').first.click()
    assert p.locator('[name=confirm]').is_visible()
    assert not p.locator('[name=confirm]').is_checked()
    p.keyboard.press('Escape')
   else: assert p.locator('[value=delete]').count()==0
   print(name,width,'pass')
