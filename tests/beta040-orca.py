"""Read the disposable dashboard with Orca. Keep debug output private and transient."""
import os, shutil, subprocess, tempfile, time
from pathlib import Path
from playwright.sync_api import sync_playwright

assert Path.cwd()==Path(os.environ['RUNNER_TEMP'])/'site'
base='http://127.0.0.1:8135/administrator/index.php'
os.environ['ACCESSIBILITY_ENABLED']='1'
os.environ['GTK_MODULES']='gail:atk-bridge'
subprocess.run(['gsettings','set','org.gnome.desktop.interface','toolkit-accessibility','true'],check=True)
with sync_playwright() as pw, tempfile.TemporaryDirectory() as tmp:
    browser=pw.chromium.launch(headless=False,executable_path=shutil.which('google-chrome'),
        args=['--force-renderer-accessibility'])
    page=browser.new_page()
    page.goto(base)
    page.locator('input[name=username]').fill('testoperator')
    page.locator('input[name=passwd]').fill(os.environ['FIXTURE_PASSWORD'])
    page.locator('input[name=passwd]').press('Enter')
    page.locator('a[href*="com_content"]').first.wait_for(state='attached')
    page.wait_for_load_state('networkidle')
    page.goto(base+'?option=com_bredcshortlinks&q=bulk-00')
    page.bring_to_front()
    log=Path(tmp)/'reader.log'
    proc=subprocess.Popen(['orca','--replace','--debug-file='+str(log),'--debug'],cwd=tmp)
    try:
        time.sleep(5)
        assert proc.poll() is None, 'Orca failed to start'
        card=page.locator('article[aria-label="bulk-00"]')
        card.locator('[data-copy]').focus()
        time.sleep(1)
        card.locator('[data-qr]').focus()
        time.sleep(1)
        page.keyboard.press('Enter')
        time.sleep(1)
        card.locator('[data-svg]').focus()
        time.sleep(1)
        page.keyboard.press('Escape')
        time.sleep(1)
        assert card.locator('[data-qr]:focus').count()==1
        speech=[line.lower() for line in log.read_text(errors='replace').splitlines()
                if 'speech output' in line.lower() or 'speak utterance' in line.lower()]
        print('Orca speech records',len(speech))
        for phrase in ['qr code','bulk-00','printable svg']:
            assert any(phrase in line for line in speech),phrase
        print('PASS Orca announced QR action, alias and printable SVG')
    finally:
        proc.terminate()
        proc.wait(timeout=10)
        browser.close()
