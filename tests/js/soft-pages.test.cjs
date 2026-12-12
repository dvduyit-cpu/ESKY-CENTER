const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

function setup({ method = 'POST', invalid = false, unsupported = false, networkError = false, file = false, withScript = false, finalPath = '/language-collaborators?q=Alice' } = {}) {
    const calls = [], notices = [], visits = [], historyCalls = [], events = [];
    let replaced = 0;
    const handlers = {};
    const main = { replaceWith() { replaced++; } };
    const template = { content: { querySelectorAll: () => withScript ? [{ textContent: "document.addEventListener('DOMContentLoaded',()=>{document.initializations=(document.initializations||0)+1;});document.addEventListener('change',()=>{});" }] : [] }, remove() {} };
    const listenerSignals = [];
    const document = { title: 'Old', body: { append() {} }, addEventListener(name, fn, options) { handlers[name] = fn; if(options?.signal) listenerSignals.push(options.signal); },
        dispatchEvent(event) { events.push(event.type); },
        querySelector(selector) { return selector === 'main.content' || selector === 'main[data-soft-page]' ? main : selector.includes('template') ? template : null; },
        querySelectorAll: () => [] };
    const page = { title: 'Updated', querySelector(selector) { return selector.includes('main') ? (unsupported ? null : {}) : template; },
        querySelectorAll: () => invalid ? [{ classList: { contains: value => value === 'alert-danger' }, textContent: 'Invalid commission', querySelector: () => null }] : [] };
    const location = { href: 'https://example.test/language-collaborators?year=2026', origin: 'https://example.test', assign(url) { visits.push(url); }, reload() { visits.push('reload'); } };
    const button = { disabled: false, name: 'scope', value: 'all', hasAttribute: () => false, getAttribute: () => null };
    const fields = new Map([['q', 'Alice'], ['_token', 'csrf']]);
    const form = { method, action: 'https://example.test/language-collaborators', target: '',
        closest: () => main, matches: () => false, querySelector: selector => file && selector.includes('file') ? {} : null,
        querySelectorAll: () => [button], setAttribute() {}, removeAttribute() {}, fields };
    const context = { document, location, URL, URLSearchParams, AbortController, Event,
        FormData: class extends Map { constructor(form) { super(form.fields); } append(key, value) { this.set(key, value); } },
        DOMParser: class { parseFromString() { return page; } },
        history: { pushState(...args) { historyCalls.push(['push', ...args]); }, replaceState(...args) { historyCalls.push(['replace', ...args]); } },
        window: { location, scrollX: 0, scrollY: 200, scrollTo() {}, showAppNotification(...args) { notices.push(args); }, addEventListener() {}, dispatchEvent() {} },
        async fetch(url, options) {
            calls.push({ url, options });
            if (networkError) throw new Error('offline');
            return { ok: true, url: 'https://example.test'+finalPath,
                headers: { get: () => 'text/html; charset=UTF-8' }, text: async () => '<html></html>' };
        },
    };
    vm.runInNewContext(fs.readFileSync('public/js/soft-pages.js', 'utf8'), context);
    const event = { target: form, submitter: button, defaultPrevented: false, preventDefault() { this.defaultPrevented = true; } };
    return { document, listenerSignals, handlers, event, button, fields, calls, notices, visits, historyCalls, events, get replaced() { return replaced; } };
}

test('save sends one request, keeps CSRF and submitter, and replaces content without navigation', async () => {
    const state = setup();
    await state.handlers.submit(state.event);
    assert.equal(state.event.defaultPrevented, true);
    assert.equal(state.calls.length, 1);
    assert.equal(state.calls[0].options.body.get('_token'), 'csrf');
    assert.equal(state.calls[0].options.body.get('scope'), 'all');
    assert.equal(state.replaced, 1);
    assert.deepEqual(state.visits, []);
    assert.deepEqual(state.events, ['app:content-updated']);
    assert.equal(state.button.disabled, false);
});

test('GET filters use query parameters and browser history without reloading', async () => {
    const state = setup({ method: 'GET' });
    await state.handlers.submit(state.event);
    assert.equal(new URL(state.calls[0].url).searchParams.get('q'), 'Alice');
    assert.equal(state.calls[0].options.body, undefined);
    assert.equal(state.historyCalls[0][0], 'push');
    assert.equal(state.replaced, 1);
});

test('server validation keeps the editor and its values and reports errors in the corner', async () => {
    const state = setup({ invalid: true });
    await state.handlers.submit(state.event);
    assert.equal(state.replaced, 0);
    assert.equal(state.fields.get('q'), 'Alice');
    assert.deepEqual(state.notices[0], ['Invalid commission', 'error', 0]);
    assert.equal(state.button.disabled, false);
});

test('network failure keeps content and does not automatically repeat a save', async () => {
    const state = setup({ networkError: true });
    await state.handlers.submit(state.event);
    assert.equal(state.calls.length, 1);
    assert.equal(state.replaced, 0);
    assert.equal(state.button.disabled, false);
    assert.equal(state.notices[0][1], 'error');
});

test('unconfirmed actions and specialized upload forms retain their existing handlers', async () => {
    const state = setup();
    state.event.defaultPrevented = true;
    await state.handlers.submit(state.event);
    assert.equal(state.calls.length, 0);
    const upload = setup({ file: true });
    await upload.handlers.submit(upload.event);
    assert.equal(upload.calls.length, 0);
    assert.equal(upload.event.defaultPrevented, false);
});

test('rapid duplicate submits save only once', async () => {
    const state = setup();
    const first = state.handlers.submit(state.event);
    await state.handlers.submit({ ...state.event, defaultPrevented: false });
    await first;
    assert.equal(state.calls.length, 1);
});

test('unsupported result after a save never repeats the POST or discards the form', async () => {
    const state = setup({ unsupported: true });
    await state.handlers.submit(state.event);
    assert.equal(state.replaced, 0);
    assert.equal(state.calls.length, 1);
    assert.deepEqual(state.visits, []);
    assert.equal(state.notices[0][1], 'warning');
});

test('page scripts run after updates and old document listeners are removed', async () => {
    const state = setup({ withScript: true });
    await state.handlers.DOMContentLoaded();
    assert.equal(state.document.initializations, 1);
    assert.equal(state.listenerSignals[0].aborted, false);
    await state.handlers.submit(state.event);
    assert.equal(state.document.initializations, 2);
    assert.equal(state.listenerSignals[0].aborted, true);
    assert.equal(state.listenerSignals[1].aborted, false);
});

test('saving a lead displays its detail page and updates the address without reloading', async () => {
    const state=setup({ finalPath:'/language-leads/42' });
    state.event.target.action='https://example.test/language-leads';
    await state.handlers.submit(state.event);
    assert.equal(state.replaced,1);
    assert.equal(state.calls.length,1);
    assert.equal(state.historyCalls[0][3],'https://example.test/language-leads/42');
    assert.deepEqual(state.visits,[]);
    assert.deepEqual(state.notices,[]);
});
