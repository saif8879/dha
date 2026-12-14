/* Quick "Add Lead" form on the dashboard. The server keeps the rules; this only shows its answers beside the right field. */
window.DhanodeLeadForm = function ({ onSaved }) {
    const modal = document.getElementById('addLeadModal'), form = modal?.querySelector('[data-lead-form]');
    if (!form) return;
    const problem = form.querySelector('[data-form-error]'), submit = form.querySelector('[data-submit]');
    const csrf = document.querySelector('meta[name="csrf-token"]').content;

    document.querySelectorAll('[data-open-lead-form]').forEach(link => link.addEventListener('click', event => {
        if (event.ctrlKey || event.metaKey || event.shiftKey) return; // Opens the full page in a new tab, as usual.
        event.preventDefault();
        bootstrap.Modal.getOrCreateInstance(modal).show();
    }));
    modal.addEventListener('shown.bs.modal', () => form.elements.first_name.focus());

    function clear(field) {
        field.classList.remove('is-invalid');
        field.removeAttribute('aria-describedby');
        field.parentElement.querySelector('.invalid-feedback')?.remove();
    }
    function invalid(name, message) {
        const field = form.elements[name];
        if (!field?.id) return false;
        clear(field);
        const note = document.createElement('div');
        note.className = 'invalid-feedback';
        note.id = `${field.id}Error`;
        note.textContent = message;
        field.classList.add('is-invalid');
        field.setAttribute('aria-describedby', note.id);
        field.parentElement.append(note);
        return true;
    }
    form.addEventListener('input', event => clear(event.target));
    form.elements.mobile.addEventListener('input', event => { event.target.value = event.target.value.replace(/\D/g, ''); });

    form.addEventListener('submit', async event => {
        event.preventDefault();
        form.querySelectorAll('.is-invalid').forEach(clear);
        problem.hidden = true;
        const missing = [...form.querySelectorAll('[required]')].filter(field => !field.value.trim());
        missing.forEach(field => invalid(field.name, 'This field is required.'));
        if (missing.length) return missing[0].focus();
        submit.disabled = true;
        submit.textContent = 'Saving…';
        try {
            const response = await fetch(form.action, { method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf }, body: new FormData(form) });
            const answer = await response.json().catch(() => ({}));
            if (response.status === 422 && answer.errors) {
                const loose = Object.entries(answer.errors).filter(([name, messages]) => !invalid(name, messages[0])).map(([, messages]) => messages[0]);
                if (loose.length) { problem.textContent = loose.join(' '); problem.hidden = false; }
                form.querySelector('.is-invalid')?.focus();
                return;
            }
            if (response.status === 419) throw new Error('Your session has ended. Reload the page and sign in again.');
            if (!response.ok) throw new Error((response.status < 500 && answer.message) || 'The lead could not be saved. Please try again.');
            bootstrap.Modal.getInstance(modal)?.hide();
            form.reset();
            onSaved(answer);
        } catch (error) {
            problem.textContent = error instanceof TypeError ? 'No connection. Check your internet and try again.' : error.message;
            problem.hidden = false;
        } finally {
            submit.disabled = false;
            submit.textContent = 'Add Lead';
        }
    });
};
