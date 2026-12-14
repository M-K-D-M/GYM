(() => {
    const form = document.querySelector('[data-client-booking]');
    if (!form) return;
    const service = form.querySelector('[data-client-service]');
    const date = form.querySelector('[data-client-date]');
    const time = form.querySelector('[data-client-time]');
    const trainer = form.querySelector('[data-client-trainer]');
    const status = form.querySelector('[data-client-availability]');
    const price = form.querySelector('[data-client-price]');
    let requestId = 0;

    const refresh = async () => {
        const option = service.selectedOptions[0];
        price.textContent = option?.dataset.price ? new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN' }).format(Number(option.dataset.price)) : '—';
        if (!service.value || !date.value || !time.value || !trainer.required) return;
        const currentRequest = ++requestId;
        trainer.disabled = true;
        trainer.replaceChildren(new Option('Consultando disponibilidad…', ''));
        status.textContent = 'Buscando entrenadores disponibles…';
        try {
            const url = new URL(form.dataset.trainersUrl, window.location.origin);
            url.search = new URLSearchParams({ appointment_date: date.value, start_time: time.value, service_id: service.value });
            const response = await fetch(url, { headers: { Accept: 'application/json' } });
            const result = await response.json();
            if (!response.ok) throw new Error(result.message || 'No se pudo consultar la disponibilidad.');
            if (currentRequest !== requestId) return;
            trainer.replaceChildren(new Option('Selecciona un entrenador', ''));
            result.trainers.forEach((item) => trainer.add(new Option(`${item.name}${item.specialty ? ` · ${item.specialty}` : ''}`, item.id)));
            if (result.trainers.length) status.textContent = `${result.trainers.length} entrenador(es) disponible(s) en ese horario.`;
            else {
                trainer.add(new Option('Sin disponibilidad', ''));
                status.textContent = 'No hay entrenadores libres en ese horario. Prueba otra hora.';
            }
            trainer.disabled = false;
        } catch (error) {
            trainer.replaceChildren(new Option('No disponible', ''));
            status.textContent = error.message;
            trainer.disabled = false;
        }
    };

    [service, date, time].forEach((input) => input.addEventListener('change', refresh));
    refresh();
})();
