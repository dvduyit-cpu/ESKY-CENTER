(() => {
    const busy = new WeakSet();
    const message = (modal, text, error = false) => {
        let notice = modal.querySelector('[data-score-notice]');
        if (!notice) {
            notice = document.createElement('div');
            notice.dataset.scoreNotice = '';
            notice.setAttribute('role', 'status');
            modal.querySelector('.modal-body').prepend(notice);
        }
        notice.className = `alert ${error ? 'alert-danger' : 'alert-success'}`;
        notice.textContent = text;
    };
    document.addEventListener('submit', async event => {
        const form = event.target;
        if (event.defaultPrevented || !form.matches('[data-score-form], [data-delete-score]')) return;
        event.preventDefault();
        const modal = form.closest('.modal');
        if (busy.has(modal)) return;
        busy.add(modal);
        const buttons = [...modal.querySelectorAll('button')];
        const states = buttons.map(button => button.disabled);
        const body = new FormData(form);
        buttons.forEach(button => { button.disabled = true; });
        let saved = false;
        try {
            const response = await fetch(form.action, {
                method: 'POST', body, credentials: 'same-origin',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            const data = await response.json();
            if (!response.ok) {
                message(modal, Object.values(data.errors || {}).flat().join(' ') || data.message || 'Không thể lưu điểm. Vui lòng thử lại.', true);
                return;
            }
            saved = true;
            const editor = modal.querySelector('[data-score-form]');
            if (form === editor || editor.elements.score_id.value === form.action.split('/').pop()) {
                editor.reset();
                editor.action = editor.dataset.createUrl;
                editor.elements._method.value = 'POST';
                editor.elements.score_id.value = '';
                editor.querySelector('button:not([type])').textContent = 'Lưu điểm kiểm tra';
            }
            const fresh = await fetch(window.location.href, { credentials: 'same-origin', headers: { Accept: 'text/html' }, cache: 'no-store' });
            if (!fresh.ok || fresh.redirected) throw new Error('refresh');
            const page = new DOMParser().parseFromString(await fresh.text(), 'text/html');
            const history = page.querySelector(`#${modal.id} [data-score-history]`);
            if (!history) throw new Error('refresh');
            modal.querySelector('[data-score-history]').replaceWith(history);
            const enrollment = modal.id.replace('scoreModal', '');
            for (const selector of [`[data-score-summary="${enrollment}"]`, '[data-score-stats]']) {
                const current = document.querySelector(selector);
                const replacement = page.querySelector(selector);
                if (current && replacement) {
                    const serial = current.querySelector?.('.table-serial-column');
                    if (serial && !replacement.querySelector('.table-serial-column')) replacement.prepend(serial.cloneNode(true));
                    current.replaceWith(replacement);
                }
            }
            document.dispatchEvent(new Event('gradebook:scores-updated'));
            message(modal, data.message);
        } catch {
            message(modal, saved ? 'Đã lưu thay đổi nhưng chưa cập nhật được danh sách. Vui lòng tải lại trang để xem.' : 'Chưa xác nhận được kết quả. Vui lòng kiểm tra kết nối và danh sách điểm trước khi thử lại.', true);
        } finally {
            buttons.forEach((button, index) => { button.disabled = states[index]; });
            busy.delete(modal);
        }
    });
})();
