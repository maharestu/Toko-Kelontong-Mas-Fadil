import { requestPartial } from '../lib/http';
import { showToast } from '../lib/toast';

export function initCourierDeliveries() {
    const page = document.getElementById('courier-deliveries-page');
    if (!page) {
        return;
    }

    const indexUrl = page.dataset.indexUrl || '/kurir/pengiriman';
    const searchForm = document.getElementById('deliveries-search-form');
    const searchInput = document.getElementById('deliveries-search-input');
    const searchClear = document.getElementById('deliveries-search-clear');
    const listContainer = document.getElementById('deliveries-list-container');

    let isLoadingFull = false;

    window.openDeliveryDrawer = (id) => {
        document.getElementById(`delivery-detail-drawer-${id}`)?.classList.remove('hidden');
    };

    window.closeDeliveryDrawer = (id) => {
        document.getElementById(`delivery-detail-drawer-${id}`)?.classList.add('hidden');
    };

    const syncUrl = () => {
        const params = new URLSearchParams();
        const search = (searchInput?.value || '').trim();
        if (search !== '') {
            params.set('search', search);
        }
        const query = params.toString();
        window.history.replaceState({}, '', query ? `${indexUrl}?${query}` : indexUrl);
    };

    const applyClientFilter = () => {
        const q = (searchInput?.value || '').trim().toLowerCase();
        const cards = Array.from(document.querySelectorAll('.js-delivery-card'));
        let visibleCount = 0;

        cards.forEach((card) => {
            const hay = card.dataset.searchText || '';
            const show = q === '' || hay.includes(q);
            card.classList.toggle('hidden', !show);
            if (show) {
                visibleCount++;
            }
        });

        const countEl = document.getElementById('deliveries-visible-count');
        const listEl = document.getElementById('deliveries-cards-list');
        const emptyEl = document.getElementById('deliveries-empty-state');

        if (countEl) {
            countEl.textContent = String(visibleCount);
        }
        if (listEl) {
            listEl.classList.toggle('hidden', visibleCount === 0);
        }
        if (emptyEl) {
            emptyEl.classList.toggle('hidden', visibleCount > 0);
        }
        if (searchClear) {
            searchClear.classList.toggle('hidden', q === '');
        }
    };

    const ensureFullAndFilter = async () => {
        if (page.dataset.serverFiltered === '1' && !isLoadingFull) {
            isLoadingFull = true;
            try {
                const { html } = await requestPartial(indexUrl);
                if (listContainer) {
                    listContainer.innerHTML = html;
                }
                page.dataset.serverFiltered = '0';
            } catch (error) {
                showToast('error', error.message || 'Gagal memuat daftar pengiriman.');
            } finally {
                isLoadingFull = false;
            }
        }
        applyClientFilter();
        syncUrl();
    };

    if (searchForm) {
        searchForm.addEventListener('submit', (event) => {
            event.preventDefault();
            ensureFullAndFilter();
        });
    }

    if (searchInput) {
        searchInput.addEventListener('input', () => {
            ensureFullAndFilter();
        });
    }

    if (searchClear) {
        searchClear.addEventListener('click', (event) => {
            event.preventDefault();
            if (searchInput) {
                searchInput.value = '';
                searchInput.focus();
            }
            ensureFullAndFilter();
        });
    }

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            document.querySelectorAll('.js-delivery-drawer').forEach((el) => el.classList.add('hidden'));
        }
    });
}
