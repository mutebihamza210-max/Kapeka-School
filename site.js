(() => {
    document.documentElement.classList.add('school-background-loading');

    const showBackground = () => {
        document.documentElement.classList.remove('school-background-loading');
        document.documentElement.classList.add('school-background-ready');
    };

    const campusPhoto = new Image();
    campusPhoto.decoding = 'async';
    campusPhoto.addEventListener('load', showBackground, { once: true });

    campusPhoto.src = new URL('image/image.png', document.baseURI).href;
    if (campusPhoto.complete && campusPhoto.naturalWidth > 0) {
        showBackground();
    } else {
        campusPhoto.addEventListener('error', showBackground, { once: true });
    }

    const photoButtons = document.querySelectorAll('[data-student-photo]');
    if (!photoButtons.length || typeof HTMLDialogElement === 'undefined') return;

    const dialog = document.createElement('dialog');
    dialog.className = 'student-photo-dialog';
    dialog.setAttribute('aria-label', 'Student photo preview');

    const closeButton = document.createElement('button');
    closeButton.className = 'student-photo-dialog__close';
    closeButton.type = 'button';
    closeButton.textContent = 'Close';

    const dialogImage = document.createElement('img');
    dialogImage.className = 'student-photo-dialog__image';
    dialog.append(closeButton, dialogImage);
    document.body.append(dialog);

    photoButtons.forEach((button) => {
        button.addEventListener('click', () => {
            dialogImage.src = new URL(button.dataset.studentPhoto, document.baseURI).href;
            dialogImage.alt = button.dataset.studentAlt || '';
            dialog.showModal();
            closeButton.focus();
        });
    });

    closeButton.addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) dialog.close();
    });
})();
