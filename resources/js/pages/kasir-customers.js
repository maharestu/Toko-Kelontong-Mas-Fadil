import { requestJson, requestPartial } from '../lib/http';
import { showToast } from '../lib/toast';

export function initKasirCustomers() {
    const page = document.getElementById('kasir-customers-page');
    if (page) {
        initCustomersIndex(page);
    }

    const customerForm = document.querySelector('.js-customer-form');
    if (customerForm) {
        initCustomerForm(customerForm);
    }
}

function initCustomersIndex(page) {
    const indexUrl = page.dataset.indexUrl || '/customers';
    const searchForm = document.getElementById('customers-search-form');
    const searchInput = document.getElementById('customers-search-input');
    const searchClear = document.getElementById('customers-search-clear');
    const listContainer = document.getElementById('customers-list-container');
    const deleteModal = document.getElementById('modal-delete-customer');
    const deleteForm = document.getElementById('form-delete-customer');
    const deleteNameEl = document.getElementById('delete_customer_name');
    const confirmDeleteBtn = document.getElementById('btn-confirm-delete-customer');

    let isLoadingFullList = false;
    let activeDeleteId = null;

    window.closeAllCustomerModals = () => {
        document.querySelectorAll('.js-customer-modal').forEach((el) => el.classList.add('hidden'));
    };

    window.openCustomerModal = (id) => {
        document.getElementById(id)?.classList.remove('hidden');
    };

    window.closeCustomerModal = (id) => {
        document.getElementById(id)?.classList.add('hidden');
    };

    window.openCustomerDeleteModal = (customerId) => {
        const card = document.querySelector(`.js-customer-card[data-customer-id="${customerId}"]`);
        if (!card || !deleteForm || !deleteNameEl) {
            return;
        }
        activeDeleteId = String(customerId);
        window.closeAllCustomerModals();
        deleteForm.action = `/customers/${customerId}`;
        deleteNameEl.textContent = card.dataset.customerName || '';
        window.openCustomerModal('modal-delete-customer');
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
        const cards = Array.from(document.querySelectorAll('.js-customer-card'));
        let visibleCount = 0;

        cards.forEach((card) => {
            const hay = card.dataset.searchText || '';
            const show = q === '' || hay.includes(q);
            card.classList.toggle('hidden', !show);
            if (show) {
                visibleCount++;
            }
        });

        const countLabel = document.getElementById('customers-count-label');
        const cardsWrap = document.getElementById('customers-cards-list');
        const emptyState = document.getElementById('customers-empty-state');

        if (countLabel) {
            countLabel.textContent = String(visibleCount);
        }
        if (cardsWrap) {
            cardsWrap.classList.toggle('hidden', visibleCount === 0);
        }
        if (emptyState) {
            emptyState.classList.toggle('hidden', visibleCount > 0);
        }
        if (searchClear) {
            searchClear.classList.toggle('hidden', q === '');
        }
    };

    const ensureFullAndFilter = async () => {
        if (page.dataset.serverFiltered === '1' && !isLoadingFullList) {
            isLoadingFullList = true;
            try {
                const { html } = await requestPartial(indexUrl);
                if (listContainer) {
                    listContainer.innerHTML = html;
                }
                page.dataset.serverFiltered = '0';
            } catch (error) {
                showToast('error', error.message || 'Gagal memuat daftar pelanggan.');
            } finally {
                isLoadingFullList = false;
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

    if (listContainer) {
        listContainer.addEventListener('click', (event) => {
            const resetLink = event.target.closest('.js-customer-reset-filter');
            if (!resetLink) {
                return;
            }
            event.preventDefault();
            if (searchInput) {
                searchInput.value = '';
            }
            ensureFullAndFilter();
        });
    }

    if (deleteModal) {
        deleteModal.addEventListener('click', () => window.closeCustomerModal('modal-delete-customer'));
    }

    if (deleteForm) {
        let isDeleting = false;
        deleteForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (isDeleting) {
                return;
            }
            isDeleting = true;
            if (confirmDeleteBtn) {
                confirmDeleteBtn.disabled = true;
                confirmDeleteBtn.textContent = 'Menghapus...';
            }

            try {
                const result = await requestJson(deleteForm.action, {
                    method: 'POST',
                    body: new FormData(deleteForm),
                });

                const deletedId = String(result.deleted_id || activeDeleteId || '');
                if (deletedId) {
                    document.querySelector(`.js-customer-card[data-customer-id="${deletedId}"]`)?.remove();
                    document.querySelector(`[data-customer-drawer-id="${deletedId}"]`)?.remove();
                }

                window.closeAllCustomerModals();
                applyClientFilter();
                showToast('success', result.message || 'Pelanggan berhasil dihapus.');
            } catch (error) {
                window.closeAllCustomerModals();
                showToast('error', error.message || 'Gagal menghapus pelanggan.');
            } finally {
                isDeleting = false;
                if (confirmDeleteBtn) {
                    confirmDeleteBtn.disabled = false;
                    confirmDeleteBtn.textContent = 'Hapus';
                }
            }
        });
    }

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            window.closeAllCustomerModals();
        }
    });
}

function initCustomerForm(form) {
    const submitBtn = form.querySelector('.js-customer-submit-btn');
    let isSubmitting = false;

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (isSubmitting) {
            return;
        }

        isSubmitting = true;
        const originalText = submitBtn ? submitBtn.textContent : 'Simpan';
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Menyimpan...';
        }

        form.querySelectorAll('.js-field-error').forEach((el) => {
            el.textContent = '';
            el.classList.add('hidden');
        });

        try {
            const formData = new FormData(form);
            formData.append('_flash_on_redirect', '1');
            const result = await requestJson(form.action, {
                method: 'POST',
                body: formData,
            });
            window.location.assign(result.redirect_url || '/customers');
        } catch (error) {
            const errors = error.errors || {};
            Object.entries(errors).forEach(([field, messages]) => {
                const errEl = form.querySelector(`[data-field-error="${field}"]`);
                if (errEl && Array.isArray(messages) && messages[0]) {
                    errEl.textContent = messages[0];
                    errEl.classList.remove('hidden');
                }
            });
            showToast('error', error.message || 'Periksa kembali data pelanggan.');
            isSubmitting = false;
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.textContent = originalText;
            }
        }
    });
}
