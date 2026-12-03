document.addEventListener('DOMContentLoaded', () => {
    const results = document.getElementById('catalog-results');
    const switcher = document.querySelector('.catalog-view-switch');
    if (results && switcher) {
        switcher.hidden = false;
        switcher.querySelectorAll('button').forEach(button => {
            button.addEventListener('click', () => {
                results.classList.toggle('catalog-list', button.dataset.catalogView === 'list');
                switcher.querySelectorAll('button').forEach(other => other.setAttribute('aria-pressed', String(other === button)));
            });
        });
    }
    const order = document.getElementById('catalog-order');
    if (order) {
        order.addEventListener('change', () => order.form.requestSubmit());
    }
});
