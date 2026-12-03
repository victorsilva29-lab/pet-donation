document.addEventListener('DOMContentLoaded', () => {
    const button = document.querySelector('[data-copy-pet-link]');
    const feedback = document.querySelector('.profile-share-feedback');
    if (button && feedback && navigator.clipboard?.writeText) {
        button.hidden = false;
        button.addEventListener('click', async () => {
            try {
                const url = new URL(window.location.href);
                url.search = '';
                url.hash = '';
                await navigator.clipboard.writeText(url.href);
                feedback.textContent = 'Link copiado. Agora é só compartilhar.';
            } catch {
                feedback.textContent = 'Não foi possível copiar. Copie o endereço na barra do navegador.';
            }
        });
    }
});
