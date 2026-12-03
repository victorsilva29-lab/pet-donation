(() => {
    const gallery = document.querySelector('[data-pet-gallery]');
    if (!gallery) return;
    const thumbnails = [...gallery.querySelectorAll('[data-gallery-index]')];
    const dialog = document.getElementById('pet-photo-dialog');
    const mainImage = document.getElementById('gallery-main-image');
    const expandedImage = document.getElementById('gallery-expanded-image');
    const counter = dialog.querySelector('[data-gallery-counter]');
    let selected = 0;
    const select = (index) => {
        selected = (index + thumbnails.length) % thumbnails.length;
        const photo = thumbnails[selected].querySelector('img');
        mainImage.src = photo.src;
        expandedImage.src = photo.src;
        expandedImage.alt = photo.alt + ' — ' + (selected + 1) + ' de ' + thumbnails.length;
        thumbnails.forEach((button, i) => {
            button.classList.toggle('is-selected', i === selected);
            button.setAttribute('aria-pressed', String(i === selected));
        });
        counter.textContent = (selected + 1) + ' / ' + thumbnails.length;
        const mainCounter = gallery.querySelector('[data-gallery-main-counter]');
        if (mainCounter) mainCounter.textContent = counter.textContent;
    };
    gallery.querySelectorAll('[data-gallery-step]').forEach(button => {
        button.hidden = false;
        button.addEventListener('click', () => select(selected + Number(button.dataset.galleryStep)));
    });
    thumbnails.forEach((button, index) => button.addEventListener('click', () => select(index)));
    gallery.querySelector('[data-gallery-open]').addEventListener('click', () => {
        select(selected);
        dialog.showModal();
        document.body.classList.add('gallery-is-open');
    });
    dialog.querySelector('[data-gallery-close]').addEventListener('click', () => dialog.close());
    dialog.querySelector('[data-gallery-previous]').addEventListener('click', () => select(selected - 1));
    dialog.querySelector('[data-gallery-next]').addEventListener('click', () => select(selected + 1));
    dialog.addEventListener('close', () => document.body.classList.remove('gallery-is-open'));
    dialog.addEventListener('click', (event) => {
        const box = dialog.getBoundingClientRect();
        if (event.target === dialog && (event.clientX < box.left || event.clientX > box.right || event.clientY < box.top || event.clientY > box.bottom)) dialog.close();
    });
    dialog.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowLeft') { event.preventDefault(); select(selected - 1); }
        if (event.key === 'ArrowRight') { event.preventDefault(); select(selected + 1); }
    });
    if (thumbnails.length === 1) {
        dialog.querySelector('[data-gallery-previous]').disabled = true;
        dialog.querySelector('[data-gallery-next]').disabled = true;
    }
    select(0);
})();
