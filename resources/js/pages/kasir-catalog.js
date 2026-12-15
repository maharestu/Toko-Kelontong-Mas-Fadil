import { requestJson, requestPartial } from '../lib/http';
import {
    createSequentialQueue,
    formatRupiah,
    showToast,
    updateBottomNavCartBadge,
} from '../lib/toast';

export function initKasirCatalog() {
    const page = document.getElementById('kasir-catalog-page');
    if (!page) {
        return;
    }

    const searchForm = document.getElementById('kasir-search-form');
    const searchInput = document.getElementById('kasir-search-input');
    const searchClear = document.getElementById('kasir-search-clear');
    const hiddenCategory = document.getElementById('kasir-search-category-hidden');
    const gridContainer = document.getElementById('kasir-catalog-grid-container');
    const contentWrap = document.getElementById('kasir-catalog-content');
    const floatingCart = document.getElementById('kasir-floating-cart');
    const floatingCount = document.getElementById('kasir-floating-cart-count');
    const floatingTotal = document.getElementById('kasir-floating-cart-total');
    const indexUrl = page.dataset.indexUrl || '/kasir';

    let selectedCategory = page.dataset.selectedCategory || 'all';
    let isLoadingFullGrid = false;
    let pendingMutations = 0;
    const mutationQueue = createSequentialQueue();

    const getCards = () => Array.from(document.querySelectorAll('.js-kasir-product-card'));

    const updateCardUi = (card, qty) => {
        const stock = parseInt(card.dataset.stock || '0', 10) || 0;
        const clampedQty = Math.max(0, Math.min(qty, stock));
        card.dataset.qty = String(clampedQty);

        const cartBadge = card.querySelector('.js-card-cart-badge');
        const cartQtyText = card.querySelector('.js-card-cart-qty-label');
        const lowStockBadge = card.querySelector('.js-card-low-stock-badge');
        const singleAddWrap = card.querySelector('.js-cart-single-add-wrap');
        const stepperWrap = card.querySelector('.js-cart-stepper-wrap');
        const stepperQty = card.querySelector('.js-card-stepper-qty');

        if (cartQtyText) {
            cartQtyText.textContent = `${clampedQty} di keranjang`;
        }
        if (cartBadge) {
            cartBadge.classList.toggle('hidden', clampedQty <= 0);
        }
        if (lowStockBadge) {
            lowStockBadge.classList.toggle('hidden', clampedQty > 0);
        }
        if (singleAddWrap) {
            singleAddWrap.classList.toggle('hidden', clampedQty > 0);
        }
        if (stepperWrap) {
            stepperWrap.classList.toggle('hidden', clampedQty <= 0);
        }
        if (stepperQty) {
            stepperQty.textContent = String(clampedQty);
        }

        card.querySelectorAll('.js-cart-add-btn').forEach((btn) => {
            btn.disabled = stock <= 0 || clampedQty >= stock;
        });
    };

    const updateCartTotalsUi = (totalCount, totalPrice) => {
        if (floatingCount) {
            floatingCount.textContent = String(totalCount);
        }
        if (floatingTotal) {
            floatingTotal.textContent = `Rp ${formatRupiah(totalPrice)}`;
        }
        if (floatingCart) {
            floatingCart.classList.toggle('hidden', totalCount <= 0);
        }
        if (contentWrap) {
            contentWrap.classList.toggle('pb-20', totalCount > 0);
            contentWrap.classList.toggle('lg:pb-24', totalCount > 0);
            contentWrap.classList.toggle('pb-4', totalCount <= 0);
            contentWrap.classList.toggle('sm:pb-5', totalCount <= 0);
            contentWrap.classList.toggle('lg:pb-8', totalCount <= 0);
        }
        updateBottomNavCartBadge(totalCount);
    };

    const computeOptimisticTotals = () => {
        let totalCount = 0;
        let totalPrice = 0;
        getCards().forEach((card) => {
            const qty = parseInt(card.dataset.qty || card.querySelector('.js-card-stepper-qty')?.textContent || '0', 10) || 0;
            const price = parseFloat(card.dataset.price || '0') || 0;
            totalCount += qty;
            totalPrice += qty * price;
        });
        return { totalCount, totalPrice };
    };

    const reconcileFromServer = (payload) => {
        const qtyMap = payload?.cartQtyByProduct || {};
        getCards().forEach((card) => {
            const id = String(card.dataset.productId || '');
            const serverQty = Number(qtyMap[id] ?? 0);
            updateCardUi(card, serverQty);
        });
        updateCartTotalsUi(Number(payload?.totalItemCount ?? 0), Number(payload?.totalCartPrice ?? 0));
    };

    const initializeCardQuantities = () => {
        getCards().forEach((card) => {
            const badgeVisible = !card.querySelector('.js-card-cart-badge')?.classList.contains('hidden');
            const initialQty = badgeVisible
                ? parseInt(card.querySelector('.js-card-stepper-qty')?.textContent || '0', 10) || 0
                : 0;
            card.dataset.qty = String(initialQty);
        });
    };

    const syncUrl = () => {
        const params = new URLSearchParams();
        const search = (searchInput?.value || '').trim();
        if (selectedCategory !== 'all') {
            params.set('category_id', selectedCategory);
        }
        if (search !== '') {
            params.set('search', search);
        }
        const query = params.toString();
        const nextUrl = query ? `${indexUrl}?${query}` : indexUrl;
        window.history.replaceState({}, '', nextUrl);
    };

    const updateCategoryChipsUi = () => {
        document.querySelectorAll('.js-kasir-category-chip').forEach((chip) => {
            const isActive = (chip.dataset.categoryChip || 'all') === selectedCategory;
            const isAll = chip.dataset.categoryChip === 'all';
            const padClass = isAll ? 'px-4' : 'px-3.5 whitespace-nowrap';
            chip.className = `js-kasir-category-chip text-xs ${padClass} py-2 rounded-xl shrink-0 transition-all cursor-pointer ${
                isActive
                    ? 'bg-[#173628] text-white shadow-xs font-semibold'
                    : 'bg-white border border-gray-200/70 text-gray-600 hover:bg-gray-50 font-medium'
            }`;
        });
        if (hiddenCategory) {
            hiddenCategory.value = selectedCategory !== 'all' ? selectedCategory : '';
        }
    };

    const applyClientFilters = () => {
        const q = (searchInput?.value || '').trim().toLowerCase();
        let visibleCount = 0;

        getCards().forEach((card) => {
            const catId = card.dataset.categoryId || '0';
            const haystack = card.dataset.searchText || '';
            const matchesCat = selectedCategory === 'all' || catId === selectedCategory;
            const matchesSearch = q === '' || haystack.includes(q);
            const show = matchesCat && matchesSearch;
            card.classList.toggle('hidden', !show);
            if (show) {
                visibleCount++;
            }
        });

        const countEl = document.getElementById('kasir-active-products-count');
        const gridEl = document.getElementById('kasir-products-grid');
        const emptyEl = document.getElementById('kasir-products-empty');

        if (countEl) {
            countEl.textContent = String(visibleCount);
        }
        if (gridEl) {
            gridEl.classList.toggle('hidden', visibleCount === 0);
        }
        if (emptyEl) {
            emptyEl.classList.toggle('hidden', visibleCount > 0);
        }
        if (searchClear) {
            searchClear.classList.toggle('hidden', q === '');
        }
    };

    const ensureFullDatasetAndFilter = async () => {
        if (page.dataset.serverFiltered === '1' && !isLoadingFullGrid) {
            isLoadingFullGrid = true;
            try {
                const { html } = await requestPartial(indexUrl);
                if (gridContainer) {
                    gridContainer.innerHTML = html;
                }
                page.dataset.serverFiltered = '0';
                initializeCardQuantities();
            } catch (error) {
                showToast('error', error.message || 'Gagal memuat ulang katalog produk.');
            } finally {
                isLoadingFullGrid = false;
            }
        }
        applyClientFilters();
        syncUrl();
    };

    initializeCardQuantities();

    if (searchForm) {
        searchForm.addEventListener('submit', (event) => {
            event.preventDefault();
            ensureFullDatasetAndFilter();
        });
    }

    if (searchInput) {
        searchInput.addEventListener('input', () => {
            ensureFullDatasetAndFilter();
        });
    }

    if (searchClear) {
        searchClear.addEventListener('click', (event) => {
            event.preventDefault();
            if (searchInput) {
                searchInput.value = '';
                searchInput.focus();
            }
            ensureFullDatasetAndFilter();
        });
    }

    document.querySelectorAll('.js-kasir-category-chip').forEach((chip) => {
        chip.addEventListener('click', (event) => {
            event.preventDefault();
            selectedCategory = chip.dataset.categoryChip || 'all';
            updateCategoryChipsUi();
            ensureFullDatasetAndFilter();
        });
    });

    page.addEventListener('submit', (event) => {
        const form = event.target.closest('.js-cart-action-form');
        if (!form) {
            return;
        }
        event.preventDefault();

        const card = form.closest('.js-kasir-product-card');
        if (!card) {
            return;
        }

        const action = form.dataset.action;
        const stock = parseInt(card.dataset.stock || '0', 10) || 0;
        const currentQty = parseInt(card.dataset.qty || '0', 10) || 0;

        if (action === 'add' && (stock <= 0 || currentQty >= stock)) {
            showToast('warning', 'Stok produk tidak mencukupi.');
            return;
        }
        if (action === 'decrease' && currentQty <= 0) {
            return;
        }

        const nextQty = action === 'add' ? currentQty + 1 : Math.max(0, currentQty - 1);
        updateCardUi(card, nextQty);
        const totals = computeOptimisticTotals();
        updateCartTotalsUi(totals.totalCount, totals.totalPrice);

        pendingMutations++;
        const actionUrl = form.getAttribute('action');

        mutationQueue(async () => {
            try {
                const payload = await requestJson(actionUrl, {
                    method: 'POST',
                    body: {},
                });
                if (pendingMutations === 1) {
                    reconcileFromServer(payload);
                }
            } catch (error) {
                showToast('error', error.message || 'Gagal memperbarui keranjang.');
                if (error.data?.cartQtyByProduct) {
                    reconcileFromServer(error.data);
                }
            } finally {
                pendingMutations = Math.max(0, pendingMutations - 1);
            }
        });
    });
}
