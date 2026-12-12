const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

function setup({ invalid = false, refreshFails = false, deleting = false } = {}) {
    const calls = [], replaced = [], events = [];
    const elements = Object.fromEntries(['_method', 'score_id', 'score', 'test_date'].map(key => [key, { value: key === 'score_id' ? '42' : 'original' }]));
    const submit = { disabled: false, textContent: '' };
    const notice = { textContent: '' };
    const history = { replaceWith(value) { replaced.push(['history', value]); } };
    const editor = { action: '/scores/42', dataset: { createUrl: '/scores' }, elements,
        reset() { this.didReset = true; }, querySelector: () => submit };
    const modal = { id: 'scoreModal9', querySelectorAll: () => [submit], querySelector(selector) {
        return { '[data-score-notice]': notice, '[data-score-form]': editor, '[data-score-history]': history }[selector];
    } };
    const form = deleting ? { action: '/scores/42' } : editor;
    form.matches = () => true;
    form.closest = () => modal;
    const page = { querySelector: selector => ({ selector }) };
    const document = { addEventListener(event, callback) { this.submit = callback; },
        dispatchEvent(event) { events.push(event.type); },
        querySelector: selector => ({ replaceWith(value) { replaced.push([selector, value]); } }) };
    const context = { document, window: { location: { href: '/gradebook?month=2026-12' },
        showAppNotification(text, type) { notice.textContent = text; notice.type = type; } },
        FormData: class { constructor(value) { this.form = value; } },
        Event: class { constructor(type) { this.type = type; } },
        DOMParser: class { parseFromString() { return page; } },
        async fetch(url, options) {
            calls.push({ url, options });
            if (calls.length === 1) return { ok: !invalid, json: async () => invalid ? { errors: { score: ['Invalid score'] } } : { message: 'Saved' } };
            return { ok: !refreshFails, redirected: false, text: async () => '<html></html>' };
        },
    };
    vm.runInNewContext(fs.readFileSync('public/js/gradebook-scores.js', 'utf8'), context);
    const event = { target: form, defaultPrevented: false, preventDefault() { this.defaultPrevented = true; } };
    return { document, event, calls, replaced, events, editor, elements, submit, notice };
}

test('save prevents navigation, refreshes only score fragments and keeps modal intact', async () => {
    const state = setup();
    await state.document.submit(state.event);
    assert.equal(state.event.defaultPrevented, true);
    assert.equal(state.calls.length, 2);
    assert.equal(state.calls[0].options.headers.Accept, 'application/json');
    assert.equal(state.calls[0].options.method, 'POST');
    assert.equal(state.replaced.length, 3);
    assert.deepEqual(state.events, ['gradebook:scores-updated']);
    assert.equal(state.editor.action, '/scores');
    assert.equal(state.elements._method.value, 'POST');
    assert.equal(state.submit.disabled, false);
    assert.equal(state.notice.textContent, 'Saved');
    assert.equal(state.notice.type, 'success');
});

test('invalid input stays in the editor without refreshing or navigation', async () => {
    const state = setup({ invalid: true });
    await state.document.submit(state.event);
    assert.equal(state.calls.length, 1);
    assert.equal(state.editor.didReset, undefined);
    assert.equal(state.elements.score.value, 'original');
    assert.equal(state.notice.textContent, 'Invalid score');
    assert.equal(state.notice.type, 'error');
    assert.equal(state.submit.disabled, false);
});

test('delete updates history and resets the editor when its score is deleted', async () => {
    const state = setup({ deleting: true });
    await state.document.submit(state.event);
    assert.equal(state.calls.length, 2);
    assert.equal(state.replaced.length, 3);
    assert.equal(state.elements.score_id.value, '');
});

test('unconfirmed deletion is not sent and rapid submissions are sent only once', async () => {
    const state = setup();
    await state.document.submit({ ...state.event, defaultPrevented: true });
    assert.equal(state.calls.length, 0);
    const first = state.document.submit(state.event);
    await state.document.submit({ ...state.event, defaultPrevented: false });
    await first;
    assert.equal(state.calls.filter(call => call.options.method === 'POST').length, 1);
});

test('refresh failure reports that the save succeeded without submitting twice', async () => {
    const state = setup({ refreshFails: true });
    await state.document.submit(state.event);
    assert.equal(state.calls.length, 2);
    assert.equal(state.editor.didReset, true);
    assert.equal(state.submit.disabled, false);
    assert.equal(state.replaced.length, 0);
    assert.match(state.notice.textContent, /Đã lưu thay đổi/);
});
