window.showAppNotification = (message, type = 'success', delay = 5000) => {
    const container = document.querySelector('.app-flash-notifications');
    if (!container) return;
    const notice = document.createElement('div');
    const colors = {success: 'success', warning: 'warning', error: 'danger', info: 'info'};
    notice.className = `alert alert-${colors[type] || 'info'} alert-dismissible fade show border-0 shadow-sm`;
    notice.setAttribute('role', type === 'error' ? 'alert' : 'status');
    notice.append(document.createTextNode(message));
    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'btn-close';
    close.setAttribute('aria-label', 'Đóng');
    close.addEventListener('click', () => notice.remove());
    notice.append(close);
    container.append(notice);
    if (delay > 0) window.setTimeout(() => notice.remove(), delay);
};

document.addEventListener('DOMContentLoaded', () => {
    const container = document.querySelector('.app-flash-notifications');
    document.querySelectorAll('[data-auto-dismiss]').forEach((alertElement) => {
        if (container && !container.contains(alertElement)) container.append(alertElement);
        const delay = Number.parseInt(alertElement.dataset.autoDismiss, 10) || 5000;

        window.setTimeout(() => {
            if (!alertElement.isConnected) return;

            if (window.bootstrap?.Alert) {
                window.bootstrap.Alert.getOrCreateInstance(alertElement).close();
                return;
            }

            alertElement.style.transition = 'opacity .3s ease';
            alertElement.style.opacity = '0';
            window.setTimeout(() => alertElement.remove(), 300);
        }, delay);
    });
    // The login page does not load Bootstrap JavaScript.
    if (!window.bootstrap?.Alert) {
        container?.addEventListener('click', event => {
            if (event.target.closest('[data-bs-dismiss="alert"]')) event.target.closest('.alert')?.remove();
        });
    }
});
