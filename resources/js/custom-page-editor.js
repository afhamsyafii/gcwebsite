export function enhanceCustomPageEditor() {
    const form = document.querySelector('[data-custom-page-form]');
    if (!form) return;

    const type = form.elements.page_type;
    const sections = form.querySelectorAll('[data-page-content]');
    const descriptions = form.querySelectorAll('[data-type-description]');
    const warning = form.querySelector('[data-page-type-warning]');
    const width = form.elements.content_width;
    const content = form.elements.page_content;
    let editor;

    function updateType() {
        sections.forEach((section) => {
            section.hidden = section.disabled = section.dataset.pageContent !== type.value;
        });
        descriptions.forEach((description) => {
            description.hidden = description.dataset.typeDescription !== type.value;
        });
        if (warning) warning.hidden = type.value === form.dataset.originalType;
    }

    function updateUrl() {
        const group = form.elements.page_group_id.selectedOptions[0].dataset.slug;
        const generated = form.elements.page_name.value.trim().normalize('NFKD')
            .replace(/\p{Mark}/gu, '').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
        const slug = form.elements.slug.value.trim() || form.dataset.originalSlug || generated;
        form.querySelector('#page-url').textContent = `/pages/${group ? group + '/' : ''}${slug}`;
    }

    function updateWidth() {
        editor?.getBody()?.classList.toggle('custom-page-rich-text--wide', width.value === 'wide');
    }

    form.addEventListener('input', updateUrl);
    type.addEventListener('change', updateType);
    width.addEventListener('change', updateWidth);
    form.addEventListener('submit', () => editor?.save());
    updateType();
    updateUrl();

    window.tinymce?.init({
        target: content,
        license_key: 'gpl',
        promotion: false,
        branding: false,
        plugins: 'fullscreen image link lists table wordcount help',
        menubar: 'edit view format table help',
        toolbar: 'undo redo | blocks fontfamily fontsize lineheight | bold italic underline strikethrough forecolor backcolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | link image table hr blockquote | removeformat fullscreen',
        toolbar_mode: 'sliding',
        height: 480,
        content_css: content.dataset.contentStyles,
        body_class: 'custom-page-rich-text',
        font_family_formats: 'System UI=system-ui,sans-serif; Arial=Arial,Helvetica,sans-serif; Georgia=Georgia,serif; Times New Roman=Times New Roman,Times,serif; Verdana=Verdana,sans-serif; Courier New=Courier New,monospace',
        font_size_formats: '12px 14px 16px 18px 20px 24px 28px 32px 40px 48px 64px',
        line_height_formats: '1 1.2 1.4 1.6 1.8 2 2.5 3',
        block_formats: 'Paragraph=p; Heading 1=h1; Heading 2=h2; Heading 3=h3; Heading 4=h4; Heading 5=h5; Heading 6=h6; Preformatted=pre',
        image_list: JSON.parse(document.getElementById('custom-page-media').textContent),
        image_caption: true,
        paste_data_images: false,
        automatic_uploads: false,
        link_target_list: false,
        link_title: true,
        convert_urls: false,
        table_sizing_mode: 'relative',
        table_advtab: false,
        contextmenu: 'link image table',
        setup(instance) {
            editor = instance;
            instance.on('init', updateWidth);
            instance.on('input change undo redo', () => instance.save());
        },
    });
}
