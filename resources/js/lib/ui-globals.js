let headerPopoversInitialized = false;

export function initHeaderPopovers() {
    if (headerPopoversInitialized) {
        return;
    }
    headerPopoversInitialized = true;

    const setExpanded = (popoverId, expanded) => {
        const trigger = document.querySelector(`[aria-controls="${popoverId}"]`);
        if (trigger) {
            trigger.setAttribute('aria-expanded', expanded ? 'true' : 'false');
        }
    };

    const closeAll = () => {
        document.querySelectorAll('.js-header-popover').forEach((el) => {
            el.classList.add('hidden');
            setExpanded(el.id, false);
        });
    };

    window.closeAllHeaderPopovers = closeAll;

    window.toggleHeaderPopover = (targetId, otherId) => {
        const target = document.getElementById(targetId);
        const other = document.getElementById(otherId);

        if (other) {
            other.classList.add('hidden');
            setExpanded(otherId, false);
        }

        if (target) {
            target.classList.toggle('hidden');
            setExpanded(targetId, !target.classList.contains('hidden'));
        }
    };

    document.addEventListener('click', (event) => {
        const isButton = event.target.closest('button[aria-label="Notifikasi"], button[aria-label="Menu Akun"]');
        const isInsidePopover = event.target.closest('.js-header-popover');
        if (!isButton && !isInsidePopover) {
            closeAll();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeAll();
        }
    });
}

let saleDetailDrawersInitialized = false;

export function initSaleDetailDrawers() {
    if (saleDetailDrawersInitialized) {
        return;
    }
    saleDetailDrawersInitialized = true;

    window.openSaleDetailDrawer = (saleId) => {
        const drawer = document.getElementById(`sale-detail-drawer-${saleId}`);
        if (drawer) {
            drawer.classList.remove('hidden');
        }
    };

    window.closeSaleDetailDrawer = (saleId) => {
        const drawer = document.getElementById(`sale-detail-drawer-${saleId}`);
        if (drawer) {
            drawer.classList.add('hidden');
        }
    };

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            document.querySelectorAll('.js-sale-detail-drawer').forEach((el) => {
                el.classList.add('hidden');
            });
        }
    });
}
