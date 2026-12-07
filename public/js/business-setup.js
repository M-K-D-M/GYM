(() => {
    const list = document.querySelector('[data-service-list]');
    const currentIndices = [...(list?.querySelectorAll('input[name^="services["]') || [])]
        .map((input) => Number(input.name.match(/^services\[(\d+)\]/)?.[1] || 0));
    let nextIndex = currentIndices.length ? Math.max(...currentIndices) + 1 : 0;

    document.querySelector('[data-add-service]')?.addEventListener('click', () => {
        if (!list || list.querySelectorAll('.service-row').length >= 20) return;
        const row = document.createElement('div');
        row.className = 'service-row';
        row.innerHTML = `<label>Servicio<input name="services[${nextIndex}][name]" placeholder="Ej. Entrenamiento libre" maxlength="120" required></label><label>Precio (MXN)<input type="number" name="services[${nextIndex}][price]" min="0" max="1000000" step="0.01" placeholder="0.00" required></label><label>Duración (minutos)<input type="number" name="services[${nextIndex}][duration_minutes]" value="60" min="5" max="480" step="5" required></label><button class="button button-small service-remove" type="button" data-remove-service aria-label="Quitar servicio">×</button>`;
        list.append(row);
        nextIndex += 1;
        row.querySelector('input')?.focus();
    });

    list?.addEventListener('click', (event) => {
        const removeButton = event.target.closest('[data-remove-service]');
        if (removeButton) removeButton.closest('.service-row')?.remove();
    });

    document.querySelectorAll('[data-closed-toggle]').forEach((checkbox) => {
        const updateHours = () => {
            checkbox.closest('[data-hours-row]')?.querySelectorAll('input[type="time"]').forEach((input) => {
                input.disabled = checkbox.checked;
            });
        };
        checkbox.addEventListener('change', updateHours);
        updateHours();
    });

    const backgroundMode = document.querySelector('[data-background-mode]');
    const updateBackground = () => {
        const primary = document.querySelector('[name="brand_background"]')?.value || '#101411';
        const secondary = document.querySelector('[name="brand_background_secondary"]')?.value || '#293a27';
        document.body.style.background = backgroundMode?.value === 'gradient'
            ? `linear-gradient(135deg, ${primary} 0%, ${secondary} 100%) fixed`
            : `${primary} fixed`;
    };

    document.querySelectorAll('.color-field input[type="color"]').forEach((input) => {
        const updateColor = () => {
            const properties = { brand_primary: '--green', brand_sidebar: '--sidebar-bg' };
            if (properties[input.name]) document.documentElement.style.setProperty(properties[input.name], input.value);
            const value = input.parentElement.querySelector('code');
            if (value) value.textContent = input.value;
            updateBackground();
        };
        input.addEventListener('input', updateColor);
        updateColor();
    });

    backgroundMode?.addEventListener('change', updateBackground);
    updateBackground();

    const logoInput = document.querySelector('[data-logo-input]');
    const preview = document.querySelector('[data-logo-preview]');
    const previewContainer = document.querySelector('[data-logo-preview-container]');
    logoInput?.addEventListener('change', () => {
        const file = logoInput.files?.[0];
        if (!file || !file.type.startsWith('image/')) return;
        const image = preview || document.createElement('img');
        image.src = URL.createObjectURL(file);
        image.alt = 'Vista previa del logotipo';
        if (!preview) {
            image.dataset.logoPreview = '';
            previewContainer.append(image, document.createTextNode('Vista previa'));
            previewContainer.hidden = false;
        }
    });
})();
