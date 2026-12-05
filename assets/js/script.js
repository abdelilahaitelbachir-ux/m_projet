document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('seatForm');
    if (!form) return;

    const max = Number(form.dataset.max);
    const boxes = [...form.querySelectorAll('input[name="seats[]"]')];
    const countOutput = document.getElementById('selectedCount');
    const totalOutput = document.getElementById('selectedTotal');

    function updateSummary() {
        const selected = boxes.filter(box => box.checked);
        const total = selected.reduce((sum, box) => sum + (Number(box.dataset.price) || 0), 0);
        countOutput.textContent = `${selected.length} / ${max}`;
        totalOutput.textContent = total.toLocaleString('fr-FR', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }) + ' MAD';
        boxes.forEach(box => {
            // Les sièges déjà réservés restent toujours désactivés
            if (box.closest('.seat-booked')) { box.disabled = true; return; }
            box.disabled = !box.checked && selected.length >= max;
        });
    }

    boxes.forEach(box => box.addEventListener('change', updateSummary));

    form.addEventListener('submit', event => {
        if (boxes.filter(box => box.checked).length !== max) {
            event.preventDefault();
            alert(`Veuillez sélectionner exactement ${max} siège(s).`);
        }
    });
    updateSummary();
});
