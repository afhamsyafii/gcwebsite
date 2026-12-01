const form = document.querySelector('[data-career-application]');

if (form) {
    const button = form.querySelector('[data-submit-application]');
    const buttonLabel = button.querySelector('span');
    const status = document.querySelector('[data-career-status]');
    const files = form.querySelectorAll('[data-career-file]');

    function showFilename(input) {
        const output = input.parentElement.querySelector('[data-career-filename]');
        const name = input.files[0]?.name ?? '';
        output.textContent = name;
        output.hidden = !name;
    }

    for (const input of files) {
        input.addEventListener('change', () => showFilename(input));
    }

    form.addEventListener('submit', (event) => {
        if (button.disabled) {
            event.preventDefault();
            return;
        }
        button.disabled = true;
        buttonLabel.textContent = 'Submitting…';
        status.textContent = 'Submitting your application.';
        form.setAttribute('aria-busy', 'true');
    });

    window.addEventListener('pageshow', (event) => {
        button.disabled = false;
        buttonLabel.textContent = 'Submit application';
        status.textContent = '';
        form.removeAttribute('aria-busy');
        for (const input of files) showFilename(input);
        if (!event.persisted) document.querySelector('[data-career-errors]')?.focus();
    });
}
