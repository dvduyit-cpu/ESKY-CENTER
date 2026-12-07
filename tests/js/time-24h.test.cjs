const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

function setup(type, value, required = true) {
    class Element {
        constructor() {
            this.children = []; this.events = {}; this.style = {}; this.value = '';
            this.classList = { contains: () => false, toggle() {} };
            this.validity = { valid: true };
        }
        setAttribute() {}
        getAttribute() { return null; }
        hasAttribute() { return false; }
        appendChild(child) { this.children.push(child); }
        append(...children) { this.children.push(...children); }
        add(option) { this.children.push(option); }
        addEventListener(name, fn) { (this.events[name] ??= []).push(fn); }
        dispatchEvent(event) { (this.events[event.type] || []).forEach(fn => fn(event)); }
        after(wrapper) { this.wrapper = wrapper; }
        setCustomValidity(message) { this.error = message; }
    }
    const input = new Element();
    Object.assign(input, { type, value, required, name: 'scheduled_for', id: 'time', labels: [{htmlFor:'time',textContent:'Schedule'}], form:new Element() });
    const document = new Element();
    Object.assign(document, { readyState:'complete', body:{}, createElement:()=>new Element(), querySelectorAll:()=>[input] });
    vm.runInNewContext(fs.readFileSync('public/js/time-24h.js', 'utf8'), {
        document, Option: function(text, value) { Object.assign(this, {text,value}); },
        Event: function(type) { this.type = type; }, MutationObserver:class {observe() {}}, setTimeout:fn=>fn(),
    });
    const selects = input.wrapper.children.filter(child => child.children.length > 0);
    return {input, document, date:type==='datetime-local'?input.wrapper.children[0]:null, hour:selects[0], minute:selects[1]};
}

test('24-hour choices preserve midnight, afternoon and last minute of day', () => {
    for (const value of ['00:00', '13:05', '23:59']) {
        const {input,hour,minute} = setup('time',value);
        assert.equal(hour.children.length,25);
        assert.equal(hour.children.at(-1).value,'23');
        assert.equal(minute.children.length,61);
        assert.equal(hour.value,value.slice(0,2));
        minute.dispatchEvent({type:'change'});
        assert.equal(input.value,value);
    }
});

test('datetime fields submit local ISO values without UTC conversion', () => {
    const {input,date,hour,minute} = setup('datetime-local','2026-12-07T15:38');
    assert.equal(date.value,'2026-12-07');
    hour.value='23'; minute.value='59'; minute.dispatchEvent({type:'change'});
    assert.equal(input.value,'2026-12-07T23:59');
    assert.equal(input.hidden,true);
});

test('optional inputs allow empty values but require complete partial entries', () => {
    const {input,date,hour,minute} = setup('datetime-local','',false);
    assert.equal(date.required,false);
    date.value='2026-12-07'; date.dispatchEvent({type:'change'});
    assert.equal(hour.required,true);
    assert.equal(minute.required,true);
    assert.equal(input.value,'');
    date.value=''; date.dispatchEvent({type:'change'});
    assert.equal(hour.required,false);
});

test('external changes, disabled state and form reset refresh visible controls', () => {
    const {input,hour,minute} = setup('time','08:00');
    input.value='18:45'; input.disabled=true;
    input.dispatchEvent({type:'change'});
    assert.equal(hour.value,'18'); assert.equal(minute.value,'45');
    assert.equal(hour.disabled,true);
    input.value='09:30'; input.form.dispatchEvent({type:'reset'});
    assert.equal(hour.value,'09'); assert.equal(minute.value,'30');
});
