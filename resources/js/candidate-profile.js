document.querySelectorAll('[data-career-repeater]').forEach((repeater) => {
    const rows = repeater.querySelector('[data-career-rows]');
    const template = repeater.querySelector('template[data-career-template]');
    const addButton = repeater.querySelector('[data-career-add]');

    if (!(rows instanceof HTMLElement) || !(template instanceof HTMLTemplateElement) || !(addButton instanceof HTMLButtonElement)) {
        return;
    }

    addButton.addEventListener('click', () => {
        const index = Number.parseInt(repeater.dataset.nextIndex ?? '0', 10);
        if (!Number.isInteger(index) || index < 0) {
            throw new TypeError('The career profile row index is invalid.');
        }

        repeater.dataset.nextIndex = String(index + 1);
        const row = template.content.cloneNode(true);
        row.querySelectorAll('[name], [id], [for], [data-career-row]').forEach((element) => {
            ['name', 'id', 'for', 'data-career-row'].forEach((attribute) => {
                const value = element.getAttribute(attribute);
                if (value) element.setAttribute(attribute, value.replaceAll('__INDEX__', String(index)));
            });
        });
        rows.append(row);
    });

    rows.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) return;

        const removeButton = event.target.closest('[data-career-remove]');
        if (!(removeButton instanceof HTMLButtonElement)) return;

        const row = removeButton.closest('[data-career-row]');
        if (!(row instanceof HTMLElement)) return;

        if (rows.querySelectorAll('[data-career-row]').length === 1) {
            row.querySelectorAll('input:not([type="hidden"]), textarea').forEach((field) => {
                if (field instanceof HTMLInputElement || field instanceof HTMLTextAreaElement) {
                    if (field.type === 'checkbox') field.checked = false;
                    else field.value = '';
                }
            });
            return;
        }

        row.remove();
    });
});
