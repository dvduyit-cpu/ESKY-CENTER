const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

function setup(previous = null) {
    const source = fs.readFileSync('resources/views/language/classes/gradebook.blade.php', 'utf8');
    const start=source.lastIndexOf('<script>') + 8;
    let script = source.slice(start, source.indexOf('</script>',start));
    script = script.replace(/@json\(old\('score_id'\)\)/g, JSON.stringify(previous?.score_id ?? null))
        .replace(/@json\(old\(\)\)/g, JSON.stringify(previous ?? {}))
        .replace(/const requestedModal=.*;/, 'const requestedModal=null;');
    const elements = Object.fromEntries(['_method', 'score_id', 'test_date', 'test_type', 'test_name', 'score', 'max_score', 'note'].map(key => [key, { value: '' }]));
    const submit = { textContent: '' };
    const form = { elements, dataset: { createUrl: '/scores' }, querySelector: () => submit,
        reset() { Object.values(elements).forEach(field => { field.value = ''; }); } };
    const score = { id: 42, test_date: '2025-11-15', test_type: 'oral', test_name: "Test 'quoted'", score: '7.00', max_score: '10.00', note: null };
    const edit = { dataset: { enrollment: '9', url: '/scores/42', score: JSON.stringify(score) }, addEventListener(event, callback) { this.click = callback; } };
    const create = { closest: () => form, addEventListener(event, callback) { this.click = callback; } };
    const document = { querySelector: () => form,
        querySelectorAll: selector => selector === '[data-edit-score]' ? [edit] : [create],
        addEventListener(event, callback) { if(event==='DOMContentLoaded') callback(); } };
    vm.runInNewContext(script, { document });
    return { form, edit, create, submit, score };
}

test('edit button fills the existing score and switches the request to PUT', () => {
    const { form, edit, score } = setup();
    edit.click();
    assert.equal(form.action, '/scores/42');
    assert.equal(form.elements._method.value, 'PUT');
    assert.equal(form.elements.score_id.value, 42);
    assert.equal(form.elements.test_date.value, score.test_date);
    assert.equal(form.elements.test_name.value, score.test_name);
    assert.equal(form.elements.note.value, '');
});

test('new score button returns to creation after editing', () => {
    const { form, edit, create } = setup();
    edit.click(); create.click();
    assert.equal(form.action, '/scores');
    assert.equal(form.elements._method.value, 'POST');
    assert.equal(form.elements.score_id.value, '');
});

test('validation failure preserves the edit target and submitted values', () => {
    const { form } = setup({ score_id: '42', test_date: '2026-10-05', score: '11', max_score: '10', test_name: 'Correction', test_type: 'regular' });
    assert.equal(form.action, '/scores/42');
    assert.equal(form.elements._method.value, 'PUT');
    assert.equal(form.elements.score_id.value, '42');
    assert.equal(form.elements.test_date.value, '2026-10-05');
    assert.equal(form.elements.score.value, '11');
});
