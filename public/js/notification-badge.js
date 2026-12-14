(() => {
    const link = document.querySelector('[data-notification-count-url]');
    const badge = document.querySelector('[data-notification-count]');
    if (!link || !badge) return;

    let requestInProgress = false;
    const refreshCount = async () => {
        if (document.hidden || requestInProgress) return;
        requestInProgress = true;
        try {
            const response = await fetch(link.dataset.notificationCountUrl, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
                cache: 'no-store',
            });
            if (!response.ok) return;
            const data = await response.json();
            const count = Math.max(0, Number.parseInt(data.count, 10) || 0);
            badge.textContent = String(count);
            badge.hidden = count === 0;
            link.setAttribute('aria-label', count === 1 ? '1 notificación nueva' : `${count} notificaciones nuevas`);
        } catch {
            // Keep the last visible count if a temporary network error occurs.
        } finally {
            requestInProgress = false;
        }
    };

    refreshCount();
    window.setInterval(refreshCount, 15000);
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) refreshCount();
    });
})();
