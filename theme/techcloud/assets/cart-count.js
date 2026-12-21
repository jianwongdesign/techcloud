(() => {
    const badge = document.getElementById('tc-cart-count');
    if (!badge) return;
    const store = 'wc/store/cart';
    const cart = wp.data.select(store);
    const value = badge.querySelector('.tc-count-value');
    const description = badge.querySelector('.screen-reader-text');
    function update() {
        const data = cart.getCartData();
        if (!cart.hasFinishedResolution('getCartData', []) || data.itemsCount == null) return;
        const count = String(data.itemsCount);
        if (value.textContent === count) return;
        value.textContent = count;
        description.textContent = data.itemsCount === 1 ? ' item in cart' : ' items in cart';
    }
    wp.data.subscribe(update, store);
    update();
})();
