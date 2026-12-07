(() => {
    const plan = document.querySelector('[data-member-plan]');
    const expiry = document.querySelector('[data-member-expires-at]');
    const trainerField = document.querySelector('[data-trainer-field]');
    const trainerSelect = document.querySelector('[data-trainer-select]');
    if (!plan || !expiry) return;

    const registrationDate = document.querySelector('input[readonly][type="date"]');
    const updateExpiry = () => {
        const days = Number(plan.selectedOptions[0]?.dataset.durationDays || 0);
        const start = registrationDate?.value;
        if (!days || !start) {
            expiry.value = '';
            return;
        }
        const [year, month, day] = start.split('-').map(Number);
        const date = new Date(year, month - 1, day);
        date.setDate(date.getDate() + days);
        expiry.value = `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
    };

    const updateTrainer = () => {
        if (!trainerField || !trainerSelect) return;
        const isVip = plan.selectedOptions[0]?.dataset.vip === '1';
        trainerField.hidden = !isVip;
        trainerSelect.disabled = !isVip || trainerSelect.options.length < 2;
        if (!isVip) trainerSelect.value = '';
    };

    plan.addEventListener('change', updateExpiry);
    plan.addEventListener('change', updateTrainer);
    updateExpiry();
    updateTrainer();
})();
