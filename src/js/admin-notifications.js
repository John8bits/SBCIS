document.addEventListener('DOMContentLoaded', () => {
    const root = document.querySelector('[data-notifications-center]');
    if (!root) return;
    const dialog = document.getElementById('notification-details');
    const message = root.querySelector('.nc-live-message');
    let currentId = null;

    const announce = (value, error = false) => {
        message.hidden = false;
        message.textContent = value;
        message.classList.toggle('nc-error', error);
    };
    const updateSummary = summary => {
        for (const key of ['total', 'unread', 'critical']) {
            const target = root.querySelector(`[data-count="${key}"]`);
            if (target) target.textContent = String(summary[key]);
        }
        root.querySelector('[data-mark-all]').disabled = Number(summary.unread) === 0;
    };
    const markRow = id => {
        const row = root.querySelector(`[data-notification-row="${id}"]`);
        if (!row) return;
        row.classList.remove('nc-unread');
        row.querySelector('[data-row-status]').textContent = 'Read';
    };
    const submit = async (action, id = null) => {
        const body = new URLSearchParams({action, csrf: root.dataset.csrf});
        if (id !== null) body.set('notification_id', String(id));
        const response = await fetch('settings.php?section=notifications', {
            method: 'POST', body, credentials: 'same-origin',
            headers: {'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json'}
        });
        if (!(response.headers.get('content-type') || '').includes('application/json')) {
            throw new Error('Your session expired or access changed. Sign in and reload this page.');
        }
        const result = await response.json();
        if (!response.ok || !result.ok) throw new Error(result.error || 'The notification could not be updated.');
        updateSummary(result.summary);
        return result;
    };

    root.querySelectorAll('[data-view-notification]').forEach(button => button.addEventListener('click', () => {
        currentId = Number(button.dataset.id);
        dialog.querySelector('#nc-dialog-title').textContent = button.dataset.title;
        for (const key of ['description', 'category', 'priority', 'time']) {
            dialog.querySelector(`[data-detail-${key}]`).textContent = key === 'priority'
                ? button.dataset[key].replace(/^./, first => first.toUpperCase()) : button.dataset[key];
        }
        const related = button.dataset.related || '';
        dialog.querySelector('[data-related-block]').hidden = !related;
        dialog.querySelector('[data-detail-related]').textContent = related;
        const unread = button.closest('tr').classList.contains('nc-unread');
        dialog.querySelector('[data-detail-status]').textContent = unread ? 'Unread' : 'Read';
        dialog.querySelector('[data-mark-read]').disabled = !unread;
        dialog.showModal();
        window.SBCISModalOrigin?.apply(dialog, button);
    }));
    dialog.querySelectorAll('[data-close-details]').forEach(button => button.addEventListener('click', () => dialog.close()));
    dialog.addEventListener('click', event => { if (event.target === dialog) dialog.close(); });
    dialog.querySelector('[data-mark-read]').addEventListener('click', async event => {
        const button = event.currentTarget;
        button.disabled = true;
        button.setAttribute('aria-busy', 'true');
        const label = button.textContent;
        button.textContent = 'Updating…';
        try {
            await submit('mark_read', currentId);
            markRow(currentId);
            dialog.querySelector('[data-detail-status]').textContent = 'Read';
            button.textContent = 'Read';
            announce('Notification marked as read.');
        } catch (error) {
            button.disabled = false;
            button.textContent = label;
            announce(error.message, true);
        } finally {
            button.removeAttribute('aria-busy');
        }
    });
    root.querySelector('[data-mark-all]').addEventListener('click', async event => {
        const button = event.currentTarget;
        button.disabled = true;
        button.setAttribute('aria-busy', 'true');
        const label = button.textContent;
        button.textContent = 'Updating…';
        try {
            await submit('mark_all_read');
            root.querySelectorAll('[data-notification-row]').forEach(row => markRow(row.dataset.notificationRow));
            dialog.querySelector('[data-detail-status]').textContent = 'Read';
            dialog.querySelector('[data-mark-read]').disabled = true;
            announce('All notifications marked as read.');
        } catch (error) {
            button.disabled = false;
            announce(error.message, true);
        } finally {
            button.removeAttribute('aria-busy');
            button.textContent = label;
        }
    });
});
