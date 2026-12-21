(() => {
    const picker = document.querySelector('.tc-store .tc-layout-picker');
    if (!picker) return;

    const toolbar = picker.closest('.tc-catalog-toolbar');
    const key = 'techcloud.catalog.layout';
    function apply(view) {
        toolbar.dataset.layout = view;
        for (const button of picker.querySelectorAll('button')) {
            button.setAttribute('aria-pressed', String(button.dataset.view === view));
        }
    }

    let initial = 'grid';
    try {
        if (localStorage.getItem(key) === 'list') initial = 'list';
    } catch { /* Storage is optional. */ }
    apply(initial);
    picker.hidden = false;

    picker.addEventListener('click', event => {
        const button = event.target.closest('button[data-view]');
        if (!button) return;
        apply(button.dataset.view);
        try {
            localStorage.setItem(key, button.dataset.view);
        } catch { /* The choice still applies on this page. */ }
    });
})();
