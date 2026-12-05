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

    const organizationAddressPreview = document.querySelector('[data-org-address-preview]');
    const organizationAddressFields = [
        'org-address-street',
        'org-address-number',
        'org-address-complement',
        'org-address-neighborhood',
        'org-address-city',
        'org-address-state',
        'org-address-postal-code',
    ].map(id => document.getElementById(id)).filter(Boolean);

    if (organizationAddressPreview && organizationAddressFields.length) {
        const updateOrganizationAddressPreview = () => {
            const values = organizationAddressFields.map(field => field.value.trim()).filter(Boolean);
            const street = values.splice(0, 2).join(', ');
            const address = [street, ...values].filter(Boolean).join(', ');

            organizationAddressPreview.textContent = address || 'Endereço ainda não informado';
        };

        organizationAddressFields.forEach(field => field.addEventListener('input', updateOrganizationAddressPreview));
        updateOrganizationAddressPreview();
    }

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
