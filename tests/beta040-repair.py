"""Exercise the real editor script with an in-memory Joomla editor adapter."""
from pathlib import Path
import shutil
from playwright.sync_api import sync_playwright

script = Path("article-plugin/media/js/editor.js").read_text()
adapter = """window.mockApi = {JoomlaEditor:{get:()=>({
 getValue:()=>document.querySelector('textarea').value,
 setValue:v=>document.querySelector('textarea').value=v
})}};"""
fixture = """<form>
<textarea id="article" name="jform[articletext]"></textarea>
<input type="hidden" name="jform[bredc_detect]">
<div data-bredc-editor data-root="https://demo.test/">
<div data-broken></div><div data-found data-error="error"></div>
<div data-plan data-stale="stale" data-restored="restored">
<button type="button" data-undo hidden>Undo</button>
<section data-review hidden><ul data-changes></ul>
<button type="button" data-apply>Apply</button>
<button type="button" data-cancel>Cancel</button></section>
<div data-feedback></div></div>
<ul><li data-id="26" data-state="disabled" data-blocked="0"
 data-linked-url="https://example.org/source" data-route="https://demo.test/link/demo">
<span data-uses></span><button type="button" data-fix>Repair</button>
<input type="checkbox" name="jform[bredc_saved][]"></li></ul></div></form>"""
original = ('<p><a href="link/demo">Label</a> https://demo.test/link/demo '
            '{bredcshortlinks id 26 text="Text"}</p>'
            '<pre>{bredcshortlinks id 26}</pre>{bredcshortlinks id 33}')
with sync_playwright() as pw:
    browser = pw.chromium.launch(executable_path=shutil.which("google-chrome") or shutil.which("chromium"))
    for width in [375, 1024]:
        p = browser.new_page(viewport={"width":width,"height":720})
        p.set_default_timeout(3000)
        p.set_content(fixture)
        area = p.locator("textarea")
        area.fill(original)
        p.add_script_tag(content=adapter + script.replace("import('editor-api')","Promise.resolve(window.mockApi)"))
        def press(name):
            p.get_by_role("button",name=name,exact=True).click()
        press("Repair")
        assert area.input_value()==original and "source" in p.locator("[data-changes]").inner_text()
        press("Cancel")
        assert area.input_value()==original
        press("Repair")
        area.fill(original+" changed")
        press("Apply")
        assert area.input_value()==original+" changed" and p.locator("[data-feedback]").inner_text()=="stale"
        area.fill(original)
        press("Repair")
        press("Apply")
        result=area.input_value()
        assert result.count("https://example.org/source")==3 and result.endswith('<pre>{bredcshortlinks id 26}</pre>{bredcshortlinks id 33}'),result
        press("Undo")
        assert area.input_value()==original
        press("Repair")
        press("Apply")
        area.fill("later edit")
        press("Undo")
        assert area.input_value()=="later edit"
        print("PASS preview, cancel, stale apply, repair, undo and stale undo",width)
        p.evaluate('''() => {
          const row = document.querySelector('[data-id]');
          row.dataset.state = 'active';
          const field = document.createElement('input');
          field.dataset.linkId = '26';
          field.dataset.shortUrl = row.dataset.route;
          row.append(field);
          for (const type of ['tinymce','codemirror']) {
            let value = '';
            const editor = {getValue:()=>'',getType:()=>type,replaceSelection:v=>{value=v;}};
            const point = {source:'',restore:()=>true};
            if (!insertLink(editor,point,field,'Fjord & fjell',false)) throw Error('Insertion failed');
            const node = document.createElement('div');
            node.innerHTML=value;
            if (node.innerHTML !== '{bredcshortlinks id 26 text="Fjord &amp; fjell"}') throw Error(node.innerHTML);
            if (insertLink(editor,{...point, source:'old'},field,'x',false)) throw Error('stale');
            if (!insertLink(editor,point,field,'Visit Ålesund',true)) throw Error('URL');
            node.innerHTML=value;
            if (node.querySelector('a').textContent !== 'Visit Ålesund') throw Error('selection');
          }
        }''')
        print('PASS label serialisation and stale selection',width)
        p.close()
    browser.close()
