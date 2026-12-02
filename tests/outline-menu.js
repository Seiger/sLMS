// Local controller checks: no browser control, network or site database.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const source = fs.readFileSync(path.join(__dirname, '../views/livewire/course-workspace.blade.php'), 'utf8');
const state = source.match(/x-data="([\s\S]*?)"\s+x-bind:data-evo-form-dirty/)[1];

function controller(width = 1920, height = 1080) {
    const calls = [];
    const document = { activeElement: null };
    const button = (name, visible = true) => ({
        name, isConnected: true,
        focus() { document.activeElement = this; },
        getClientRects() { return visible ? [{}] : []; },
    });
    const trigger = button('trigger');
    const items = [button('edit'), button('hidden', false), button('move')];
    const menu = {
        offsetWidth: Math.min(280, width - 16), offsetHeight: Math.min(240, height - 16), style: {},
        querySelector() { return items[0]; }, querySelectorAll() { return items; },
    };
    const $wire = {
        entangle() { return {}; },
        async moveOutline(...args) { calls.push(['move', ...args]); },
        async requestOpen(...args) { calls.push(['open', ...args]); },
    };
    const component = vm.runInNewContext(`(${state})`, { $wire, document, window: { innerWidth: width, innerHeight: height } });
    component.$refs = { outlineMenu: menu };
    component.$nextTick = callback => callback();
    component.syncEditorValues = async () => { calls.push(['sync']); };
    const row = {
        dataset: { slmsOutlineKind: 'module', slmsOutlineId: '7', slmsOutlineFirst: 'true', slmsOutlineLast: 'false', slmsOutlineAssessmentEnabled: 'true' },
        closest() { return this; },
        querySelector(selector) { return selector.includes('title') ? { textContent: '<Sample> & "title"' } : trigger; },
        getBoundingClientRect() { return { left: 24, bottom: 120 }; },
    };
    const event = (key, type = 'keydown') => ({
        key, type, clientX: width - 1, clientY: height - 1,
        currentTarget: row, target: { closest: () => trigger },
        preventDefault() { calls.push(['prevent']); }, stopPropagation() {},
    });
    return { component, menu, row, trigger, items, document, calls, event };
}

(async () => {
    for (const [width, height] of [[1920, 1080], [3840, 2160], [375, 667]]) {
        const c = controller(width, height);
        c.component.openOutlineMenu(c.event(null, 'contextmenu'));
        assert.equal(c.component.outlineMenu.assessmentEnabled, true);
        assert.equal(c.component.outlineMenu.title, '<Sample> & "title"');
        assert.equal(c.document.activeElement, c.items[0]);
        const x = parseFloat(c.menu.style.left), y = parseFloat(c.menu.style.top);
        assert.ok(x >= 8 && x + c.menu.offsetWidth <= width - 8);
        assert.ok(y >= 8 && y + c.menu.offsetHeight <= height - 8);
        c.component.outlineMenuKeydown(c.event('ArrowUp'));
        assert.equal(c.document.activeElement, c.items[2], 'Up wraps and skips hidden menu entries');
        c.component.outlineMenuKeydown(c.event('ArrowDown'));
        assert.equal(c.document.activeElement, c.items[0]);
        c.component.outlineMenuKeydown(c.event('End'));
        assert.equal(c.document.activeElement, c.items[2]);
        c.component.outlineMenuKeydown(c.event('Home'));
        assert.equal(c.document.activeElement, c.items[0]);
        c.component.outlineMenuKeydown(c.event('Escape'));
        assert.equal(c.component.outlineMenu, null);
        assert.equal(c.document.activeElement, c.trigger, 'Escape returns focus to the tree');
        c.component.openOutlineMenu(c.event('F10'));
        assert.equal(c.menu.style.left, '24px');
        assert.equal(c.menu.style.top, '120px', 'Keyboard menu uses row geometry, not pointer position');
        c.component.outlineMenuKeydown(c.event('Tab'));
        assert.equal(c.component.outlineMenu, null);
    }
    const disabled = controller();
    disabled.row.dataset.slmsOutlineAssessmentEnabled = 'false';
    disabled.component.openOutlineMenu(disabled.event('F10'));
    assert.equal(disabled.component.outlineMenu.assessmentEnabled, false);
    for (const [kind, selection] of [['module', 'module-details'], ['lesson', 'lesson'], ['test', 'assessment']]) {
        const c = controller();
        c.row.dataset.slmsOutlineKind = kind;
        c.component.openOutlineMenu(c.event('F10'));
        await c.component.outlineAction('edit');
        assert.deepEqual(c.calls, [['sync'], ['open', selection, 7]], 'Context navigation uses the dirty-form guard');
        assert.equal(c.component.outlineMenu, null);
    }
    for (const action of ['new-lesson', 'assessment']) {
        const c = controller();
        c.component.openOutlineMenu(c.event('F10'));
        await c.component.outlineAction(action);
        assert.deepEqual(c.calls, [['sync'], ['open', action, 7]]);
    }
    const c = controller();
    c.row.dataset.slmsOutlineKind = 'lesson';
    c.component.modalData.title = 'Unsaved';
    c.component.openOutlineMenu(c.event('F10'));
    await c.component.outlineAction('down');
    assert.deepEqual(c.calls, [['move', 'lesson', 7, 'down']]);
    assert.equal(c.component.modalData.title, 'Unsaved');
    assert.equal((source.match(/draggable="true" data-evo-dnd-handle/g) || []).length, 2, 'Only module and lecture icons are drag handles');
    assert.ok(!source.includes('<x-evo::reorder-rail'), 'No separate reorder controls remain');
    console.log('PASS outline menu: viewport bounds, keyboard focus, scoped navigation, native icon handles and unsaved payload');
})().catch(error => { console.error(error); process.exitCode = 1; });
