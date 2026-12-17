/**
 * Notification inbox behaviour.
 *
 * The bell and its panel are rendered by the server on every page. This module
 * adds only what the server cannot: a delta poll that appends new
 * notifications to the panel, a top-centre toast with a progress bar, a chime,
 * the unread badge, the full-view modal, and the per-item mark-as-read call.
 */

const bell = document.querySelector('[data-notification-bell]');

if (bell) {
    const feedUrl = bell.dataset.feedUrl || '';
    const panel = document.getElementById('notification-menu');
    const badge = bell.querySelector('[data-notification-badge]');
    const unreadLabel = panel?.querySelector('[data-notification-unread-label]');
    const readAllForm = panel?.querySelector('[data-notification-read-all]');
    const scroll = panel?.querySelector('[data-notification-scroll]');
    const emptyState = panel?.querySelector('[data-notification-empty]');

    const modal = document.getElementById('notification-modal');
    const modalTitle = modal?.querySelector('[data-notification-modal-title]');
    const modalBody = modal?.querySelector('[data-notification-modal-body]');
    const modalTime = modal?.querySelector('[data-notification-modal-time]');
    const modalLink = modal?.querySelector('[data-notification-modal-link]');

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

    let lastId = Number(bell.dataset.lastNotificationId || 0);
    let lastFocused = null;

    // ---- Unread counter ------------------------------------------------

    const setUnread = (count) => {
        const value = Math.max(0, Number(count) || 0);

        if (badge) {
            badge.textContent = value > 9 ? '9+' : String(value);
            badge.classList.toggle('hidden', value === 0);
            badge.classList.toggle('inline-flex', value > 0);
        }

        if (unreadLabel) {
            unreadLabel.textContent = String(value);
        }

        if (readAllForm) {
            readAllForm.classList.toggle('hidden', value === 0);
        }
    };

    // ---- Full-view modal -----------------------------------------------

    const openModal = (notification) => {
        if (!modal) {
            return;
        }

        lastFocused = document.activeElement;

        if (modalTitle) {
            modalTitle.textContent = notification.title || 'Notification';
        }

        if (modalBody) {
            modalBody.textContent = notification.body || 'No further details were included.';
        }

        if (modalTime) {
            modalTime.textContent = notification.createdAt
                ? new Date(notification.createdAt).toLocaleString(undefined, { hour12: true })
                : '';
        }

        if (modalLink) {
            if (notification.url) {
                modalLink.href = notification.url;
                modalLink.classList.remove('hidden');
            } else {
                modalLink.classList.add('hidden');
            }
        }

        modal.classList.remove('hidden');
        modal.querySelector('[data-notification-modal-close]')?.focus();
    };

    const closeModal = () => {
        modal?.classList.add('hidden');

        if (lastFocused instanceof HTMLElement) {
            lastFocused.focus();
        }
    };

    modal?.querySelectorAll('[data-notification-modal-close]').forEach((element) => {
        element.addEventListener('click', closeModal);
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && modal && !modal.classList.contains('hidden')) {
            closeModal();
        }
    });

    // ---- Chime ---------------------------------------------------------

    let audioContext = null;

    // Browsers only allow audio after a user gesture; warm the context then.
    document.addEventListener('pointerdown', () => {
        if (!audioContext) {
            try {
                audioContext = new (window.AudioContext || window.webkitAudioContext)();
            } catch {
                // Audio is unavailable; the toast is the notification.
            }
        }
    }, { once: true });

    const playChime = () => {
        if (!audioContext) {
            return;
        }

        try {
            if (audioContext.state === 'suspended') {
                audioContext.resume();
            }

            const start = audioContext.currentTime;

            [880, 1174.66].forEach((frequency, index) => {
                const oscillator = audioContext.createOscillator();
                const gain = audioContext.createGain();
                const at = start + index * 0.13;

                oscillator.type = 'sine';
                oscillator.frequency.value = frequency;
                gain.gain.setValueAtTime(0.0001, at);
                gain.gain.exponentialRampToValueAtTime(0.12, at + 0.02);
                gain.gain.exponentialRampToValueAtTime(0.0001, at + 0.3);

                oscillator.connect(gain);
                gain.connect(audioContext.destination);
                oscillator.start(at);
                oscillator.stop(at + 0.32);
            });
        } catch {
            // A blocked context must never break the inbox.
        }
    };

    // ---- Top-centre toast ----------------------------------------------

    const toastContainer = () => {
        let container = document.getElementById('notification-toasts');

        if (!container) {
            container = document.createElement('div');
            container.id = 'notification-toasts';
            container.className = 'pointer-events-none fixed inset-x-0 top-3 z-[80] flex flex-col items-center gap-2 px-3';
            document.body.appendChild(container);
        }

        return container;
    };

    const showToast = (notification) => {
        const container = toastContainer();

        const toast = document.createElement('button');
        toast.type = 'button';
        toast.dataset.closing = 'false';
        toast.className = 'notification-toast pointer-events-auto w-full max-w-sm overflow-hidden rounded-xl border border-slate-200 bg-white text-left shadow-xl dark:border-slate-700 dark:bg-slate-900';

        const row = document.createElement('span');
        row.className = 'flex items-start gap-3 px-4 py-3';

        const icon = document.createElement('span');
        icon.className = 'mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-indigo-600 text-white';
        icon.innerHTML = '<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" /></svg>';

        const text = document.createElement('span');
        text.className = 'min-w-0 flex-1';

        const title = document.createElement('span');
        title.className = 'block truncate text-sm font-semibold text-slate-900 dark:text-white';
        title.textContent = notification.title || 'New notification';

        const line = document.createElement('span');
        line.className = 'mt-0.5 block truncate text-xs text-slate-500 dark:text-slate-400';
        line.textContent = notification.body || 'Tap to open.';

        text.append(title, line);
        row.append(icon, text);

        const progress = document.createElement('span');
        progress.className = 'notification-toast-progress block h-1 w-full bg-indigo-600';

        toast.append(row, progress);
        container.prepend(toast);

        let removed = false;

        const dismiss = () => {
            if (removed) {
                return;
            }

            removed = true;
            toast.dataset.closing = 'true';
            window.setTimeout(() => toast.remove(), 220);
        };

        toast.addEventListener('click', () => {
            openModal(notification);
            dismiss();
        });

        progress.addEventListener('animationend', dismiss);
        window.setTimeout(dismiss, 7000);
    };

    // ---- Panel rows ----------------------------------------------------

    const markItemRead = (item) => {
        item.dataset.unread = 'false';
        item.classList.remove('bg-indigo-50/70', 'hover:bg-indigo-100/80', 'dark:bg-indigo-500/10', 'dark:hover:bg-indigo-500/20');
        item.classList.add('bg-white', 'hover:bg-slate-50', 'dark:bg-slate-900', 'dark:hover:bg-slate-800');

        const dot = item.querySelector('[data-notification-dot]');
        dot?.classList.remove('bg-indigo-600');
        dot?.classList.add('bg-slate-300', 'dark:bg-slate-600');

        item.querySelector('[data-notification-new-badge]')?.remove();

        const title = item.querySelector('[data-notification-title]');
        title?.classList.remove('font-semibold', 'text-slate-900', 'dark:text-white');
        title?.classList.add('font-medium', 'text-slate-700', 'dark:text-slate-300');
    };

    const buildRow = (notification) => {
        const li = document.createElement('li');
        const item = document.createElement('button');

        item.type = 'button';
        item.dataset.notificationItem = '';
        item.dataset.notificationId = String(notification.id);
        item.dataset.unread = 'true';
        item.dataset.readUrl = notification.read_url || '';
        item.dataset.title = notification.title || '';
        item.dataset.body = notification.body || '';
        item.dataset.url = notification.url || '';
        item.dataset.createdAt = notification.created_at || '';
        item.className = 'flex w-full items-start gap-3 px-4 py-3 text-left transition-colors bg-indigo-50/70 hover:bg-indigo-100/80 dark:bg-indigo-500/10 dark:hover:bg-indigo-500/20';

        const dot = document.createElement('span');
        dot.dataset.notificationDot = '';
        dot.className = 'mt-1.5 h-2 w-2 shrink-0 rounded-full bg-indigo-600';
        dot.setAttribute('aria-hidden', 'true');

        const body = document.createElement('span');
        body.className = 'min-w-0 flex-1';

        const head = document.createElement('span');
        head.className = 'flex items-start justify-between gap-2';

        const title = document.createElement('span');
        title.dataset.notificationTitle = '';
        title.className = 'min-w-0 flex-1 truncate text-sm font-semibold text-slate-900 dark:text-white';
        title.textContent = notification.title || 'Notification';

        const badge = document.createElement('span');
        badge.dataset.notificationNewBadge = '';
        badge.className = 'shrink-0 rounded-full bg-indigo-600 px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wide text-white';
        badge.textContent = 'New';

        head.append(title, badge);

        body.append(head);

        if (notification.body) {
            const line = document.createElement('span');
            line.className = 'mt-1 block text-xs leading-relaxed text-slate-500 dark:text-slate-400';
            line.textContent = notification.body;
            body.append(line);
        }

        const time = document.createElement('span');
        time.className = 'mt-1.5 block text-[11px] text-slate-400 dark:text-slate-500';
        time.textContent = notification.created_at
            ? new Date(notification.created_at).toLocaleString(undefined, { hour12: true })
            : 'Just now';
        body.append(time);

        item.append(dot, body);
        li.append(item);

        return li;
    };

    const appendToPanel = (notification) => {
        if (!scroll) {
            return;
        }

        if (scroll.querySelector(`[data-notification-item][data-notification-id="${notification.id}"]`)) {
            return;
        }

        emptyState?.remove();

        let list = scroll.querySelector('[data-notification-unread-list]');

        if (!list) {
            const heading = document.createElement('p');
            heading.className = 'bg-slate-50 px-4 py-1.5 text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:bg-slate-800/60 dark:text-slate-400';
            heading.textContent = 'New';

            list = document.createElement('ul');
            list.dataset.notificationUnreadList = '';
            list.className = 'divide-y divide-slate-100 dark:divide-slate-800';

            scroll.prepend(heading, list);
        }

        list.prepend(buildRow(notification));
    };

    panel?.addEventListener('click', (event) => {
        const item = event.target.closest('[data-notification-item]');

        if (!item) {
            return;
        }

        openModal({
            title: item.dataset.title,
            body: item.dataset.body,
            url: item.dataset.url,
            createdAt: item.dataset.createdAt,
        });

        if (item.dataset.unread !== 'true' || !item.dataset.readUrl) {
            return;
        }

        markItemRead(item);

        fetch(item.dataset.readUrl, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            credentials: 'same-origin',
        })
            .then((response) => (response.ok ? response.json() : null))
            .then((data) => {
                if (data) {
                    setUnread(data.unread);
                }
            })
            .catch(() => {
                // The badge resyncs on the next poll or page load.
            });
    });

    // ---- Delta poll ----------------------------------------------------

    const poll = async () => {
        if (!feedUrl || document.hidden) {
            return;
        }

        try {
            const response = await fetch(`${feedUrl}?after=${lastId}`, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });

            if (!response.ok) {
                return;
            }

            const data = await response.json();

            setUnread(data.unread ?? 0);

            if (Number(data.max_id) > lastId) {
                lastId = Number(data.max_id);
            }

            const fresh = (Array.isArray(data.items) ? data.items : [])
                .filter((item) => !item.read)
                .sort((a, b) => a.id - b.id);

            if (fresh.length === 0) {
                return;
            }

            fresh.forEach(appendToPanel);
            fresh.forEach(showToast);
            playChime();
        } catch {
            // Offline or a dropped request: the next tick retries.
        }
    };

    if (feedUrl) {
        window.setInterval(poll, 25000);

        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) {
                poll();
            }
        });
    }
}
