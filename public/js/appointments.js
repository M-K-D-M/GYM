(() => {
    const form = document.querySelector('[data-appointment-form]');
    if (!form) return;

    const memberSelect = form.querySelector('[data-appointment-member]');
    const serviceSelect = form.querySelector('[data-appointment-service-select]');
    const dateInput = form.querySelector('[data-appointment-date]');
    const startInput = form.querySelector('[data-appointment-start]');
    const endTimeInput = form.querySelector('[data-appointment-end-time]');
    const addButton = form.querySelector('[data-appointment-add]');
    const payButton = form.querySelector('[data-appointment-pay]');
    const itemsContainer = form.querySelector('[data-appointment-items]');
    const hiddenItems = form.querySelector('[data-appointment-hidden-items]');
    const totalOutput = form.querySelector('[data-appointment-total]');
    const countOutput = form.querySelector('[data-appointment-count]');
    const cart = [];

    const currency = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN' });
    const dateFormatter = new Intl.DateTimeFormat('es-MX', { day: '2-digit', month: '2-digit', year: 'numeric' });
    const formatTime = (date) => `${String(date.getHours()).padStart(2, '0')}:${String(date.getMinutes()).padStart(2, '0')}`;

    const makeDate = () => {
        if (!dateInput.value || !startInput.value) return null;
        const [year, month, day] = dateInput.value.split('-').map(Number);
        const [hour, minute] = startInput.value.split(':').map(Number);
        return new Date(year, month - 1, day, hour, minute);
    };

    const renderCart = () => {
        const start = makeDate();
        itemsContainer.replaceChildren();
        hiddenItems.replaceChildren();
        let cursor = start;
        let total = 0;

        if (!cart.length) {
            const empty = document.createElement('div');
            empty.className = 'empty';
            empty.textContent = 'Elige un miembro y agrega servicios para armar la cita.';
            itemsContainer.append(empty);
        }

        cart.forEach((item, index) => {
            const hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = 'service_ids[]';
            hidden.value = item.id;
            hiddenItems.append(hidden);

            const row = document.createElement('article');
            row.className = 'appointment-cart-item';
            const details = document.createElement('span');
            details.className = 'appointment-cart-details';
            const name = document.createElement('strong');
            name.textContent = item.name;
            const schedule = document.createElement('small');
            if (cursor) {
                const end = new Date(cursor.getTime() + item.duration * 60000);
                schedule.textContent = `${dateFormatter.format(cursor)} · ${formatTime(cursor)}–${dateFormatter.format(end)} · ${formatTime(end)}`;
                cursor = end;
            } else {
                schedule.textContent = `${item.duration} min`;
            }
            details.append(name, schedule);

            const price = document.createElement('strong');
            price.className = 'appointment-cart-price';
            price.textContent = currency.format(item.price);

            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'button button-small appointment-remove';
            remove.dataset.removeAppointmentItem = String(index);
            remove.setAttribute('aria-label', `Quitar ${item.name}`);
            remove.textContent = 'Quitar';

            row.append(details, price, remove);
            itemsContainer.append(row);
            total += item.price;
        });

        totalOutput.textContent = currency.format(total);
        countOutput.textContent = String(cart.length);
        const selectedOption = serviceSelect.selectedOptions[0];
        const selectedDuration = selectedOption?.value ? Number(selectedOption.dataset.duration || 0) : 0;
        const previewEnd = cursor && selectedDuration
            ? new Date(cursor.getTime() + selectedDuration * 60000)
            : cursor || start;
        endTimeInput.value = previewEnd && (cart.length || selectedDuration) ? formatTime(previewEnd) : '';
        payButton.disabled = cart.length === 0 || !memberSelect.value || !dateInput.value || !startInput.value;
    };

    const updateControls = () => {
        serviceSelect.disabled = !memberSelect.value || serviceSelect.options.length < 2;
        const hasService = serviceSelect.value !== '';
        const scheduleEnabled = Boolean(memberSelect.value && (hasService || cart.length));
        dateInput.disabled = !scheduleEnabled;
        startInput.disabled = !scheduleEnabled;
        addButton.disabled = !memberSelect.value || !hasService || !dateInput.value || !startInput.value;
        renderCart();
    };

    addButton.addEventListener('click', () => {
        const option = serviceSelect.selectedOptions[0];
        if (!option?.value) return;
        cart.push({
            id: option.value,
            name: option.dataset.name,
            duration: Number(option.dataset.duration || 0),
            price: Number(option.dataset.price || 0),
        });
        serviceSelect.value = '';
        updateControls();
    });

    itemsContainer.addEventListener('click', (event) => {
        const remove = event.target.closest('[data-remove-appointment-item]');
        if (!remove) return;
        cart.splice(Number(remove.dataset.removeAppointmentItem), 1);
        updateControls();
    });

    memberSelect.addEventListener('change', () => {
        cart.splice(0, cart.length);
        serviceSelect.value = '';
        updateControls();
    });
    serviceSelect.addEventListener('change', updateControls);
    dateInput.addEventListener('change', updateControls);
    startInput.addEventListener('input', updateControls);

    try {
        const initialIds = JSON.parse(form.querySelector('[data-initial-service-ids]')?.textContent || '[]');
        initialIds.forEach((id) => {
            const option = [...serviceSelect.options].find((candidate) => candidate.value === String(id));
            if (option) cart.push({
                id: option.value,
                name: option.dataset.name,
                duration: Number(option.dataset.duration || 0),
                price: Number(option.dataset.price || 0),
            });
        });
    } catch {
        // Ignore stale old input if the business service list changed.
    }

    updateControls();
})();
