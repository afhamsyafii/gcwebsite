import '../css/software-solutions.css';

const catalogue = document.querySelector('[data-software-catalogue]');
const controls = catalogue?.querySelector('[data-software-controls]');

if (controls) {
    const input = controls.querySelector('[data-software-search]');
    const count = controls.querySelector('[data-software-count]');
    const filters = [...controls.querySelectorAll('[data-software-filter]')];
    const resets = [...catalogue.querySelectorAll('[data-software-reset]')];
    const empty = catalogue.querySelector('[data-software-empty]');
    const normalize = (text) => text.normalize('NFC').toLowerCase().trim();
    const cards = [...catalogue.querySelectorAll('[data-software-card]')].map((element) => ({
        element,
        category: element.dataset.softwareCard,
        text: normalize([...element.querySelectorAll('[data-software-index]')].map((field) => field.textContent).join(' ')),
    }));

    let category = '';

    function updateResults() {
        const query = normalize(input.value);
        const terms = query.split(/\s+/u).filter(Boolean);
        let visible = 0;

        for (const card of cards) {
            const matches = (!category || card.category === category) && terms.every((term) => card.text.includes(term));
            card.element.hidden = !matches;
            visible += Number(matches);
        }

        const status = `${visible} ${visible === 1 ? 'solution' : 'solutions'}`;
        if (count.textContent !== status) count.textContent = status;
        empty.hidden = visible > 0;
        resets[0].hidden = visible === 0 || (!query && !category);
        for (const filter of filters) {
            filter.setAttribute('aria-pressed', String(filter.dataset.softwareFilter === category));
        }
    }

    controls.querySelector('form').addEventListener('submit', (event) => event.preventDefault());
    input.addEventListener('input', updateResults);
    for (const filter of filters) {
        filter.addEventListener('click', () => {
            category = filter.dataset.softwareFilter;
            updateResults();
        });
    }

    for (const reset of resets) {
        reset.addEventListener('click', () => {
            input.value = '';
            category = '';
            input.focus();
            updateResults();
        });
    }

    updateResults();
    controls.hidden = false;
}
