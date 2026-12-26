"""Run only against the new disposable installation on the GitHub runner."""
import csv, io, os, shutil
from pathlib import Path
from playwright.sync_api import sync_playwright

assert Path.cwd() == Path(os.environ["RUNNER_TEMP"])/"site"
admin = "http://127.0.0.1:8135/administrator/"
with sync_playwright() as pw:
    browser = pw.chromium.launch(executable_path=shutil.which("google-chrome"))
    page = browser.new_page(accept_downloads=True)
    page.set_default_timeout(12000)
    page.goto(admin+"index.php")
    page.locator('input[name=username]').fill('testoperator')
    page.locator('input[name=passwd]').fill(os.environ['FIXTURE_PASSWORD'])
    page.locator('input[name=passwd]').press("Enter")
    page.wait_for_selector("input[name=passwd]",state="detached")
    page.locator('a[href*="com_content"]').first.wait_for(state="attached")
    page.wait_for_load_state('networkidle')
    page.on("framenavigated",lambda f: print("navigation",f.url.split("?")[0]) if f==page.main_frame else None)
    page.on('response',lambda r: print('asset',r.status,r.url.split('?')[0]) if 'dashboard.js' in r.url or 'qrcode.js' in r.url else None)
    page.goto(admin+"index.php?option=com_bredcshortlinks&q=bulk-&bsl_domain=example.org&bsl_sort=alias")
    export = page.get_by_role("button",name="Export filtered CSV (14)")
    with page.expect_download() as download:
        export.click()
    result = download.value
    assert result.suggested_filename.startswith("shortlinks-") and result.suggested_filename.endswith(".csv")
    data = result.path().read_bytes()
    assert data.startswith(b'\xef\xbb\xbf')
    records = list(csv.DictReader(io.StringIO(data.decode('utf-8-sig'))))
    assert [r["Alias"] for r in records] == [f"bulk-{n:02}" for n in range(14)]
    assert records[0]["Title"]=="'=1+1" and records[1]["Title"]=='Ålesund, "Vest"'
    assert all(row["Short URL"].startswith("http://127.0.0.1:8135/") for row in records)
    print("PASS web download, 14 rows across two pages, quoting, accented characters and short URLs")
    from PIL import Image
    import zxingcpp, cairosvg
    card = page.locator('article[aria-label="bulk-00"]')
    qr=card.locator('[data-qr]')
    qr.focus()
    page.keyboard.press('Enter')
    assert card.locator('[data-size]:focus').count()==1
    page.keyboard.press('Escape')
    assert qr.get_attribute('aria-expanded')=='false' and card.locator('[data-qr]:focus').count()==1
    page.keyboard.press('Space')
    assert card.locator('canvas[role=img]').get_attribute('aria-label')
    assert card.locator('[data-size]').input_value() == '512'
    for px in (256,512,1024):
        card.locator('[data-size]').select_option(str(px))
        for ext in ('png','svg'):
            with page.expect_download() as dl:
                card.locator(f'a[download$=".{ext}"]').click()
            raw=dl.value.path().read_bytes()
            if ext=='svg':
                raw=cairosvg.svg2png(bytestring=raw)
            image=Image.open(io.BytesIO(raw))
            assert image.size==(px,px) and zxingcpp.read_barcode(image).text==records[0]['Short URL']
    print("PASS all six QR downloads decoded")
    page.goto(admin+"index.php?option=com_bredcshortlinks&q=bulk-11")
    page.locator('article[aria-label="bulk-11"] a',has_text='Trash').click()
    page.locator('input[name=confirm]').check()
    page.get_by_role('button',name='Move to trash').click()
    page.locator('summary',has_text='Trash').click()
    for _ in range(2):
        if page.locator('details form',has_text='bulk-11').count(): break
        page.locator('a[href*="trash_before="]').click()
        page.wait_for_load_state()
    page.locator('details form',has_text='bulk-11').get_by_role('button',name='Restore disabled').click()
    page.get_by_text('Link updated',exact=True).wait_for()
    page.goto(admin+"index.php?option=com_actionlogs")
    assert 'moved shortlink #' in page.inner_text('body') and 'restored shortlink #' in page.inner_text('body')
    print("PASS audit trail")
    browser.close()
