import { enqueueToast } from './toast';

/**
 * Flash messages (session status/error and validation errors) are rendered as
 * SweetAlert2 toasts in the top-right corner, below the sticky navbar when the
 * page has one.
 */

const dataElement = document.getElementById('uac-flash-data');

if (dataElement) {
    let payload = {};

    try {
        payload = JSON.parse(dataElement.textContent || '{}') || {};
    } catch {
        payload = {};
    }

    const icons = { success: 'success', error: 'error', warning: 'warning', info: 'info' };

    const messages = Array.isArray(payload.messages) ? payload.messages : [];
    const errors = Array.isArray(payload.errors) ? payload.errors : [];

    messages.forEach((entry) => {
        if (!entry || typeof entry.message !== 'string') {
            return;
        }

        enqueueToast({
            icon: icons[entry.type] || 'info',
            titleText: entry.message,
            timer: 6000,
        });
    });

    if (errors.length > 0) {
        const first = String(errors[0]);
        const extra = errors.length > 1 ? ` (+${errors.length - 1} more)` : '';

        enqueueToast({
            icon: 'error',
            titleText: 'Please check the form',
            text: `${first}${extra}`,
            timer: 6000,
        });
    }
}
