for (const editor of document.querySelectorAll('[data-profile-rows]')) {
    const list = editor.querySelector('[data-profile-list]');
    const template = editor.querySelector('[data-profile-template]');
    const add = editor.querySelector('[data-profile-add]');
    const limitMessage = editor.querySelector('[data-profile-limit]');
    if (!list || !template || !add || !limitMessage) continue;

    let next = Number(editor.dataset.next);
    const limit = Number(editor.dataset.limit);
    const updateLimit = () => {
        const full = list.childElementCount >= limit;
        add.disabled = full;
        limitMessage.hidden = !full;
    };

    add.hidden = false;
    updateLimit();
    add.addEventListener('click', () => {
        if (list.childElementCount >= limit) return;
        const fragment = template.content.cloneNode(true);
        for (const node of fragment.querySelectorAll('*')) {
            for (const attribute of node.attributes) {
                if (attribute.value.includes('__row__')) {
                    attribute.value = attribute.value.replaceAll('__row__', String(next));
                }
            }
        }
        next += 1;
        const row = fragment.querySelector('[data-profile-row]');
        list.append(fragment);
        row.querySelector('input[required]').focus();
        updateLimit();
    });

    list.addEventListener('click', (event) => {
        const discard = event.target.closest('[data-profile-discard]');
        if (!discard) return;
        discard.closest('[data-profile-row]').remove();
        updateLimit();
        add.focus();
    });
}
