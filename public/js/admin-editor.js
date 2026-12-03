document.addEventListener('DOMContentLoaded', () => {
    const adminName = document.getElementById('admin-name');
    const namePreview = document.querySelector('[data-admin-name-preview]');
    if (adminName && namePreview) {
        const updateName = () => { namePreview.textContent = adminName.value.trim() || 'Nome do administrador'; };
        adminName.addEventListener('input', updateName);
        updateName();
    }

    document.querySelectorAll('[data-org-preview]').forEach(preview => {
        const field = document.getElementById(preview.dataset.orgPreview);
        if (field) {
            const updatePreview = () => { preview.textContent = field.value; };
            field.addEventListener('input', updatePreview);
            updatePreview();
        }
    });

    document.querySelectorAll('.pd-workspace details form').forEach(form => {
        const confirmation = form.querySelector('[name="confirmation_name"]');
        const button = form.querySelector('button[type="submit"], button:not([type])');
        if (confirmation && button) {
            const updateConfirmation = () => { button.disabled = confirmation.value.trim() === ''; };
            confirmation.addEventListener('input', updateConfirmation);
            updateConfirmation();
        }
    });
});
