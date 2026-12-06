export function initHeaderPopovers() {
    const closeAll = () => {
        document.querySelectorAll('.js-header-popover, .js-courier-popover').forEach((el) => {
            el.classList.add('hidden');
        });
    };

    window.closeAllHeaderPopovers = closeAll;
    window.closeCourierHeaderPopovers = closeAll;

    window.toggleHeaderPopover = (targetId, otherId) => {
        const target = document.getElementById(targetId);
        const other = document.getElementById(otherId);
        if (other) {
            other.classList.add('hidden');
        }
        if (target) {
            target.classList.toggle('hidden');
        }
    };

    window.toggleCourierHeaderPopover = window.toggleHeaderPopover;

    document.addEventListener('click', (event) => {
        const isButton = event.target.closest('button[aria-label="Notifikasi"], button[aria-label="Menu Akun"]');
        const isInsidePopover = event.target.closest('.js-header-popover, .js-courier-popover');
        if (!isButton && !isInsidePopover) {
            closeAll();
        }
    });
}

export function initSaleDetailDrawers() {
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
