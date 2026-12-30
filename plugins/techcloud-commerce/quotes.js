(() => {
    const key = 'techcloud.quote.v1';
    const dialog = document.querySelector('#tcq');
    const form = document.querySelector('#contact-form');
    const params = new URLSearchParams(location.search);
    let items = [];
    function restore() {
        try {
            const saved = JSON.parse(localStorage.getItem(key));
            items = Array.isArray(saved) ? saved.filter(i => i && typeof i.name === 'string' &&
                typeof i.id === 'string' && Number.isInteger(i.qty) && i.qty > 0 && i.qty <= 99999) : [];
        } catch { /* Report unavailable storage when a visitor adds a product. */ }
    }
    restore();

    function message() {
        return ['Please send me a quotation for the following items:', '',
            ...items.map(i => i.qty + ' × ' + i.name + (i.sku ? ' [' + i.sku + ']' : ' (#' + i.id.split(':')[0] + ')'))
        ].join('\n');
    }
    if (form) {
        const text = form.querySelector('[name="message"]');
        const service = form.querySelector('[name="service"]');
        if (params.has('tc_quote') && items.length && text && !text.value) {
            text.value = message() + '\n\n';
            if (service) service.value = 'not-sure';
            form.querySelector('h2').textContent = 'Request a bulk quote';
            form.querySelector('.form-intro').textContent = 'Review your list and add any delivery or installation requirements below.';
        }
        // Clear only the submitted list after the existing enquiry handler
        // confirms receipt, leaving changes in other tabs untouched.
        try {
            form.addEventListener('submit', () => {
                if (items.length && text.value.includes(message())) sessionStorage.setItem(key, JSON.stringify(items));
                else sessionStorage.removeItem(key);
            });
            if (params.get('enquiry') === 'received' && form.querySelector('.is-success:not([hidden])')) {
                if (sessionStorage.getItem(key) === localStorage.getItem(key)) localStorage.removeItem(key);
                sessionStorage.removeItem(key);
            }
        } catch { /* The regular enquiry form remains available. */ }
    }
    if (!dialog) return;
    const lines = dialog.querySelector('[data-lines]');
    const status = dialog.querySelector('[role=status]');
    const request = dialog.querySelector('[data-request]');
    const open = document.createElement('button');
    open.type = 'button';
    open.className = 'tcq-open';
    open.setAttribute('aria-haspopup', 'dialog');
    open.onclick = () => dialog.showModal();
    document.querySelector('.tc-store-nav')?.append(open);
    dialog.querySelector('[data-close]').onclick = () => dialog.close();

    function sync(save = true) {
        open.textContent = 'Quote (' + items.length + ')';
        const tooLong = message().length > 4900;
        status.textContent = !items.length ? 'Your quote list is empty.' :
            tooLong ? 'Please split this request into smaller lists.' : '';
        request.hidden = !items.length || tooLong;
        if (save) {
            try { localStorage.setItem(key, JSON.stringify(items)); }
            catch {
                status.textContent = 'Allow browser storage to save your list, or use the product enquiry link.';
                request.hidden = true;
                return false;
            }
        }
        return true;
    }
    function render() {
        lines.replaceChildren();
        for (const item of items) {
            const row = document.createElement('div');
            row.className = 'tcq-line';
            const label = document.createElement('strong');
            label.textContent = item.name;
            const sku = document.createElement('small');
            sku.textContent = item.sku;
            label.append(sku);
            const input = document.createElement('input');
            input.type = 'number';
            input.min = 1;
            input.max = 99999;
            input.value = item.qty;
            input.setAttribute('aria-label', 'Quantity for ' + item.name);
            input.onchange = () => {
                item.qty = Math.min(99999, Math.max(1, Math.floor(Number(input.value) || 1)));
                input.value = item.qty;
                sync();
            };
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.textContent = 'Remove';
            remove.setAttribute('aria-label', 'Remove ' + item.name);
            remove.onclick = () => {
                items = items.filter(i => i.id !== item.id);
                sync();
                render();
                (lines.querySelector('input') || dialog.querySelector('[data-close]')).focus();
            };
            row.append(label, input, remove);
            lines.append(row);
        }
    }
    document.querySelectorAll('.tcq-add').forEach(link => {
        link.onclick = event => {
            if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || typeof dialog.showModal !== 'function') return;
            let {id, name, sku} = link.dataset;
            const summary = link.closest('.summary');
            const variation = summary?.querySelector('form.variations_form');
            if (Number(variation?.elements.variation_id?.value) > 0) {
                const options = [...variation.querySelectorAll('select[name^="attribute_"]')];
                const choices = options.map(option => option.selectedOptions[0]?.textContent.trim()).filter(Boolean);
                id = variation.elements.variation_id.value + ':' + new URLSearchParams(options.map(option => [option.name, option.value])).toString();
                if (choices.length) name += ' (' + choices.join(', ') + ')';
                sku = summary.querySelector('.product_meta .sku')?.textContent.trim() || sku;
            }
            const qty = Math.min(99999, Math.max(1, parseInt(summary?.querySelector('form.cart:not(.grouped_form) input.qty')?.value, 10) || 1));
            event.preventDefault();
            const existing = items.find(i => i.id === id);
            if (existing) existing.qty = Math.min(99999, existing.qty + qty);
            else items.push({id, name, sku, qty});
            if (!sync()) {
                location.assign(link.href);
                return;
            }
            render();
            dialog.showModal();
        };
    });
    sync(false);
    render();
    function refresh() {
        restore();
        sync(false);
        render();
    }
    window.addEventListener('pageshow', event => { if (event.persisted) refresh(); });
    window.addEventListener('storage', event => { if (event.key === key) refresh(); });
})();
