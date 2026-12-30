"""Frontend editing on a disposable Joomla installation only."""
from pathlib import Path
import json, os, shutil
from playwright.sync_api import sync_playwright
root=Path(os.environ['RUNNER_TEMP'])
assert Path.cwd()==root/'site'
base='http://127.0.0.1:8135/index.php?'
with sync_playwright() as pw:
    engine=os.environ.get('MEMBER_BROWSER', 'chrome')
    if engine == 'firefox':
        browser=pw.firefox.launch()
    elif engine == 'chrome':
        chrome=shutil.which('google-chrome')
        assert chrome, 'Google Chrome is required for the default member check'
        browser=pw.chromium.launch(executable_path=chrome)
    else:
        raise ValueError('Unsupported MEMBER_BROWSER: '+engine)
    for editor,(aid,lid) in json.loads((root/'members.json').read_text()).items():
        page=browser.new_page()
        page.set_default_timeout(9000)
        page.goto(base+'option=com_users&view=login')
        form=page.locator('form').filter(has=page.locator('input[name=password]')).first
        form.locator('input[name=username]').fill('member'+editor)
        form.locator('input[name=password]').fill(os.environ['MEMBER_PASSWORD'])
        form.locator('input[name=password]').press('Enter')
        page.wait_for_load_state('networkidle')
        page.goto(base+f'option=com_content&task=article.edit&a_id={aid}')
        print(editor, page.title(),page.locator('body').inner_text()[:420])
        if os.environ.get('RESTRICTED'):
            page.locator('[data-submit-task="article.save"]').wait_for()
            if editor=='tinymce':
                page.frame_locator('#jform_articletext_ifr').locator('body').wait_for()
                page.get_by_role('button',name='CMS Content').click()
                assert not page.get_by_role('menuitem',name='BREDC Shortlinks').count()
                page.keyboard.press('Escape')
            else:
                page.locator('.cm-content').wait_for()
                assert not page.get_by_role('button',name='BREDC Shortlinks').count()
            assert not page.locator('[data-bredc-editor]').count()
            page.locator('[data-submit-task="article.save"]').click()
            page.wait_for_load_state('networkidle')
            assert not page.locator('[data-submit-task="article.save"]').count()
            page.goto(base+f'option=com_content&view=article&id={aid}')
            assert page.get_by_role('link',name='Båt & sjø',exact=True).count()==1
            print('PASS restricted member retains article editing without Shortlinks controls',editor)
            page.close()
            continue
        assert page.locator('[data-bredc-editor]').count()==1
        def picker():
            if editor=='tinymce':
                page.get_by_role('button',name='CMS Content').click()
                page.get_by_role('menuitem',name='BREDC Shortlinks').click()
            else:
                page.get_by_role('button',name='BREDC Shortlinks').click()
            page.locator('dialog select').wait_for()
        if editor=='codemirror':
            page.locator('.cm-content').click()
        else:
            page.frame_locator('#jform_articletext_ifr').locator('body').click()
        kb=page.keyboard
        kb.press('Control+End')
        kb.press('Enter')
        kb.insert_text('Båt & sjø')
        kb.press('Shift+Home')
        picker()
        assert page.get_by_role('dialog',name='BREDC Shortlinks').count()==1
        assert page.get_by_role('combobox',name='Short link',exact=True).count()==1
        assert page.get_by_role('textbox',name='Link text (optional)',exact=True).count()==1
        assert page.locator('dialog input').input_value()=='Båt & sjø'
        kb.press('Escape')
        page.locator('dialog').wait_for(state='detached')
        picker()
        assert page.locator('dialog select:focus').count()==1
        page.get_by_role('button',name='Insert into article',exact=True).click()
        kb.press('Control+End')
        kb.press('Enter')
        picker()
        page.get_by_role('button',name='Insert short URL',exact=True).click()
        page.locator('[data-submit-task="article.save"]').click()
        page.wait_for_load_state('networkidle')
        print('save',page.title(),page.locator('body').inner_text()[:220])
        page.goto(base+f'option=com_content&view=article&id={aid}')
        a=page.get_by_role('link',name='Båt & sjø',exact=True)
        assert 'rc-'+editor in a.get_attribute('href')
        assert 'rc-'+editor in page.locator('body').inner_text()
        print('PASS Registered frontend',engine,editor)
        page.close()
    browser.close()
