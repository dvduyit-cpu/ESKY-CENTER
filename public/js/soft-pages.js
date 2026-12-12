(() => {
    if (!document.querySelector('main[data-soft-page]')) return;
    let busy = false;
    let pageListeners = new AbortController();
    const eligible = url => url.origin === location.origin && /^\/language-(students|leads|collaborators|discounts|programs|classes|center-courses)(\/|$)/.test(url.pathname)
        && !/(export|import|download|print|template)/i.test(url.pathname);
    const notify = (text, type = 'success') => window.showAppNotification(text, type, type === 'error' ? 0 : 5000);

    // Page scripts come only from the server-rendered script slot. Limit their
    // document listeners to this page and run their ready callbacks immediately.
    async function initializePage(template) {
        if (!template) return;
        const signal = pageListeners.signal;
        const pageDocument = new Proxy(document, {
            get(target, key) {
                if (key === 'addEventListener') return (name, callback, options) => {
                    if (name === 'DOMContentLoaded') callback.call(document, new Event(name));
                    else target.addEventListener(name, callback, typeof options === 'boolean' ? { capture: options, signal } : { ...options, signal });
                };
                const value = Reflect.get(target, key, target);
                return typeof value === 'function' ? value.bind(target) : value;
            },
        });
        for (const script of template.content.querySelectorAll('script')) {
            let code = script.textContent;
            if (script.src) {
                const url = new URL(script.src, location.href);
                if (url.origin !== location.origin) throw new Error('script-origin');
                const response = await fetch(url.href, { credentials: 'same-origin', signal });
                if (!response.ok) throw new Error('script-load');
                code = await response.text();
            }
            if (!script.type || script.type === 'text/javascript' || script.type === 'application/javascript') {
                new Function('document', code)(pageDocument);
            }
        }
    }

    async function update(url, options = {}, { preserveScroll = true, push = false, mutation = false } = {}) {
        const response = await fetch(url, { credentials: 'same-origin', cache: 'no-store', ...options,
            headers: { Accept: 'text/html', ...options.headers } });
        if (!response.headers.get('content-type')?.includes('text/html')) throw new Error('response-format');
        const page = new DOMParser().parseFromString(await response.text(), 'text/html');
        const notices = [...page.querySelectorAll('.app-flash-notifications .alert')];
        if (!response.ok || notices.some(item => item.classList.contains('alert-danger'))) {
            notices.filter(item => item.classList.contains('alert-danger')).forEach(item => {
                item.querySelector('.btn-close')?.remove();
                notify(item.textContent.trim(), 'error');
            });
            if (!notices.some(item => item.classList.contains('alert-danger'))) notify('Không thể thực hiện thao tác. Nội dung đang nhập vẫn được giữ.', 'error');
            return false;
        }
        const finalUrl = new URL(response.url, location.href);
        const next = page.querySelector('main[data-soft-page]');
        if (!next || !eligible(finalUrl)) {
            // A login or unsupported destination still needs a normal visit;
            // never repeat a POST after its result has been received.
            if (mutation) {
                notify('Đã nhận kết quả nhưng chưa cập nhật được trang. Vui lòng mở lại danh sách để kiểm tra.', 'warning');
                return false;
            }
            location.assign(finalUrl.href);
            return false;
        }
        const scroll = { x: window.scrollX, y: window.scrollY };
        const openId = document.querySelector('main.content .modal.show')?.id;
        for (const element of document.querySelectorAll('main.content .modal.show')) {
            const instance = window.bootstrap?.Modal.getInstance(element);
            if (instance) await new Promise(resolve => {
                element.addEventListener('hidden.bs.modal', resolve, { once: true });
                instance.hide();
            });
        }
        document.querySelectorAll('main.content [data-bs-original-title]').forEach(element => window.bootstrap?.Tooltip.getInstance(element)?.dispose());
        pageListeners.abort();
        pageListeners = new AbortController();
        document.querySelector('main.content').replaceWith(next);
        document.title = page.title;
        const template = page.querySelector('template[data-soft-page-scripts]');
        document.querySelector('template[data-soft-page-scripts]')?.remove();
        if (template) document.body.append(template);
        history[push ? 'pushState' : 'replaceState']({ softPage: true }, '', finalUrl.href);
        document.dispatchEvent(new Event('app:content-updated'));
        try { await initializePage(template); }
        catch { notify('Đã cập nhật dữ liệu nhưng một số công cụ chưa khởi tạo được. Vui lòng tải lại trang trước khi thao tác tiếp.', 'warning'); }
        if (openId) {
            const modal = document.getElementById(openId);
            if (modal) window.bootstrap?.Modal.getOrCreateInstance(modal).show();
        }
        notices.forEach(item => {
            item.querySelector('.btn-close')?.remove();
            notify(item.textContent.trim(), item.classList.contains('alert-warning') ? 'warning' : 'success');
        });
        if (preserveScroll) window.scrollTo(scroll.x, scroll.y);
        else window.scrollTo(0, 0);
        return true;
    }

    document.addEventListener('submit', async event => {
        const form = event.target;
        if (event.defaultPrevented || !form.closest('main[data-soft-page]') || form.matches('[data-no-async]')
            || form.target || form.querySelector('input[type="file"]') || event.submitter?.formTarget
            || form.querySelector('[name="export"],[name="download"]')) return;
        const url = new URL((event.submitter?.hasAttribute('formaction') ? event.submitter.formAction : form.action) || location.href, location.href);
        if (!eligible(url)) return;
        const method = (event.submitter?.getAttribute('formmethod') || form.method || 'get').toUpperCase();
        if (!['GET', 'POST'].includes(method)) return;
        event.preventDefault();
        if (busy) return;
        busy = true;
        const data = new FormData(form);
        if (event.submitter?.name) data.append(event.submitter.name, event.submitter.value);
        const buttons = [...form.querySelectorAll('button[type="submit"],button:not([type])')];
        const states = buttons.map(button => button.disabled);
        buttons.forEach(button => { button.disabled = true; });
        form.setAttribute('aria-busy', 'true');
        try {
            const options = { method };
            if (method === 'GET') url.search = new URLSearchParams(data).toString();
            else options.body = data;
            await update(url.href, options, { push: method === 'GET', mutation: method === 'POST' });
        } catch {
            notify(method === 'POST' ? 'Chưa xác nhận được kết quả. Vui lòng kiểm tra danh sách trước khi gửi lại để tránh trùng dữ liệu.' : 'Không tải được dữ liệu. Vui lòng thử lại.', 'error');
        } finally {
            buttons.forEach((button, index) => { button.disabled = states[index]; });
            form.removeAttribute('aria-busy');
            busy = false;
        }
    });
    document.addEventListener('click', async event => {
        const link = event.target.closest('main[data-soft-page] .pagination a[href], main[data-soft-page] .app-pagination a[href]');
        if (!link || event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || link.target || link.hasAttribute('download')) return;
        const url = new URL(link.href, location.href);
        if (!eligible(url)) return;
        event.preventDefault();
        window.dispatchEvent(new Event('page-loading:hide'));
        if (busy) return;
        busy = true;
        try { await update(url.href, {}, { push: true }); }
        catch { notify('Không tải được danh sách. Vui lòng thử lại.', 'error'); }
        finally { busy = false; }
    });
    window.addEventListener('popstate', async () => {
        if (busy) return;
        busy = true;
        try { await update(location.href); }
        catch { notify('Không tải được danh sách. Vui lòng thử lại.', 'error'); }
        finally { busy = false; }
    });
    document.addEventListener('DOMContentLoaded', async () => {
        try { await initializePage(document.querySelector('template[data-soft-page-scripts]')); }
        catch { notify('Không khởi tạo được một số công cụ trên trang. Vui lòng tải lại trang.', 'error'); }
    });
    window.refreshSoftPage = async () => {
        if (busy) return;
        busy = true;
        try { await update(location.href); }
        catch { notify('Chưa cập nhật được danh sách. Vui lòng thử lại.', 'error'); }
        finally { busy = false; }
    };
})();
