import { enhanceCustomPageEditor } from './custom-page-editor';
const shell = document.querySelector('[data-admin-shell]');

if (shell) {
    const desktop = window.matchMedia('(min-width: 992px)');
    const sidebarToggle = shell.querySelector('[data-admin-sidebar-toggle]');
    const sidebar = shell.querySelector('#admin-sidebar');

    function setCompact(compact) {
        shell.classList.toggle('is-compact', compact);
        sidebarToggle.setAttribute('aria-expanded', String(!compact));
        sidebarToggle.setAttribute('aria-label', compact ? 'Expand navigation' : 'Collapse navigation');

        try {
            localStorage.setItem('gc-admin-sidebar', compact ? 'compact' : 'expanded');
        } catch {
            // Storage can be disabled without affecting the controls.
        }
    }

    try {
        if (localStorage.getItem('gc-admin-sidebar') === 'compact') setCompact(true);
    } catch {
        // The expanded state is usable without storage.
    }

    sidebarToggle.addEventListener('click', () => setCompact(!shell.classList.contains('is-compact')));
    sidebar.addEventListener('click', (event) => {
        const summary = event.target.closest('summary');
        if (!summary || !desktop.matches || !shell.classList.contains('is-compact')) return;

        event.preventDefault();
        setCompact(false);
        summary.parentElement.open = true;
        summary.focus();
    });

    // Keep keyboard users on the trigger when the drawer is dismissed.
    sidebar.addEventListener('hidden.bs.offcanvas', () => {
        if (!desktop.matches) shell.querySelector('[data-bs-target="#admin-sidebar"][data-bs-toggle]').focus();
    });
}

function enhanceTables() {
    if (window.simpleDatatables) {
        document.querySelectorAll('table.datatable').forEach((table) => {
            const columns = table.tHead?.rows[0]?.cells.length ?? 0;
            const rows = [...table.tBodies].flatMap((body) => [...body.rows]);
            // Empty-state rows can span the table, which this vendor expects to be rectangular.
            if (!columns || !rows.length || rows.some((row) => row.cells.length !== columns)) return;

            const currentPageOnly = table.hasAttribute('data-current-page-only');
            new window.simpleDatatables.DataTable(table, {
                paging: !currentPageOnly,
                perPageSelect: currentPageOnly ? false : [5, 10, 15, ['All', -1]],
                labels: {
                    placeholder: currentPageOnly ? 'Search this page…' : 'Search records…',
                    searchTitle: currentPageOnly ? 'Search this page' : 'Search records',
                    noRows: 'No records to show.',
                    noResults: 'No records match your search.',
                },
            });
        });
    }

    const regions = document.querySelectorAll('[data-admin-scroll-region]');
    const updateFocus = (region) => {
        const canScroll = region.scrollWidth > region.clientWidth + 1 || region.scrollHeight > region.clientHeight + 1;
        if (canScroll) region.setAttribute('tabindex', '0');
        else region.removeAttribute('tabindex');
    };
    const resize = new ResizeObserver((entries) => entries.forEach(({ target }) => updateFocus(target)));
    regions.forEach((region) => {
        resize.observe(region);
        updateFocus(region);
    });
}

function enhanceForms() {
    const pending = new Map();
    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || form.method.toLowerCase() !== 'post'
            || form.target && form.target !== '_self' || event.submitter?.formTarget && event.submitter.formTarget !== '_self') return;

        // A cancelled confirmation or client-side validation gets another attempt.
        if (pending.has(form)) {
            event.preventDefault();
            return;
        }
        queueMicrotask(() => {
            if (event.defaultPrevented) return;

            const button = event.submitter;
            pending.set(form, button);
            form.setAttribute('aria-busy', 'true');
            button?.setAttribute('aria-disabled', 'true');
        });
    });
    window.addEventListener('pageshow', () => {
        pending.forEach((button, form) => {
            form.removeAttribute('aria-busy');
            button?.removeAttribute('aria-disabled');
        });
        pending.clear();
    });

    const imagePreviews = new WeakMap();
    document.addEventListener('change', ({ target: input }) => {
        if (!(input instanceof HTMLInputElement) || !input.dataset.adminImagePreview) return;
        const image = document.getElementById(input.dataset.adminImagePreview);
        if (!image) return;
        if (!imagePreviews.has(input)) {
            imagePreviews.set(input, { original: image.getAttribute('src'), originalAlt: image.alt, url: null });
        }
        const preview = imagePreviews.get(input);
        if (preview.url) URL.revokeObjectURL(preview.url);
        const file = input.files[0];
        const previewable = file && /^image\/(?:jpeg|png|gif|webp|x-icon|vnd\.microsoft\.icon)$/.test(file.type);
        preview.url = previewable ? URL.createObjectURL(file) : null;
        const source = preview.url || preview.original;
        if (source) image.src = source;
        else image.removeAttribute('src');
        image.alt = preview.url ? 'Selected image preview' : preview.originalAlt;
        image.hidden = !source;
    });

    document.querySelectorAll('[data-admin-tag-filter]').forEach((filter) => {
        const select = document.getElementById(filter.getAttribute('aria-controls'));
        filter.closest('[data-admin-tag-search]').hidden = false;
        function updateOptions() {
            const term = filter.value.trim().toLocaleLowerCase();
            for (const option of select.options) {
                option.hidden = !option.selected && !option.textContent.toLocaleLowerCase().includes(term);
            }
        }
        filter.addEventListener('input', updateOptions);
        select.addEventListener('change', updateOptions);
    });
}

async function enhanceEditors() {
    const legacy = 'textarea[data-admin-rich-text="fallback"]';
    const editors = document.querySelectorAll(legacy);
    let summernote;
    if (editors.length && document.querySelector('meta[name="admin-rich-text"][content="summernote"]')) {
        try {
            ({ default: summernote } = await import('./admin-summernote.js'));
        } catch {
            // TinyMCE or the textarea stays usable if the enhancement cannot load.
        }
    }
    if (summernote) {
        editors.forEach((editor) => {
            summernote(editor).summernote({
                height: 320,
                toolbar: [
                    ['style', ['style']],
                    ['font', ['bold', 'italic', 'underline', 'clear']],
                    ['fontname', ['fontname']],
                    ['color', ['color']],
                    ['para', ['ul', 'ol', 'paragraph']],
                    ['table', ['table']],
                    ['insert', ['link', 'picture', 'video']],
                    ['view', ['fullscreen', 'codeview', 'help']],
                ],
            });
        });
    }

    if (!window.tinymce) return;

    const selector = summernote ? 'textarea.tinymce-editor' : 'textarea.tinymce-editor, ' + legacy;
    if (!document.querySelector(selector)) return;

    window.tinymce.init({
        license_key: 'gpl',
        selector,
        ...(document.querySelector('[data-service-overview]') ? { promotion: false, branding: false } : {}),
        plugins: 'preview importcss searchreplace autolink autosave save directionality code visualblocks visualchars fullscreen image link media codesample table charmap pagebreak nonbreaking anchor insertdatetime advlist lists wordcount help quickbars emoticons accordion',
        menubar: 'file edit view insert format tools table help',
        toolbar: 'undo redo | blocks | bold italic underline strikethrough | align numlist bullist | link image media table | forecolor backcolor removeformat | code fullscreen preview',
        autosave_ask_before_unload: true,
        autosave_interval: '30s',
        autosave_prefix: '{path}{query}-{id}-',
        autosave_restore_when_empty: false,
        autosave_retention: '2m',
        image_advtab: true,
        image_caption: true,
        height: 460,
        quickbars_selection_toolbar: 'bold italic | quicklink h2 h3 blockquote quickimage quicktable',
        toolbar_mode: 'sliding',
        contextmenu: 'link image table',
        setup: (editor) => editor.on('input change undo redo', () => editor.save()),
        content_style: 'body { font-family: system-ui, sans-serif; font-size: 16px }',
    });
}

async function renderVisitorChart() {
    const chart = document.querySelector('[data-visitor-chart]');
    if (!chart || !window.ApexCharts) return;

    const data = JSON.parse(document.getElementById('visitor-chart-data').textContent);
    chart.hidden = false;
    try {
        await new window.ApexCharts(chart, {
            chart: {
                type: 'area',
                height: 240,
                toolbar: { show: false },
                animations: { enabled: !window.matchMedia('(prefers-reduced-motion: reduce)').matches },
                fontFamily: 'inherit',
                foreColor: '#53647a',
                zoom: { enabled: false },
            },
            series: [{ name: 'Page views', data: data.values }],
            colors: ['#2563eb'],
            dataLabels: { enabled: false },
            stroke: { curve: 'straight', width: 2 },
            markers: { size: data.values.length <= 14 ? 3 : 0 },
            fill: { type: 'solid', opacity: 0.12 },
            grid: { borderColor: '#e2e8f0', padding: { left: 12, right: 28 } },
            xaxis: {
                categories: data.labels,
                labels: { hideOverlappingLabels: true, rotate: 0, trim: true },
                tickAmount: Math.min(data.labels.length, 8),
            },
            yaxis: { min: 0, forceNiceScale: true, decimalsInFloat: 0 },
        }).render();

        chart.parentElement.querySelector('.admin-chart-data').open = false;
    } catch {
        chart.hidden = true;
    }
}

document.addEventListener('DOMContentLoaded', () => {
    enhanceTables();
    document.querySelectorAll('[data-admin-row-menu]').forEach((toggle) => {
        window.bootstrap?.Dropdown.getOrCreateInstance(toggle, {
            popperConfig: (config) => ({ ...config, strategy: 'fixed' }),
        });
    });
    enhanceForms();
    enhanceEditors();
    enhanceCustomPageEditor();
    renderVisitorChart();

    const taxonomyReopen = document.querySelector('[data-taxonomy-reopen]');
    if (taxonomyReopen) {
        const modal = document.getElementById(taxonomyReopen.dataset.taxonomyReopen);
        if (modal?.classList.contains('modal')) window.bootstrap?.Modal.getOrCreateInstance(modal).show();
    }
});
