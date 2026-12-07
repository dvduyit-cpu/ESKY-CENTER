(() => {
    const controls = new Map();
    let sequence = 0;
    function enhance(input) {
        if (controls.has(input)) return;
        const datetime = input.type === 'datetime-local';
        const required = input.required;
        let syncing = false;
        const wrapper = document.createElement('div');
        wrapper.className = 'd-flex flex-wrap align-items-center gap-1 time-24h';
        const label = input.labels?.[0];
        const title = input.getAttribute('aria-label') || label?.textContent.trim() || input.name;
        const date = datetime ? document.createElement('input') : null;
        if (date) {
            date.type = 'date'; date.className = 'form-control';
            date.style.cssText = 'flex:1 1 140px;min-width:0';
            date.setAttribute('aria-label', title + ' · Ngày');
            wrapper.appendChild(date);
        }
        function select(count, text) {
            const element = document.createElement('select');
            element.className = 'form-select';
            element.style.cssText = 'width:auto;flex:1 1 60px;min-width:60px';
            element.setAttribute('aria-label', title + ' · ' + text);
            element.add(new Option(text, ''));
            for (let n = 0; n < count; n++) {
                const value = String(n).padStart(2, '0');
                element.add(new Option(value, value));
            }
            return element;
        }
        const hour = select(24, 'Giờ');
        const minute = select(60, 'Phút');
        const colon = document.createElement('span'); colon.textContent = ':';
        wrapper.append(hour, colon, minute);
        const visible = [date, hour, minute].filter(Boolean);
        if (input.hasAttribute('form')) visible.forEach(control => control.setAttribute('form', input.getAttribute('form')));
        visible[0].id = 'clock24-' + (++sequence);
        if (label?.htmlFor === input.id && input.id) label.htmlFor = visible[0].id;
        function load() {
            const parts = input.value.split('T');
            const time = (datetime ? parts[1] : parts[0]) || '';
            if (date) date.value = parts[0] || '';
            [hour.value, minute.value] = [time.slice(0, 2), time.slice(3, 5)];
            visible.forEach(control => {
                control.required = required;
                control.disabled = input.disabled || input.readOnly;
                control.classList.toggle('is-invalid', input.classList.contains('is-invalid'));
            });
            minute.setCustomValidity(input.validity.valid ? '' : 'Ngày giờ không nằm trong khoảng cho phép.');
        }
        function save() {
            const hasTime = hour.value !== '' && minute.value !== '';
            const hasAny = visible.some(control => control.value !== '');
            visible.forEach(control => { control.required = required || hasAny; });
            input.value = hasTime && (!date || date.value) ? (date ? date.value + 'T' : '') + hour.value + ':' + minute.value : '';
            minute.setCustomValidity(input.validity.valid ? '' : 'Ngày giờ không nằm trong khoảng cho phép.');
            syncing = true;
            try {
                input.dispatchEvent(new Event('input', { bubbles: true }));
                input.dispatchEvent(new Event('change', { bubbles: true }));
            } finally {
                syncing = false;
            }
        }
        // Retain the native value, name and constraints for existing form handlers.
        input.hidden = true;
        input.style.display = 'none';
        input.required = false;
        input.addEventListener('invalid', event => {
            event.preventDefault();
            minute.setCustomValidity('Ngày giờ không nằm trong khoảng cho phép.');
            minute.reportValidity();
        });
        input.after(wrapper);
        controls.set(input, load);
        load();
        visible.forEach(control => control.addEventListener('change', save));
        input.addEventListener('change', () => {
            if (!syncing) load();
        });
        input.form?.addEventListener('reset', () => setTimeout(load, 0));
    }
    function scan() {
        document.querySelectorAll('input[type="time"],input[type="datetime-local"]').forEach(enhance);
    }
    const init = () => {
        scan();
        new MutationObserver(records => {
            if (records.some(record => record.type === 'childList')) scan();
            records.filter(record => record.type === 'attributes').forEach(record => controls.get(record.target)?.());
        }).observe(document.body, { childList: true, subtree: true, attributes: true, attributeFilter: ['disabled', 'readonly', 'value'] });
        document.addEventListener('show.bs.modal', () => controls.forEach(load => load()));
    };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})();
