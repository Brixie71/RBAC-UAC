import Swal from 'sweetalert2';

/**
 * Shared SweetAlert2 toast queue.
 *
 * SweetAlert2 shows a single popup at a time, so flash messages are queued
 * here and displayed one after another in the top-right corner, below the
 * sticky navbar when the page has one.
 */

const queue = [];
let showing = false;

const applyLayout = (width) => {
    const navbar = document.querySelector('[data-notification-bell]')?.closest('header')
        || document.querySelector('header');
    const offset = navbar ? Math.round(navbar.getBoundingClientRect().bottom) : 16;

    document.documentElement.style.setProperty('--uac-toast-offset', `${offset}px`);

    if (width) {
        document.documentElement.style.setProperty('--uac-toast-width', `${width}px`);
    } else {
        document.documentElement.style.removeProperty('--uac-toast-width');
    }
};

const themeOptions = () => {
    const dark = document.documentElement.classList.contains('dark');

    return {
        background: dark ? '#171717' : '#ffffff',
        color: dark ? '#e5e5e5' : '#0f172a',
    };
};

const showNext = async () => {
    if (showing || queue.length === 0) {
        return;
    }

    showing = true;

    const options = queue.shift();
    const { width, customClass = {}, didOpen, willClose, ...rest } = options;

    applyLayout(width);

    try {
        await Swal.fire({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timerProgressBar: true,
            ...themeOptions(),
            ...rest,
            customClass: { container: 'uac-toast-container', ...customClass },
            didOpen: (popup) => {
                popup.addEventListener('mouseenter', () => Swal.stopTimer());
                popup.addEventListener('mouseleave', () => Swal.resumeTimer());
                didOpen?.(popup);
            },
            willClose: (popup) => {
                willClose?.(popup);
            },
        });
    } catch {
        // A failed toast must never break the page or block the queue.
    } finally {
        showing = false;
        showNext();
    }
};

export const enqueueToast = (options) => {
    queue.push(options);
    showNext();
};
