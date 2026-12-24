/**
 * Notification inbox behaviour.
 *
 * The bell and its panel are rendered by the server on every page. This module
 * adds only what the server cannot: a delta poll that appends new
 * notifications to the panel, a top-centre toast stack with a progress bar and
 * selectable chime, in-place unread updates, the full-view modal, and the
 * per-item mark-as-read call.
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
    const popupEnabled = bell.dataset.popupEnabled !== 'false';
    const popupDurationMs = Math.max(1, Number(bell.dataset.popupDuration || 5) || 5) * 1000;
    const popupStackSize = Math.min(5, Math.max(1, Number(bell.dataset.popupStack || 3) || 3));
    const popupWidthPx = Math.min(640, Math.max(320, Number(bell.dataset.popupWidth || 448) || 448));
    const popupSound = bell.dataset.popupSound || 'chime';
    const popupStorageKey = `uac:notification-popup-last-id:${bell.dataset.userId || 'current'}`;
    const activePopupStorageKey = `uac:notification-popups-active:${bell.dataset.userId || 'current'}`;

    const readStoredToasts = () => {
        try {
            const raw = window.sessionStorage.getItem(activePopupStorageKey);
            const items = raw ? JSON.parse(raw) : [];

            if (!Array.isArray(items)) {
                return [];
            }

            const now = Date.now();

            return items.filter(
                (item) => item
                    && typeof item.key === 'string'
                    && Number(item.expiresAt) > now,
            );
        } catch {
            return [];
        }
    };

    const writeStoredToasts = (items) => {
        try {
            if (items.length === 0) {
                window.sessionStorage.removeItem(activePopupStorageKey);
                return;
            }

            window.sessionStorage.setItem(activePopupStorageKey, JSON.stringify(items));
        } catch {
            // Session storage may be unavailable; popups still work on this page.
        }
    };

    const storeToast = (record) => {
        const items = readStoredToasts().filter((item) => item.key !== record.key);
        items.push(record);
        writeStoredToasts(items);
    };

    const removeStoredToast = (key) => {
        if (!key) {
            return;
        }

        writeStoredToasts(readStoredToasts().filter((item) => item.key !== key));
    };

    let lastId = Number(bell.dataset.lastNotificationId || 0);
    let lastFocused = null;

    const formatTimestamp = (value) => {
        if (!value) {
            return '';
        }

        const date = new Date(value);

        return Number.isNaN(date.getTime())
            ? ''
            : date.toLocaleString(undefined, { hour12: true });
    };

    const getLastPopupId = () => {
        try {
            return Number(window.localStorage.getItem(popupStorageKey) || 0);
        } catch {
            return 0;
        }
    };

    const setLastPopupId = (id) => {
        try {
            const value = Math.max(getLastPopupId(), Number(id) || 0);
            window.localStorage.setItem(popupStorageKey, String(value));
        } catch {
            // Storage may be unavailable; the popup still works for this page.
        }
    };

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
                ? formatTimestamp(notification.createdAt)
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

    // ---- Sound ---------------------------------------------------------

    let audioContext = null;

    const ensureAudioContext = () => {
        if (audioContext) {
            return;
        }

        try {
            audioContext = new (window.AudioContext || window.webkitAudioContext)();
        } catch {
            // Audio is unavailable; the toast is the notification.
        }
    };

    // Browsers only allow audio after a user gesture; warm the context then.
    document.addEventListener('pointerdown', ensureAudioContext, { once: true });
    document.addEventListener('keydown', ensureAudioContext, { once: true });

    const playTone = (context, start, frequency, offset, duration, type, peak) => {
        const oscillator = context.createOscillator();
        const gain = context.createGain();
        const at = start + offset;

        oscillator.type = type;
        oscillator.frequency.value = frequency;
        gain.gain.setValueAtTime(0.0001, at);
        gain.gain.exponentialRampToValueAtTime(peak, at + 0.02);
        gain.gain.exponentialRampToValueAtTime(0.0001, at + duration);

        oscillator.connect(gain);
        gain.connect(context.destination);
        oscillator.start(at);
        oscillator.stop(at + duration + 0.02);
    };

    const playNotificationSound = (sound = popupSound) => {
        if (sound === 'none' || !audioContext) {
            return;
        }

        try {
            if (audioContext.state === 'suspended') {
                audioContext.resume();
            }

            const context = audioContext;
            const start = context.currentTime;

            switch (sound) {
                case 'bell':
                    playTone(context, start, 659.25, 0, 0.45, 'triangle', 0.14);
                    playTone(context, start, 987.77, 0.18, 0.55, 'triangle', 0.1);
                    break;
                case 'ping':
                    playTone(context, start, 1318.51, 0, 0.22, 'sine', 0.12);
                    break;
                case 'pop':
                    playTone(context, start, 392, 0, 0.09, 'sine', 0.14);
                    playTone(context, start, 523.25, 0.06, 0.12, 'sine', 0.1);
                    break;
                case 'chime':
                default:
                    playTone(context, start, 880, 0, 0.32, 'sine', 0.12);
                    playTone(context, start, 1174.66, 0.13, 0.32, 'sine', 0.12);
                    break;
            }
        } catch {
            // A blocked context must never break the inbox.
        }
    };

    // ---- Top-centre toast stack ----------------------------------------

    const toastContainer = () => {
        let container = document.getElementById('notification-toasts');

        if (!container) {
            container = document.createElement('div');
            container.id = 'notification-toasts';
            container.className = 'pointer-events-none fixed inset-x-0 top-3 z-[100] flex flex-col items-center gap-2 px-3';
            document.body.appendChild(container);
        }

        return container;
    };

    const openNotificationPanel = (notificationId = null) => {
        if (!panel) {
            return;
        }

        if (panel.classList.contains('hidden')) {
            panel.classList.remove('hidden');
            bell.setAttribute('aria-expanded', 'true');
        }

        if (!notificationId) {
            return;
        }

        const item = panel.querySelector(
            `[data-notification-item][data-notification-id="${notificationId}"]`,
        );

        if (item) {
            item.scrollIntoView({ block: 'nearest' });
            item.focus();
        }
    };

    const toastDismissTimers = new WeakMap();

    const closeToast = (toast) => {
        if (!toast || toast.dataset.closing === 'true') {
            return;
        }

        toast.dataset.closing = 'true';
        removeStoredToast(toast.dataset.toastKey);

        const timer = toastDismissTimers.get(toast);

        if (timer) {
            window.clearTimeout(timer);
        }

        toastDismissTimers.delete(toast);
        window.setTimeout(() => toast.remove(), 220);
    };

    const trimToastStack = (container, stackSize = popupStackSize) => {
        const active = Array.from(container.children).filter(
            (child) => child.dataset.closing !== 'true',
        );

        while (active.length > stackSize) {
            closeToast(active.pop());
        }
    };

    const showToast = (notification, options = {}) => {
        const enabled = options.enabled ?? popupEnabled;
        const stackSize = options.stackSize ?? popupStackSize;
        const widthPx = options.widthPx ?? popupWidthPx;

        if (!enabled) {
            return;
        }

        const now = Date.now();
        const requestedDurationMs = options.durationMs ?? popupDurationMs;
        const expiresAt = Number(options.expiresAt) > 0
            ? Number(options.expiresAt)
            : now + requestedDurationMs;
        const remainingMs = expiresAt - Date.now();

        if (remainingMs <= 0) {
            if (options.toastKey) {
                removeStoredToast(options.toastKey);
            }

            return;
        }

        const toastKey = options.toastKey
            || `toast-${now}-${Math.random().toString(36).slice(2, 8)}`;
        const totalDurationMs = Math.max(remainingMs, Number(options.totalDurationMs) || remainingMs);
        const progressStart = Math.min(1, Math.max(0, remainingMs / totalDurationMs));
        const createdAt = notification.createdAt || notification.created_at || '';
        const container = toastContainer();

        const toast = document.createElement('div');
        toast.dataset.closing = 'false';
        toast.dataset.toastKey = toastKey;

        if (options.restored) {
            toast.dataset.restored = 'true';
        }

        toast.style.setProperty('--notification-toast-duration', `${remainingMs}ms`);
        toast.style.maxWidth = `${widthPx}px`;
        toast.className = 'notification-toast pointer-events-auto relative w-full overflow-hidden rounded-2xl border border-slate-200/80 bg-white/95 text-left shadow-2xl shadow-slate-900/15 backdrop-blur dark:border-slate-700/80 dark:bg-slate-900/95 dark:shadow-black/40';

        const openButton = document.createElement('button');
        openButton.type = 'button';
        openButton.className = 'block w-full text-left focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500';

        const row = document.createElement('span');
        row.className = 'flex items-start gap-3.5 py-3.5 pl-4 pr-10';

        const icon = document.createElement('span');
        icon.className = 'mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-indigo-600 text-white shadow-sm';
        icon.innerHTML = '<svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" /></svg>';

        const text = document.createElement('span');
        text.className = 'min-w-0 flex-1';

        const head = document.createElement('span');
        head.className = 'flex items-start justify-between gap-3';

        const title = document.createElement('span');
        title.className = 'min-w-0 flex-1 truncate text-sm font-semibold text-slate-900 dark:text-white';
        title.textContent = notification.title || 'New notification';

        head.append(title);

        const line = document.createElement('span');
        line.className = 'mt-0.5 block line-clamp-2 text-xs leading-relaxed text-slate-600 dark:text-slate-400';
        line.textContent = notification.body || 'Tap to open.';

        const time = document.createElement('span');
        time.className = 'mt-1.5 block text-right text-[11px] font-medium text-slate-400 dark:text-slate-500';
        time.textContent = formatTimestamp(createdAt) || 'Just now';

        text.append(head, line, time);
        row.append(icon, text);
        openButton.append(row);

        const progress = document.createElement('span');
        progress.className = 'notification-toast-progress block h-1 w-full bg-indigo-600';
        progress.style.setProperty('--notification-toast-progress-start', String(progressStart));

        const closeButton = document.createElement('button');
        closeButton.type = 'button';
        closeButton.dataset.notificationToastClose = '';
        closeButton.setAttribute('aria-label', 'Close notification');
        closeButton.className = 'absolute right-2 top-2 inline-flex h-7 w-7 items-center justify-center rounded-lg text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:text-slate-500 dark:hover:bg-slate-800 dark:hover:text-slate-300';
        closeButton.innerHTML = '<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>';

        toast.append(openButton, closeButton, progress);
        container.prepend(toast);
        trimToastStack(container, stackSize);

        if (options.persist !== false) {
            storeToast({
                key: toastKey,
                title: notification.title || 'New notification',
                body: notification.body || 'Tap to open.',
                url: notification.url || '',
                createdAt,
                notificationId: Number(notification.id) || null,
                widthPx,
                stackSize,
                expiresAt,
                durationMs: totalDurationMs,
            });
        }

        const dismiss = () => closeToast(toast);

        openButton.addEventListener('click', (event) => {
            event.preventDefault();
            event.stopPropagation();

            dismiss();
            openNotificationPanel(Number(notification.id) || null);
        });

        closeButton.addEventListener('click', (event) => {
            event.preventDefault();
            event.stopPropagation();

            dismiss();
        });

        progress.addEventListener('animationend', dismiss);
        toastDismissTimers.set(toast, window.setTimeout(dismiss, remainingMs));
    };

    // ---- Panel rows ----------------------------------------------------

    const UNREAD_LIST_SELECTOR = '[data-notification-unread-list]';
    const UNREAD_HEADING_SELECTOR = '[data-notification-unread-heading]';
    const READ_LIST_SELECTOR = '[data-notification-read-list]';

    const ensureUnreadSection = () => {
        if (!scroll) {
            return null;
        }

        let list = scroll.querySelector(UNREAD_LIST_SELECTOR);

        if (list) {
            return list;
        }

        const heading = document.createElement('p');
        heading.dataset.notificationUnreadHeading = '';
        heading.className = 'bg-slate-50 px-4 py-1.5 text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:bg-slate-800/60 dark:text-slate-400';
        heading.textContent = 'New';

        list = document.createElement('ul');
        list.dataset.notificationUnreadList = '';
        list.className = 'divide-y divide-slate-100 dark:divide-slate-800';

        scroll.prepend(heading, list);

        return list;
    };

    const ensureReadSection = () => {
        if (!scroll) {
            return null;
        }

        let list = scroll.querySelector(READ_LIST_SELECTOR);

        if (list) {
            return list;
        }

        const heading = document.createElement('p');
        heading.dataset.notificationReadHeading = '';
        heading.className = 'border-t border-slate-100 bg-slate-50 px-4 py-1.5 text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:border-slate-800 dark:bg-slate-800/60 dark:text-slate-400';
        heading.textContent = 'Earlier';

        list = document.createElement('ul');
        list.dataset.notificationReadList = '';
        list.className = 'divide-y divide-slate-100 dark:divide-slate-800';

        scroll.append(heading, list);

        return list;
    };

    const moveToReadList = (item) => {
        const row = item.closest('li');

        if (!row || !scroll) {
            return;
        }

        const id = Number(item.dataset.notificationId || 0);
        const list = ensureReadSection();

        if (!list) {
            return;
        }

        // Keep the "Earlier" list ordered newest-first.
        const next = Array.from(list.children).find((child) => {
            const childId = Number(
                child.querySelector('[data-notification-item]')?.dataset.notificationId || 0,
            );

            return childId < id;
        });

        if (next) {
            list.insertBefore(row, next);
        } else {
            list.append(row);
        }

        const unreadList = scroll.querySelector(UNREAD_LIST_SELECTOR);

        if (unreadList && unreadList.children.length === 0) {
            scroll.querySelector(UNREAD_HEADING_SELECTOR)?.remove();
            unreadList.remove();
        }
    };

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

        moveToReadList(item);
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
        time.className = 'mt-1.5 block text-right text-[11px] text-slate-400 dark:text-slate-500';
        time.textContent = formatTimestamp(notification.created_at) || 'Just now';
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

        ensureUnreadSection()?.prepend(buildRow(notification));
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

    readAllForm?.addEventListener('submit', async (event) => {
        event.preventDefault();

        const button = readAllForm.querySelector('button[type="submit"]');

        if (button?.disabled) {
            return;
        }

        if (button) {
            button.disabled = true;
        }

        try {
            const response = await fetch(readAllForm.action, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: new FormData(readAllForm),
                credentials: 'same-origin',
            });

            if (!response.ok) {
                return;
            }

            const data = await response.json();

            panel?.querySelectorAll('[data-notification-item][data-unread="true"]').forEach(markItemRead);
            setUnread(data.unread ?? 0);
        } catch {
            // The badge resyncs on the next poll or page load.
        } finally {
            if (button) {
                button.disabled = false;
            }
        }
    });

    // ---- Delta poll ----------------------------------------------------

    let pollInFlight = false;

    const poll = async () => {
        if (!feedUrl || document.hidden || pollInFlight) {
            return;
        }

        pollInFlight = true;
        const previousLastId = lastId;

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

            const fresh = (Array.isArray(data.items) ? data.items : [])
                .slice()
                .filter((item) => !item.read)
                .sort((a, b) => a.id - b.id);

            fresh.forEach((notification) => {
                try {
                    appendToPanel(notification);
                    showToast(notification);
                } catch {
                    // One bad payload must not block the rest of the batch.
                }
            });

            if (fresh.length > 0) {
                setLastPopupId(fresh[fresh.length - 1].id);
                playNotificationSound();
            }

            // max_id is the cursor after the rows actually returned in this
            // batch, so a notification committed mid-request or beyond the
            // batch size is fetched on the next poll instead of being skipped
            // until the page is refreshed.
            if (Number(data.max_id) > lastId) {
                lastId = Number(data.max_id);
            }

            if (data.has_more && lastId > previousLastId) {
                window.setTimeout(poll, 0);
            }
        } catch {
            // Offline or a dropped request: the next tick retries.
        } finally {
            pollInFlight = false;
        }
    };

    if (feedUrl) {
        window.setInterval(poll, 25000);

        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) {
                poll();
            }
        });

        bell.addEventListener('click', () => {
            poll();
        });
    }

    // Server-rendered pages can already include a newly arrived unread
    // notification (for example after sending yourself an announcement and
    // redirecting). Pop up anything newer than the last one shown here.
    const storedToasts = readStoredToasts();
    const initialPopupItems = Array.from(
        panel?.querySelectorAll('[data-notification-item][data-unread="true"]') || [],
    )
        .map((item) => ({
            id: Number(item.dataset.notificationId || 0),
            title: item.dataset.title || '',
            body: item.dataset.body || '',
            url: item.dataset.url || '',
            createdAt: item.dataset.createdAt || '',
        }))
        .filter((item) => item.id > getLastPopupId())
        .filter((item) => !storedToasts.some((record) => Number(record.notificationId) === item.id))
        .sort((a, b) => a.id - b.id);

    // Restore popups that were still counting down before the page navigated.
    storedToasts.forEach((record) => {
        const remainingMs = Math.max(0, Number(record.expiresAt) - Date.now());

        showToast({
            id: record.notificationId,
            title: record.title,
            body: record.body,
            url: record.url,
            createdAt: record.createdAt,
        }, {
            enabled: true,
            durationMs: remainingMs,
            totalDurationMs: Number(record.durationMs) || Math.max(remainingMs, popupDurationMs),
            stackSize: Number(record.stackSize) || popupStackSize,
            widthPx: Number(record.widthPx) || popupWidthPx,
            expiresAt: Number(record.expiresAt),
            toastKey: record.key,
            persist: false,
            restored: true,
        });
    });

    if (initialPopupItems.length > 0) {
        initialPopupItems.forEach((notification) => {
            showToast({
                id: notification.id,
                title: notification.title,
                body: notification.body,
                url: notification.url,
                createdAt: notification.createdAt,
            });
        });
        setLastPopupId(initialPopupItems[initialPopupItems.length - 1].id);
        playNotificationSound();
    }

    // ---- Settings test button ------------------------------------------

    const testTrigger = document.querySelector('[data-notification-test-trigger]');

    if (testTrigger) {
        testTrigger.addEventListener('click', (event) => {
            event.preventDefault();

            const form = testTrigger.closest('form');
            const durationInput = form?.querySelector('#notification-popup-duration');
            const stackInput = form?.querySelector('#notification-popup-stack-size');
            const widthInput = form?.querySelector('#notification-popup-width');
            const soundSelect = form?.querySelector('#notification-sound');

            const durationMs = Math.max(1, Number(durationInput?.value || 5) || 5) * 1000;
            const stackSize = Math.min(5, Math.max(1, Number(stackInput?.value || 3) || 3));
            const widthPx = Math.min(640, Math.max(320, Number(widthInput?.value || 448) || 448));
            const sound = soundSelect?.value || popupSound;

            ensureAudioContext();

            showToast({
                title: 'Test Notification',
                body: 'This is a test notification. No account data is included.',
            }, {
                enabled: true,
                durationMs,
                stackSize,
                widthPx,
            });

            playNotificationSound(sound);
        });
    }
}

// ---- Notification settings sliders -----------------------------------

const syncNotificationRange = (input) => {
    const min = Number(input.min || 0);
    const max = Number(input.max || 100);
    const value = Number(input.value || min);
    const progress = max > min ? ((value - min) / (max - min)) * 100 : 0;

    input.style.setProperty(
        '--notification-range-progress',
        `${Math.min(100, Math.max(0, progress))}%`,
    );

    const output = document.getElementById(input.dataset.notificationRangeOutput || '');

    if (!output) {
        return;
    }

    const singular = input.dataset.unitSingular || '';
    const plural = input.dataset.unitPlural || singular;
    output.textContent = `${value} ${value === 1 ? singular : plural}`;
};

document.querySelectorAll('[data-notification-range]').forEach((input) => {
    syncNotificationRange(input);
    input.addEventListener('input', () => syncNotificationRange(input));
});

document.querySelectorAll('[data-notification-reset]').forEach((button) => {
    button.addEventListener('click', () => {
        const input = document.getElementById(button.dataset.notificationReset || '');

        if (!input) {
            return;
        }

        if (input.type === 'checkbox') {
            input.checked = button.dataset.defaultChecked === 'true';
        } else {
            input.value = button.dataset.defaultValue ?? '';
        }

        if (input.matches('[data-notification-range]')) {
            syncNotificationRange(input);
        }
    });
});

// ---- Inbox notification view modal ----------------------------------

const inboxModal = document.getElementById('inbox-notification-modal');

if (inboxModal) {
    const inboxModalTitle = inboxModal.querySelector('[data-inbox-modal-title]');
    const inboxModalBody = inboxModal.querySelector('[data-inbox-modal-body]');
    const inboxModalUsername = inboxModal.querySelector('[data-inbox-modal-username]');
    const inboxModalCreated = inboxModal.querySelector('[data-inbox-modal-created]');
    let inboxModalLastFocused = null;

    const formatInboxModalDate = (value) => {
        if (!value) {
            return '-';
        }

        const date = new Date(value);

        return Number.isNaN(date.getTime())
            ? '-'
            : date.toLocaleString(undefined, { hour12: true });
    };

    const closeInboxModal = () => {
        inboxModal.classList.add('hidden');

        if (inboxModalLastFocused instanceof HTMLElement) {
            inboxModalLastFocused.focus();
        }
    };

    document.querySelectorAll('[data-notification-view]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            inboxModalLastFocused = document.activeElement;

            if (inboxModalTitle) {
                inboxModalTitle.textContent = trigger.dataset.title || 'Notification';
            }

            if (inboxModalBody) {
                inboxModalBody.textContent = trigger.dataset.body || '-';
            }

            if (inboxModalUsername) {
                inboxModalUsername.textContent = trigger.dataset.username || 'System';
            }

            if (inboxModalCreated) {
                inboxModalCreated.textContent = formatInboxModalDate(trigger.dataset.createdAt);
                inboxModalCreated.setAttribute('datetime', trigger.dataset.createdAt || '');
            }

            inboxModal.classList.remove('hidden');
            inboxModal.querySelector('button[data-inbox-modal-close]')?.focus();
        });
    });

    inboxModal.querySelectorAll('[data-inbox-modal-close]').forEach((element) => {
        element.addEventListener('click', closeInboxModal);
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !inboxModal.classList.contains('hidden')) {
            closeInboxModal();
        }
    });
}
