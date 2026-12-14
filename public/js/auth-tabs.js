document.querySelectorAll('[data-auth-tabs]').forEach((tabs) => {
    const buttons = [...tabs.querySelectorAll('[data-auth-tab]')];
    const panels = [...tabs.querySelectorAll('[data-auth-panel]')];
    const select = (name) => {
        buttons.forEach((button) => {
            const active = button.dataset.authTab === name;
            button.setAttribute('aria-selected', String(active));
            button.tabIndex = active ? 0 : -1;
        });
        panels.forEach((panel) => { panel.hidden = panel.dataset.authPanel !== name; });
    };
    const requested = new URLSearchParams(window.location.search).get('tipo');
    const initial = window.location.hash === '#cliente' || requested === 'cliente'
        ? 'client'
        : (tabs.dataset.defaultTab === 'client' ? 'client' : 'owner');
    select(initial);
    buttons.forEach((button) => button.addEventListener('click', () => select(button.dataset.authTab)));
    tabs.addEventListener('keydown', (event) => {
        if (!['ArrowLeft', 'ArrowRight'].includes(event.key)) return;
        event.preventDefault();
        const current = buttons.findIndex((button) => button.getAttribute('aria-selected') === 'true');
        const next = (current + (event.key === 'ArrowRight' ? 1 : buttons.length - 1)) % buttons.length;
        select(buttons[next].dataset.authTab);
        buttons[next].focus();
    });
});
