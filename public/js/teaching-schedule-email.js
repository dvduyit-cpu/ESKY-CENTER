document.addEventListener('DOMContentLoaded', () => {
    const saveButton = document.getElementById('saveScheduleSignature');
    saveButton?.addEventListener('click', async () => {
        saveButton.disabled = true;
        try {
            const response = await fetch(saveButton.dataset.url, {
                method: 'POST',
                headers: {'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content},
                body: JSON.stringify({signature: document.getElementById('scheduleSignatureEditor').innerHTML}),
            });
            const data = await response.json();
            if (!response.ok) throw new Error(Object.values(data.errors || {}).flat()[0] || data.message || 'Không thể lưu chữ ký.');
            window.showAppNotification?.(data.message);
        } catch (error) {
            window.showAppNotification?.(error.message || 'Không thể lưu chữ ký.', 'error', 0);
        } finally {
            saveButton.disabled = false;
        }
    });
    document.querySelectorAll('.schedule-email-editor').forEach(wrapper => {
    const editor = wrapper.querySelector('[contenteditable]');
    const field = wrapper.querySelector('textarea');
    if (!editor || !field) return;
    let selectionRange;
    const sync = () => { field.value = editor.innerHTML; };
    document.addEventListener('selectionchange', () => {
        const selection = window.getSelection();
        if (selection.rangeCount && editor.contains(selection.anchorNode) && editor.contains(selection.focusNode)) {
            selectionRange = selection.getRangeAt(0).cloneRange();
        }
    });
    const apply = (command, value = null) => {
        editor.focus();
        if (selectionRange && editor.contains(selectionRange.commonAncestorContainer)) {
            const selection = window.getSelection();
            selection.removeAllRanges();
            selection.addRange(selectionRange);
        }
        document.execCommand('styleWithCSS', false, true);
        document.execCommand(command, false, value);
        sync();
    };
    wrapper.querySelectorAll('[data-email-command]').forEach(button => {
        button.addEventListener('mousedown', event => event.preventDefault());
        button.addEventListener('click', () => apply(button.dataset.emailCommand));
    });
    wrapper.querySelector('input[type=color]').addEventListener('input', event => apply('foreColor', event.target.value));
    editor.addEventListener('input', sync);
    editor.addEventListener('paste', event => {
        event.preventDefault();
        document.execCommand('insertText', false, event.clipboardData.getData('text/plain'));
        sync();
    });
    editor.addEventListener('drop', event => event.preventDefault());
    field.form.addEventListener('submit', event => {
        sync();
        if (!editor.textContent.replace(/\u00a0/g, ' ').trim()) {
            event.preventDefault();
            window.showAppNotification?.('Vui lòng nhập nội dung email.', 'warning');
            editor.focus();
        }
    });
    });
});
