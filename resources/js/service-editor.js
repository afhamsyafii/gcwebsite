document.querySelectorAll('[data-service-section]').forEach((section) => {
    const kind = section.dataset.serviceSection;
    const label = section.dataset.rowLabel;
    const list = section.querySelector('[data-section-list]');
    const empty = section.querySelector('[data-section-empty]');
    const status = section.querySelector('[data-section-status]');
    const add = section.querySelector('[data-section-add]');
    const template = section.querySelector('template');

    function updateRows() {
        const rows = Array.from(list.children);
        rows.forEach((row, index) => {
            const title = label + ' ' + (index + 1);
            row.querySelector('[data-row-title]').textContent = title;
            row.querySelector('[data-row-controls]').hidden = false;
            row.querySelectorAll('[data-row-field]').forEach((input) => {
                const field = input.dataset.rowField;
                const id = 'service-' + kind + '-' + index + '-' + field;
                input.name = 'sections[' + kind + '][' + index + '][' + field + ']';
                input.id = id;
                row.querySelector('[data-row-label="' + field + '"]').htmlFor = id;
                const error = row.querySelector('[data-row-error="' + field + '"]');
                if (error) {
                    error.id = id + '-error';
                    input.setAttribute('aria-describedby', error.id);
                }
            });
            const up = row.querySelector('[data-row-action="up"]');
            const down = row.querySelector('[data-row-action="down"]');
            const remove = row.querySelector('[data-row-action="remove"]');
            up.disabled = index === 0;
            down.disabled = index === rows.length - 1;
            up.setAttribute('aria-label', 'Move ' + title.toLowerCase() + ' up');
            down.setAttribute('aria-label', 'Move ' + title.toLowerCase() + ' down');
            remove.setAttribute('aria-label', 'Remove ' + title.toLowerCase());
        });
        empty.hidden = rows.length > 0;
        add.disabled = rows.length >= 20;
    }

    add.hidden = false;
    add.addEventListener('click', () => {
        list.append(template.content.cloneNode(true));
        updateRows();
        list.lastElementChild.querySelector('[data-row-field="title"]').focus();
        status.textContent = label + ' added.';
    });

    list.addEventListener('click', (event) => {
        const button = event.target.closest('[data-row-action]');
        if (!button) return;

        const row = button.closest('[data-section-row]');
        const action = button.dataset.rowAction;
        const previous = row.previousElementSibling;
        const next = row.nextElementSibling;
        if (action === 'remove') {
            row.remove();
            updateRows();
            (next?.querySelector('[data-row-field="title"]') || previous?.querySelector('[data-row-field="title"]') || add).focus();
            status.textContent = label + ' removed. Save changes to apply.';
            return;
        }

        if (action === 'up' && previous) list.insertBefore(row, previous);
        if (action === 'down' && next) list.insertBefore(next, row);
        updateRows();
        (button.disabled ? row.querySelector('[data-row-field="title"]') : button).focus();
        status.textContent = 'Moved to position ' + (Array.from(list.children).indexOf(row) + 1) + '.';
    });

    updateRows();
});
