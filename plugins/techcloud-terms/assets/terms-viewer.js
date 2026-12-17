(() => {
    const viewer = document.getElementById('document-page');
    if (!viewer) return;

    const form = viewer.querySelector('form');
    const field = form.elements.terms_sheet;
    const last = Number(field.max);
    const image = viewer.querySelector('.terms-canvas img');
    const canvas = image.parentElement;
    const links = viewer.querySelectorAll('a[data-step]');
    const status = viewer.querySelector('[data-page-status]');
    const assetBase = image.src;
    let current = Number(field.value);

    function pageUrl(number) {
        const url = new URL(location.href);
        url.searchParams.set('terms_sheet', number);
        return url;
    }

    function imageUrl(number) {
        return new URL('page-' + String(number).padStart(2, '0') + '.webp', assetBase).href;
    }

    function showPage(number, saveHistory) {
        if (saveHistory && number !== current) history.pushState(null, '', pageUrl(number));
        current = number;
        field.value = number;
        const label = 'Document page ' + number + ' of ' + last;
        image.alt = label;
        canvas.setAttribute('aria-label', label + '. Choose Web version for accessible text.');
        image.src = imageUrl(number);
        canvas.scrollLeft = 0;
        canvas.scrollTop = 0;
        status.textContent = label;

        for (const link of links) {
            const target = current + Number(link.dataset.step);
            if (target >= 1 && target <= last) {
                link.href = pageUrl(target);
                link.removeAttribute('aria-disabled');
            } else {
                link.removeAttribute('href');
                link.setAttribute('aria-disabled', 'true');
            }
        }
    }

    for (const link of links) {
        link.addEventListener('click', event => {
            if (!link.hasAttribute('href') || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            showPage(current + Number(link.dataset.step), true);
        });
    }
    form.addEventListener('submit', event => {
        event.preventDefault();
        if (form.reportValidity()) showPage(field.valueAsNumber, true);
    });
    window.addEventListener('popstate', () => {
        const value = Number(new URL(location.href).searchParams.get('terms_sheet'));
        showPage(Number.isInteger(value) ? Math.min(last, Math.max(1, value)) : 1, false);
    });

    function preloadNext() {
        if (current < last) new Image().src = imageUrl(current + 1);
    }
    image.addEventListener('load', preloadNext);
    if (image.complete) preloadNext();
})();
