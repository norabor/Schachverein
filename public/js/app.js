// Small helpers for the forms. Everything also works without JavaScript.
document.addEventListener('DOMContentLoaded', () => {
    // Ask before disabling an account or similar actions.
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(form.dataset.confirm)) event.preventDefault();
        });
    });

    // Nationalities: add another country list (REQ-004).
    const addNationality = document.querySelector('[data-add-nationality]');
    if (addNationality) {
        addNationality.hidden = false;
        addNationality.addEventListener('click', () => {
            const selects = addNationality.parentElement.querySelectorAll('select');
            const copy = selects[selects.length - 1].cloneNode(true);
            copy.value = '';
            copy.setAttribute('aria-label', 'Nationality ' + (selects.length + 1));
            addNationality.before(copy);
            copy.focus();
        });
    }

    // Hint for members under 18 without parent details (REQ-016).
    const hint = document.querySelector('[data-minor-hint]');
    const birthDate = document.querySelector('#f_birth_date');
    if (hint && birthDate) {
        const parents = document.querySelectorAll('[data-parent]');
        const update = () => {
            const born = birthDate.value ? new Date(birthDate.value) : null;
            let minor = false;
            if (born && !isNaN(born)) {
                const adult = new Date(born);
                adult.setFullYear(born.getFullYear() + 18);
                minor = adult > new Date();
            }
            const hasParent = Array.from(parents).some((input) => input.value.trim() !== '');
            hint.hidden = !(minor && !hasParent);
        };
        birthDate.addEventListener('change', update);
        parents.forEach((input) => input.addEventListener('input', update));
    }

    const bank = document.querySelector('[data-bank]');
    if (!bank) return;

    // Account holder follows the member's name until someone edits it (REQ-016).
    const holder = bank.querySelector('#f_account_holder');
    const nameParts = document.querySelectorAll('[data-name-part]');
    if (holder && holder.dataset.holderUntouched) {
        const fill = () => {
            if (!holder.dataset.holderUntouched) return;
            holder.value = Array.from(nameParts).map((i) => i.value.trim()).filter(Boolean).join(' ');
        };
        holder.addEventListener('input', () => delete holder.dataset.holderUntouched);
        nameParts.forEach((input) => input.addEventListener('input', fill));
        if (!holder.value) fill();
    }

    // Suggest BIC and bank name from the IBAN (REQ-005).
    const iban = bank.querySelector('#f_iban');
    const bic = bank.querySelector('#f_bic');
    const bankName = bank.querySelector('#f_bank_name');
    const token = document.querySelector('meta[name="csrf-token"]').content;
    iban.addEventListener('change', async () => {
        const compact = iban.value.replace(/\s+/g, '').toUpperCase();
        iban.value = compact.replace(/(.{4})/g, '$1 ').trim();
        if (compact.length < 15) return;
        try {
            const response = await fetch(bank.dataset.lookupUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token },
                body: JSON.stringify({ iban: compact }),
            });
            const data = await response.json();
            if (!data.found) return;
            if (!bic.value && data.bic) bic.value = data.bic;
            if (!bankName.value && data.bank_name) bankName.value = data.bank_name;
        } catch (e) {
            // No suggestion; the fields can still be filled in by hand.
        }
    });
});
