(() => {
    const dialog = document.getElementById('success-message');
    if (!dialog) return;
    dialog.addEventListener('close', () => document.body.classList.remove('success-dialog-open'));
    dialog.showModal();
    document.body.classList.add('success-dialog-open');
})();
