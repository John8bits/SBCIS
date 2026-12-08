(() => {
    const dialogs = [...document.querySelectorAll('.compiled-page dialog.compiled-dialog')];
    if (!dialogs.length) return;

    const openDialog = (dialog) => {
        if (!dialog) return;
        dialogs.forEach((other) => {
            if (other !== dialog && other.open) other.close();
        });
        document.querySelectorAll('.compiled-menu[open]').forEach((menu) => { menu.open = false; });
        if (!dialog.open) dialog.showModal();
        document.body.classList.add('compiled-dialog-open');
        const firstField = dialog.querySelector('input:not([type="hidden"]), select');
        if (firstField) requestAnimationFrame(() => firstField.focus());
    };

    const initial = document.querySelector('#compiled-preview-dialog[data-initial-open]')
        || document.querySelector('#compiled-new-dialog[data-initial-open], #compiled-rename-dialog[data-initial-open], #compiled-replace-dialog[data-initial-open]')
        || document.querySelector('.compiled-detail-dialog[data-initial-open]');
    dialogs.forEach((dialog) => {
        if (dialog.hasAttribute('data-initial-open')) dialog.removeAttribute('open');
        dialog.addEventListener('close', () => {
            if (!dialogs.some((other) => other.open)) document.body.classList.remove('compiled-dialog-open');
        });
    });
    if (initial) openDialog(initial);

    document.addEventListener('click', (event) => {
        const open = event.target.closest('[data-open-dialog]');
        if (open) {
            const dialog = document.getElementById(open.dataset.openDialog);
            if (dialog) {
                event.preventDefault();
                openDialog(dialog);
            }
            return;
        }
        const close = event.target.closest('[data-close-dialog]');
        if (close) {
            const dialog = close.closest('dialog');
            if (dialog) {
                event.preventDefault();
                dialog.close();
                if (close instanceof HTMLAnchorElement) history.replaceState(null, '', close.href);
            }
            return;
        }
        document.querySelectorAll('.compiled-menu[open]').forEach((menu) => {
            if (!menu.contains(event.target)) menu.open = false;
        });
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            document.querySelectorAll('.compiled-menu[open]').forEach((menu) => { menu.open = false; });
        }
    });
    document.querySelectorAll('.compiled-manage-form[data-compiled-submit]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const button = event.submitter;
            if (!button?.dataset.loadingLabel) return;
            form.dataset.submitting = 'true';
            button.textContent = button.dataset.loadingLabel;
        });
    });
})();
