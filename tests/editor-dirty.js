// Exercise the real Alpine controller without opening a browser or accessing site data.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const source = fs.readFileSync(path.join(__dirname, '../views/livewire/course-workspace.blade.php'), 'utf8');
const state = source.match(/x-data="([\s\S]*?)"\s+x-bind:data-evo-form-dirty/)[1];

function workspace(initial = 'Lecture notes', { tiny = true, defaultValue = initial } = {}) {
    const fields = [{ id: 'content', defaultValue, value: defaultValue,
        getAttribute: () => 'modalData.content' }];
    const form = { querySelectorAll: () => fields };
    const editor = { changed: false, html: '<p>Lecture notes</p>',
        isDirty() { return this.changed; }, getContent() { return this.html; } };
    const window = { tinymce: { active: tiny ? editor : null, get() { return this.active; } } };
    const data = { title: 'Lecture', content: initial, published: true };
    const calls = [];
    let component;
    const wire = {
        entangle: () => JSON.parse(JSON.stringify(data)),
        async set(model, value) {
            calls.push(['set', model, value]);
            component.modalData[model.slice(10)] = value;
        },
        async requestOpen(selection, id) {
            calls.push(['open', selection, id]);
            this.pendingNavigation = JSON.stringify(component.modalData) !== JSON.stringify(component.cleanData)
                ? { selection, id } : null;
        },
        async requestSettings(section, locale) { return this.requestOpen(section, locale); },
        async selectModalEditor(fieldId, editor) { calls.push(['editor', fieldId, editor]); },
    };
    const attributes = new Map();
    const surface = { querySelector: () => form,
        querySelectorAll: () => [], contains: value => value === surface || value === form,
        getAttribute: () => 'Unsaved changes',
        setAttribute: (name, value) => attributes.set(name, value) };
    const events = [], otherForms = [], ticks = [];
    const document = { querySelectorAll: () => otherForms,
        dispatchEvent(event) { events.push(event.type); } };
    const CustomEvent = function (type, options) { this.type = type; this.detail = options.detail; };
    component = vm.runInNewContext(`(${state})`, { $wire: wire, window, document, CustomEvent });
    component.$el = { closest: () => surface };
    component.$nextTick = callback => ticks.push(callback);
    return { component, wire, editor, field: fields[0], calls, window, document, surface, attributes, events, otherForms,
        flush() { while (ticks.length) ticks.shift()(); } };
}

(async () => {
    const untouched = workspace();
    assert.equal(untouched.component.dirty(), false, 'TinyMCE paragraph wrapping is not a user edit');
    await untouched.component.go('module', 1);
    assert.equal(untouched.wire.pendingNavigation, null, 'Opening and leaving a lecture needs no confirmation');
    assert.equal(untouched.component.modalData.content, 'Lecture notes', 'Untouched source stays byte exact');
    assert.equal(untouched.calls.filter(call => call[0] === 'set').length, 0);

    const edited = workspace();
    edited.component.dirty(); // Initial binding captures the source before editor interactions.
    edited.editor.changed = true;
    edited.editor.html = '<p><strong>New notes</strong></p>';
    assert.equal(edited.component.dirty(), true, 'Unsynchronized rich text still triggers the unload guard');
    await edited.component.goSettings('general', 'uk');
    assert.ok(edited.wire.pendingNavigation, 'Actual content edits still block navigation');
    assert.equal(edited.component.modalData.content, '<p><strong>New notes</strong></p>', 'Formatting edits are preserved');
    edited.editor.changed = false;
    edited.editor.html = '<p>Lecture notes</p>';
    await edited.component.go('module', 1);
    assert.equal(edited.wire.pendingNavigation, null, 'Undoing all changes restores clean navigation');
    assert.equal(edited.component.modalData.content, 'Lecture notes');

    const changedBeforeFirstRead = workspace();
    changedBeforeFirstRead.editor.changed = true;
    changedBeforeFirstRead.editor.html = '<p>First edit</p>';
    await changedBeforeFirstRead.component.syncEditorValues();
    assert.equal(changedBeforeFirstRead.component.modalData.content, '<p>First edit</p>');
    changedBeforeFirstRead.editor.changed = false;
    await changedBeforeFirstRead.component.syncEditorValues();
    assert.equal(changedBeforeFirstRead.component.modalData.content, '<p>First edit</p>', 'TinyMCE save resets its dirty flag without discarding the pending payload');

    const empty = workspace('');
    empty.editor.html = '<p><br data-mce-bogus="1"></p>';
    assert.equal(empty.component.dirty(), false, 'An untouched empty editor stays clean despite its filler markup');
    const clear = workspace();
    clear.editor.changed = true;
    clear.editor.html = '<p><br></p>';
    await clear.component.syncEditorValues();
    assert.equal(clear.component.modalData.content, '', 'Deleting real content remains an edit');
    assert.equal(clear.component.dirty(), true);
    clear.editor.html = '<p>&nbsp;</p>';
    await clear.component.syncEditorValues();
    assert.equal(clear.component.modalData.content, '', 'A non-breaking space filler remains empty');

    const endings = workspace('Line one\r\nLine two', { defaultValue: 'Line one\nLine two' });
    await endings.component.syncEditorValues();
    assert.equal(endings.component.modalData.content, 'Line one\r\nLine two', 'Textarea newline normalization is not an edit');

    const plain = workspace('Original', { tiny: false });
    plain.field.value = 'Changed in source mode';
    await plain.component.syncEditorValues();
    assert.equal(plain.component.modalData.content, 'Changed in source mode');
    plain.window.tinymce.active = plain.editor;
    plain.editor.html = '<p>Changed in source mode</p>';
    await plain.component.syncEditorValues();
    assert.equal(plain.component.modalData.content, 'Changed in source mode', 'Switching to a clean editor preserves unsaved source edits');
    assert.equal(plain.component.dirty(), true);
    plain.component.cleanData = JSON.parse(JSON.stringify(plain.component.modalData));
    assert.equal(plain.component.dirty(), false, 'Saved source remains clean after an editor switch');

    const saved = workspace();
    saved.component.dirty();
    saved.editor.changed = true;
    saved.editor.html = '<p>Saved edit</p>';
    await saved.component.syncEditorValues();
    saved.component.cleanData = JSON.parse(JSON.stringify(saved.component.modalData));
    assert.equal(saved.component.dirty(), false, 'Saving rich text establishes the new clean snapshot');
    saved.editor.changed = false;
    await saved.component.syncEditorValues();
    assert.equal(saved.component.dirty(), false, 'TinyMCE save cannot restore the old source after a successful save');
    saved.editor.html = '<p>Lecture notes</p>';
    await saved.component.syncEditorValues();
    assert.equal(saved.component.dirty(), true, 'Undoing to the original after saving remains a real edit');

    const otherFields = workspace();
    await otherFields.component.syncFormValues({target:{type:'text',value:'Changed title',getAttributeNames:()=>['wire:model.blur'],getAttribute:()=> 'modalData.title'}});
    assert.equal(otherFields.component.dirty(), true, 'Other form fields still participate in dirty detection');
    assert.equal(otherFields.window.documentDirty, true, 'Ordinary field input immediately reaches the manager flag before blur');

    const alternate = workspace('Lecture notes', {tiny:false});
    alternate.field.dataset = {dtuiEditorId:'alternate'};
    alternate.component.workspaceElement = alternate.surface;
    alternate.component.$el = {closest:()=>null}; // A completed callback can belong to a detached old form.
    let alternateHtml='<p>Lecture notes</p>';
    alternate.window.dTuiEditorInstances={alternate:{}};
    alternate.window.dTuiEditor={getValue:()=>alternateHtml};
    assert.equal(alternate.component.dirty(),false,'Alternative editor normalization preserves an untouched raw payload');
    alternateHtml='<p>Changed in the alternative editor</p>';
    await alternate.component.switchWorkspaceEditor('content','eTinyMCE');
    assert.equal(alternate.component.modalData.content,alternateHtml,'Alternative editor content synchronizes before switching');
    assert.deepEqual(alternate.calls.map(call=>call[0]),['set','editor'],'Content update precedes the server editor-selection action');
    alternate.component.syncManagerDirty(true);
    assert.equal(alternate.window.documentDirty,true,'Detached form callbacks use the stable workspace root');

    const manager = workspace();
    manager.window.documentDirty = true; // Native rich editors set the legacy manager flag.
    const formAttributes = new Map([['data-evo-form-dirty', 'true']]);
    manager.surface.querySelectorAll = () => [{ setAttribute: (name, value) => formAttributes.set(name, value) }];
    manager.component.afterWorkspaceSaved();
    assert.equal(manager.window.documentDirty, true, 'Clearing waits until the Livewire morph and Alpine bindings complete');
    manager.flush();
    assert.equal(manager.window.documentDirty, false, 'Successful save clears the native manager flag');
    assert.equal(formAttributes.get('data-evo-form-dirty'), 'false', 'Saved DnD fields cannot leave a stale child marker');
    assert.equal(manager.attributes.get('data-evo-form-saved'), 'true');
    assert.deepEqual(manager.events, ['evo:saved'], 'The native tab receives its saved notification');

    const failed = workspace();
    failed.window.documentDirty = true;
    failed.component.modalData.title = 'Invalid unsaved input';
    failed.component.afterWorkspaceSaved(); failed.flush();
    assert.equal(failed.window.documentDirty, true, 'A dirty or rejected form must keep the manager marker');
    assert.deepEqual(failed.events, []);

    const raced = workspace();
    raced.window.documentDirty = true;
    raced.component.afterWorkspaceSaved();
    raced.component.modalData.title = 'New edit after response';
    raced.flush();
    assert.equal(raced.window.documentDirty, true, 'An edit before the next tick cannot be marked saved');
    assert.deepEqual(raced.events, []);

    const foreign = workspace();
    foreign.window.documentDirty = true;
    foreign.otherForms.push({});
    foreign.component.afterWorkspaceSaved(); foreign.flush();
    assert.equal(foreign.window.documentDirty, true, 'Another dirty form in the same frame retains the native warning');
    assert.deepEqual(foreign.events, []);

    const oldManager = workspace();
    const tabClasses = new Set(), siblingClasses = new Set(['changed']);
    const page = {id:'evo-tab-page-owned',ownerDocument:{getElementById(id){
        assert.equal(id,'evo-tab-owned','Bridge addresses its own iframe rather than the selected tab');
        return {classList:{toggle(name,active){if(active)tabClasses.add(name);else tabClasses.delete(name);}}};
    }}};
    oldManager.window.frameElement = {closest:()=>page};
    oldManager.component.modalData.title = 'Changed in an older manager';
    oldManager.component.syncManagerDirty(true);
    assert.equal(tabClasses.has('changed'),true,'Native indicator works without an evo:saved listener');
    assert.ok(oldManager.window.checkDirt({}), 'Native close can ask about unsaved changes');
    oldManager.component.cleanData = JSON.parse(JSON.stringify(oldManager.component.modalData));
    oldManager.component.afterWorkspaceSaved();oldManager.flush();
    assert.equal(tabClasses.has('changed'),false);
    assert.equal(siblingClasses.has('changed'),true);
    oldManager.component.syncManagerDirty(true);
    oldManager.component.destroy();
    assert.equal(oldManager.window.documentDirty,false,'Leaving the guarded workspace clears its native dirty state');
    assert.equal(tabClasses.has('changed'),false);
    assert.equal(oldManager.window.checkDirt,undefined,'Workspace removes only its own native close adapter');
    assert.match(source, /x-on:slms-workspace-saved="afterWorkspaceSaved\(\)"/, 'Only the successful workspace save event triggers the adapter');
    console.log('PASS editor dirty guard: untouched editors, real edits, saved manager marker, rejected saves, concurrent edits and foreign dirty forms');
})().catch(error => { console.error(error); process.exitCode = 1; });
