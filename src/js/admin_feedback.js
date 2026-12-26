document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-toast]').forEach(message => {
        const options = {
            icon: message.dataset.icon || 'info',
            title: message.dataset.title || undefined,
            text: message.textContent.trim()
        };
        if (typeof AppToast !== 'undefined' && AppToast) AppToast.fire(options);
        else if (window.Swal) Swal.fire({ ...options, toast: true, position: 'bottom-end', showConfirmButton: false, timer: 4000 });
        else {
            message.hidden = false;
            message.className = `system-message${options.icon === 'error' ? ' error' : ''}`;
        }
    });

    const confirmAction = async options => {
        if (!window.Swal) return window.confirm(`${options.title}\n\n${options.text}`);
        const result = await Swal.fire({
            toast: false,
            position: 'center',
            icon: options.icon || 'question',
            title: options.title,
            text: options.text,
            showCancelButton: true,
            focusCancel: true,
            confirmButtonText: options.confirmText,
            cancelButtonText: options.cancelText || 'Cancel',
            confirmButtonColor: options.danger ? '#8a3f3f' : '#465e51',
            cancelButtonColor: '#6b747c',
            reverseButtons: true,
            customClass: { popup: options.danger ? 'sbcis-alert-danger' : 'sbcis-alert' }
        });
        return result.isConfirmed;
    };

    document.addEventListener('submit', async event => {
        const form = event.target.closest('.archive-record-form, .delete-admin-form, .permanent-delete-record-form');
        if (!form || form.dataset.confirmed === 'true') return;
        event.preventDefault();
        event.stopImmediatePropagation();
        if (form.classList.contains('permanent-delete-record-form')) {
            const code = form.dataset.recordName;
            const entered = window.Swal
                ? (await Swal.fire({
                    icon: 'warning', title: 'Delete this borehole permanently?',
                    text: `This removes ${code} and all its soil layers. Type the borehole ID to continue.`,
                    input: 'text', inputLabel: `Borehole ID: ${code}`, inputAttributes: { autocomplete: 'off' },
                    showCancelButton: true, focusCancel: true,
                    confirmButtonText: 'Delete permanently', cancelButtonText: 'Keep record',
                    customClass: { popup: 'sbcis-alert-danger' },
                    inputValidator: value => value === code ? undefined : 'Enter the exact borehole ID.'
                })).value
                : window.prompt(`Permanently delete ${code} and its soil layers? Type the exact borehole ID:`);
            if (entered !== code) return;
            form.querySelector('[name="confirm_code"]').value = entered;
            form.dataset.confirmed = 'true';
            form.submit();
            return;
        }
        if (form.classList.contains('delete-admin-form')) {
            const email = form.dataset.adminEmail || 'this administrator';
            const password = window.prompt('Enter your current password to delete this administrator.');
            if (!password) return;
            form.querySelector('[name="current_password"]').value = password;
            if (await confirmAction({
                icon: 'warning', title: 'Are you sure you want to delete this admin?',
                text: `${email} will permanently lose access to the admin panel.`,
                confirmText: 'Delete administrator', danger: true
            })) {
                form.dataset.confirmed = 'true';
                form.submit();
            }
            return;
        }
        const name = form.dataset.recordName || 'this borehole';
        if (await confirmAction({
            icon: 'warning', title: 'Archive this record?',
            text: `${name} will be removed from public maps and interpolation, but can be restored.`,
            confirmText: 'Archive record', danger: true
        })) {
            form.dataset.confirmed = 'true';
            form.submit();
        }
    }, true);

    document.addEventListener('submit', async event => {
        const form = event.target.closest('#logoutForm');
        if (!form || form.dataset.confirmed === 'true') return;
        event.preventDefault();
        event.stopImmediatePropagation();
        if (await confirmAction({
            title: 'Sign out?', text: 'You will be returned to the public site.',
            confirmText: 'Sign out', cancelText: 'Stay'
        })) {
            window.SBCISLoading?.show({
                title: 'Signing you out…',
                message: 'Closing your administrator session securely.'
            });
            form.dataset.confirmed = 'true';
            window.setTimeout(() => form.submit(), 90);
        }
    }, true);
});
