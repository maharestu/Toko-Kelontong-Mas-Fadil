const TOAST_STYLES = {
    success: {
        wrapper: 'bg-emerald-50 border-emerald-200 text-emerald-800',
        icon: 'text-emerald-600',
        close: 'text-emerald-500 hover:text-emerald-700',
        svg: '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />',
    },
    error: {
        wrapper: 'bg-rose-50 border-rose-200 text-rose-800',
        icon: 'text-rose-600',
        close: 'text-rose-500 hover:text-rose-700',
        svg: '<path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />',
    },
    warning: {
        wrapper: 'bg-amber-50 border-amber-200 text-amber-900',
        icon: 'text-amber-600',
        close: 'text-amber-500 hover:text-amber-700',
        svg: '<path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />',
    },
};

export function clearServerFlashAlerts() {
    ['flash-success', 'flash-error', 'flash-validation'].forEach((id) => {
        document.getElementById(id)?.remove();
    });
}

export function showToast(type = 'success', message = '', durationMs = 3500) {
    const root = document.getElementById('app-toast-root');
    if (!root || !message) {
        return;
    }

    clearServerFlashAlerts();

    const style = TOAST_STYLES[type] || TOAST_STYLES.success;
    const toast = document.createElement('div');
    toast.className = `pointer-events-auto flex items-center gap-3 p-3.5 border rounded-xl shadow-lg transition-all duration-200 ${style.wrapper}`;

    const iconWrap = document.createElement('div');
    iconWrap.className = `shrink-0 ${style.icon}`;
    iconWrap.innerHTML = `<svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">${style.svg}</svg>`;

    const textEl = document.createElement('div');
    textEl.className = 'flex-1 text-xs font-medium leading-relaxed';
    textEl.textContent = message;

    const closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.className = `cursor-pointer ${style.close}`;
    closeBtn.setAttribute('aria-label', 'Tutup notifikasi');
    closeBtn.innerHTML = '<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>';
    closeBtn.addEventListener('click', () => toast.remove());

    toast.append(iconWrap, textEl, closeBtn);
    root.replaceChildren(toast);

    if (durationMs > 0) {
        setTimeout(() => {
            toast.remove();
        }, durationMs);
    }
}

export function formatRupiah(amount) {
    return new Intl.NumberFormat('id-ID').format(Math.max(0, Math.round(Number(amount) || 0)));
}

export function updateBottomNavCartBadge(totalCount) {
    const badge = document.getElementById('bottom-nav-cart-badge');
    if (!badge) {
        return;
    }

    const count = Math.max(0, Number(totalCount) || 0);
    badge.textContent = count > 99 ? '99+' : String(count);
    badge.classList.toggle('hidden', count === 0);
}

export function createSequentialQueue() {
    let chain = Promise.resolve();

    return function enqueue(taskFn) {
        const next = chain.then(() => taskFn());
        chain = next.catch(() => {});
        return next;
    };
}
