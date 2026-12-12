import os, subprocess, tempfile
from playwright.sync_api import sync_playwright
from pathlib import Path
with tempfile.TemporaryDirectory() as tmp, sync_playwright() as w:
 b=w.chromium.launch(executable_path=os.getenv('CHROMIUM'),args=['--no-sandbox'])
 p=b.new_page()
 for name in ['en-GB','nb-NO_yes','en-GB_yes_admin','nb-NO_yes_admin','en-GB_yes_admin_blocked']:
  file = Path(tmp) / (name + '.html')
  file.write_bytes(subprocess.check_output([os.getenv('PHP', 'php'), 'tests/dashboard.php', *name.split('_')]))
  p.goto(file.as_uri())
  if name.endswith('blocked'):
   assert 'Unknown user' in p.locator('.bsl-meta').inner_text()
   assert p.locator('[value=unblock]').count()==1
   assert p.locator('[value=disable]').count()==1
   assert p.locator('[data-copy]').count()==0
   continue
  if name.endswith('admin'):
   assert p.locator('.bsl-meta').inner_text().endswith('demo&user · 2026-12-12 UTC')
   assert 'COM_BREDCSHORTLINKS_' not in p.content().split('<section')[-1]
   p.add_style_tag(content='body { --body-bg:#161c24; --body-color:#edf3fa; background:var(--body-bg); color:var(--body-color); font:16px Arial; }')
   assert p.locator('.bsl-list').evaluate('el=>getComputedStyle(el).backgroundColor')=='rgb(22, 28, 36)'
   assert p.locator('[value=block]').count()==1
  for width in (1080,840,600,360):
   p.set_viewport_size(dict(width=width,height=800))
   assert p.evaluate('document.documentElement.scrollWidth<=innerWidth')
   if name.endswith('admin') and width==1080:
    assert p.locator('article').bounding_box()['height'] < 120
    assert p.locator('.bsl-actions').bounding_box()['height'] < 40
   assert p.locator('.bsl-count').inner_text().endswith('42')
   assert p.locator('[data-copy]').is_visible()
   p.locator('[data-copy]').click()
   p.locator('[role=status]').filter(has_text="cop" if name.startswith("en-GB") else "lenk").wait_for(timeout=1500)
   p.locator('[data-qr]').click()
   assert p.locator('canvas').is_visible()
   p.locator('[data-qr]').click()
   p.locator('[popovertarget^=bsl-edit]').first.click()
   assert p.locator('[value=edit]').is_visible()
   p.keyboard.press('Escape')
   if '_yes' in name:
    p.locator('[popovertarget^=bsl-delete]').first.click()
    assert p.locator('[name=confirm]').is_visible()
    assert not p.locator('[name=confirm]').is_checked()
    p.keyboard.press('Escape')
   else: assert p.locator('[value=delete]').count()==0
   print(name,width,'pass')
