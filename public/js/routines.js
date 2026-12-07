(() => {
    const memberSelect = document.querySelector('[data-routine-member]');
    const coachField = document.querySelector('[data-routine-coach-field]');
    const coachSelect = document.querySelector('[data-routine-coach]');

    if (!memberSelect || !coachField || !coachSelect) return;

    const updateCoachVisibility = () => {
        const selectedMember = memberSelect.selectedOptions[0];
        const isVip = selectedMember?.dataset.vip === 'true';

        coachField.hidden = !isVip;
        coachSelect.disabled = !isVip;

        if (!isVip) coachSelect.value = '';
    };

    memberSelect.addEventListener('change', updateCoachVisibility);
    updateCoachVisibility();
})();
