(() => {
    const serverNow = Number(document.currentScript?.dataset.serverNow);
    const offset = Number.isFinite(serverNow) ? serverNow - Date.now() : 0;
    const init = () => {
        const lessons = Array.from(document.querySelectorAll('[data-teaching-start][data-teaching-end]'));
        if (!lessons.length) return;
        const refresh = () => {
            const now = Date.now() + offset;
            lessons.forEach(lesson => {
                const start = Number(lesson.dataset.teachingStart);
                const end = Number(lesson.dataset.teachingEnd);
                const active = Number.isFinite(start) && Number.isFinite(end) && start <= now && now < end;
                lesson.classList.toggle('schedule-in-progress', active);
            });
        };
        refresh();
        window.setInterval(refresh, 1000);
        document.addEventListener('visibilitychange', refresh);
        window.addEventListener('focus', refresh);
    };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})();
