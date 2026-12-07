(() => {
    const dialog = document.querySelector('[data-injuries-dialog]');
    if (!dialog) return;
    const name = dialog.querySelector('[data-injuries-name]');
    const text = dialog.querySelector('[data-injuries-text]');

    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-injuries]');
        if (button) {
            name.textContent = button.dataset.memberName || 'miembro';
            text.textContent = button.dataset.injuries?.trim() || 'No hay lesiones registradas.';
            dialog.showModal();
        }
        if (event.target.closest('[data-injuries-close]')) dialog.close();
    });
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) dialog.close();
    });
})();
