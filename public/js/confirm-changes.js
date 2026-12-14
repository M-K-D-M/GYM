document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement)) return;

    const override = form.querySelector('input[name="_method"]')?.value?.toUpperCase();
    const method = override || form.method.toUpperCase();
    if (method !== 'DELETE' && method !== 'PUT' && method !== 'PATCH' && !form.dataset.confirmMessage) return;

    const message = form.dataset.confirmMessage || (method === 'DELETE'
        ? '¿Estás seguro de que deseas eliminar este registro? Esta acción no se puede deshacer.'
        : '¿Estás seguro de que deseas guardar estos cambios?');

    if (!window.confirm(message)) event.preventDefault();
});
