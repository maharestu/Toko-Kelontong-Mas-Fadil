import { requestJson, requestPartial } from '../lib/http';
import { formatRupiah, showToast } from '../lib/toast';

export function initKasbon() {
    const page = document.getElementById('kasir-kasbon-page');
    if (!page) {
        return;
    }

    const indexUrl = page.dataset.indexUrl || '/kasbon';
    const searchForm = document.getElementById('kasbon-search-form');
    const searchInput = document.getElementById('kasbon-search-input');
    const searchClear = document.getElementById('kasbon-search-clear');
    const hiddenFilter = document.getElementById('kasbon-search-filter-hidden');
    const dynamicRegion = document.getElementById('kasbon-dynamic-region');
    const recordForm = document.getElementById('record-kasbon-form');
    const recordSubmitBtn = document.getElementById('record-kasbon-submit-btn');

    let currentFilter = page.dataset.filter || 'all';
    let isLoadingFullData = false;

    window.openKasbonDrawer = (id) => {
        document.getElementById(id)?.classList.remove('hidden');
    };

    window.closeKasbonDrawer = (id) => {
        document.getElementById(id)?.classList.add('hidden');
    };

    window.setKasbonRecordDueDays = (days) => {
        const input = document.getElementById('record_kasbon_due_date');
        if (!input) {
            return;
        }
        const d = new Date();
        d.setDate(d.getDate() + days);
        input.value = d.toISOString().slice(0, 10);
    };

    const closeAllDrawers = () => {
        document.querySelectorAll('.js-kasbon-drawer').forEach((el) => el.classList.add('hidden'));
    };

    const refreshPaymentDrawer = (drawer, mode = null) => {
        const checkboxes = Array.from(drawer.querySelectorAll('.js-sale-checkbox'));
        const checkedBoxes = checkboxes.filter((cb) => cb.checked);
        const selectedTotal = checkedBoxes.reduce((sum, cb) => sum + (parseFloat(cb.dataset.debt) || 0), 0);
        const roundedTotal = Math.round(selectedTotal);

        const totalEl = drawer.querySelector('.js-selected-total');
        const countEl = drawer.querySelector('.js-selected-count');
        const amountInput = drawer.querySelector('.js-pay-amount-input');
        const remainingWrap = drawer.querySelector('.js-remaining-after-wrap');
        const remainingText = drawer.querySelector('.js-remaining-after-text');
        const submitBtn = drawer.querySelector('.js-pay-submit-btn');

        if (totalEl) {
            totalEl.textContent = `Rp ${formatRupiah(selectedTotal)}`;
        }
        if (countEl) {
            countEl.textContent = `${checkedBoxes.length} nota`;
        }
        if (amountInput) {
            amountInput.max = String(roundedTotal);
            if (mode === 'lunas') {
                amountInput.value = String(roundedTotal);
                amountInput.placeholder = 'Nominal pelunasan';
            } else if (mode === 'cicil') {
                if (Number(amountInput.value) >= roundedTotal) {
                    amountInput.value = '';
                }
                amountInput.placeholder = 'Ketik nominal cicilan...';
                amountInput.focus();
            } else if (Number(amountInput.value) > roundedTotal) {
                amountInput.value = String(roundedTotal);
            }
        }

        const currentAmount = Number(amountInput ? amountInput.value : 0);
        const activeOption = mode || (currentAmount >= roundedTotal ? 'lunas' : 'cicil');

        drawer.querySelectorAll('.js-pay-option-btn').forEach((btn) => {
            const isActive = btn.dataset.option === activeOption;
            btn.className = `js-pay-option-btn text-xs px-4 py-2 rounded-xl border transition cursor-pointer ${
                isActive
                    ? 'bg-emerald-50 text-[#173628] border-emerald-300 font-bold shadow-xs'
                    : 'bg-white text-gray-600 border-gray-200 hover:bg-gray-50 font-medium'
            }`;
        });

        if (remainingWrap && remainingText) {
            const showRemaining = activeOption === 'cicil' && currentAmount > 0 && currentAmount < roundedTotal;
            remainingWrap.classList.toggle('hidden', !showRemaining);
            remainingText.textContent = `Rp ${formatRupiah(roundedTotal - currentAmount)}`;
        }

        if (submitBtn) {
            submitBtn.disabled = !currentAmount || currentAmount <= 0 || currentAmount > roundedTotal;
            submitBtn.textContent = (activeOption === 'lunas' || currentAmount >= roundedTotal)
                ? 'Simpan Pelunasan Kasbon'
                : 'Simpan Pembayaran Cicil';
        }
    };

    const bindPaymentDrawers = () => {
        if (!dynamicRegion) {
            return;
        }
        dynamicRegion.querySelectorAll('.js-payment-drawer').forEach((drawer) => {
            drawer.querySelectorAll('.js-sale-checkbox').forEach((cb) => {
                cb.addEventListener('change', (e) => {
                    const checked = drawer.querySelectorAll('.js-sale-checkbox:checked');
                    if (checked.length === 0) {
                        e.target.checked = true;
                        return;
                    }
                    const isLunasBtnActive = drawer.querySelector('.js-pay-option-btn[data-option="lunas"]')?.classList.contains('font-bold');
                    refreshPaymentDrawer(drawer, isLunasBtnActive ? 'lunas' : null);
                });
            });

            drawer.querySelectorAll('.js-pay-option-btn').forEach((btn) => {
                btn.addEventListener('click', () => refreshPaymentDrawer(drawer, btn.dataset.option));
            });

            const amountInput = drawer.querySelector('.js-pay-amount-input');
            if (amountInput) {
                amountInput.addEventListener('input', () => refreshPaymentDrawer(drawer));
            }

            drawer.querySelectorAll('.js-pay-method-radio').forEach((radio) => {
                radio.addEventListener('change', () => {
                    drawer.querySelectorAll('.js-pay-method-radio').forEach((item) => {
                        const pill = item.parentElement?.querySelector('.js-pay-method-pill');
                        if (!pill) {
                            return;
                        }
                        pill.className = `js-pay-method-pill py-2 rounded-xl text-center text-xs font-bold transition ${
                            item.checked ? 'bg-[#173628] text-white' : 'bg-gray-100 text-gray-700'
                        }`;
                    });
                });
            });

            const payForm = drawer.querySelector('.js-kasbon-payment-form');
            if (payForm) {
                let isPaying = false;
                payForm.addEventListener('submit', async (event) => {
                    event.preventDefault();
                    if (isPaying) {
                        return;
                    }
                    isPaying = true;
                    const submitBtn = payForm.querySelector('.js-pay-submit-btn');
                    const errorBox = payForm.querySelector('.js-kasbon-form-error');
                    const originalText = submitBtn ? submitBtn.textContent : 'Simpan';

                    if (errorBox) {
                        errorBox.textContent = '';
                        errorBox.classList.add('hidden');
                    }
                    if (submitBtn) {
                        submitBtn.disabled = true;
                        submitBtn.textContent = 'Menyimpan...';
                    }

                    try {
                        const result = await requestJson(payForm.action, {
                            method: 'POST',
                            body: new FormData(payForm),
                        });
                        closeAllDrawers();
                        if (dynamicRegion && result.html) {
                            dynamicRegion.innerHTML = result.html;
                            page.dataset.serverFiltered = '0';
                            bindPaymentDrawers();
                            applyClientFilter();
                        }
                        showToast('success', result.message || 'Pembayaran kasbon berhasil dicatat.');
                    } catch (error) {
                        if (errorBox) {
                            errorBox.textContent = error.message || 'Gagal mencatat pembayaran.';
                            errorBox.classList.remove('hidden');
                        }
                        showToast('error', error.message || 'Gagal mencatat pembayaran.');
                    } finally {
                        isPaying = false;
                        if (submitBtn) {
                            submitBtn.disabled = false;
                            submitBtn.textContent = originalText;
                        }
                    }
                });
            }
        });
    };

    const syncUrl = () => {
        const params = new URLSearchParams();
        const search = (searchInput?.value || '').trim();
        if (currentFilter !== 'all') {
            params.set('filter', currentFilter);
        }
        if (search !== '') {
            params.set('search', search);
        }
        const query = params.toString();
        window.history.replaceState({}, '', query ? `${indexUrl}?${query}` : indexUrl);
    };

    const updateFilterChipsUi = () => {
        document.querySelectorAll('.js-kasbon-filter-chip').forEach((chip) => {
            const isActive = (chip.dataset.kasbonFilter || 'all') === currentFilter;
            chip.className = `js-kasbon-filter-chip text-xs px-3.5 py-2 rounded-xl shrink-0 transition cursor-pointer ${
                isActive
                    ? 'bg-[#173628] text-white shadow-xs font-semibold'
                    : 'bg-white border border-gray-200/70 text-gray-600 hover:bg-gray-50 font-medium'
            }`;
        });
        if (hiddenFilter) {
            hiddenFilter.value = currentFilter !== 'all' ? currentFilter : '';
        }
    };

    const applyClientFilter = () => {
        const q = (searchInput?.value || '').trim().toLowerCase();
        const cards = Array.from(document.querySelectorAll('.js-kasbon-entry-card'));
        let visibleCount = 0;

        cards.forEach((card) => {
            const status = card.dataset.status || 'unpaid';
            const hay = card.dataset.searchText || '';
            const matchesSearch = q === '' || hay.includes(q);
            let matchesFilter = true;

            if (currentFilter === 'unpaid') {
                matchesFilter = status === 'unpaid' || status === 'overdue';
            } else if (currentFilter !== 'all') {
                matchesFilter = status === currentFilter;
            }

            const show = matchesSearch && matchesFilter;
            card.classList.toggle('hidden', !show);
            if (show) {
                visibleCount++;
            }
        });

        const countEl = document.getElementById('kasbon-visible-count');
        const listEl = document.getElementById('kasbon-cards-list');
        const emptyEl = document.getElementById('kasbon-empty-state');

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
        if (page.dataset.serverFiltered === '1' && !isLoadingFullData) {
            isLoadingFullData = true;
            try {
                const { html } = await requestPartial(indexUrl);
                if (dynamicRegion) {
                    dynamicRegion.innerHTML = html;
                }
                page.dataset.serverFiltered = '0';
                bindPaymentDrawers();
            } catch (error) {
                showToast('error', error.message || 'Gagal memuat daftar kasbon.');
            } finally {
                isLoadingFullData = false;
            }
        }
        applyClientFilter();
        syncUrl();
    };

    bindPaymentDrawers();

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

    document.querySelectorAll('.js-kasbon-filter-chip').forEach((chip) => {
        chip.addEventListener('click', (event) => {
            event.preventDefault();
            currentFilter = chip.dataset.kasbonFilter || 'all';
            updateFilterChipsUi();
            ensureFullAndFilter();
        });
    });

    if (dynamicRegion) {
        dynamicRegion.addEventListener('click', (event) => {
            const resetBtn = event.target.closest('.js-kasbon-reset-btn');
            if (!resetBtn) {
                return;
            }
            event.preventDefault();
            currentFilter = 'all';
            if (searchInput) {
                searchInput.value = '';
            }
            updateFilterChipsUi();
            ensureFullAndFilter();
        });
    }

    document.querySelectorAll('.js-record-cust-radio').forEach((radio) => {
        radio.addEventListener('change', () => {
            const regWrap = document.getElementById('record-cust-registered-wrap');
            const umumWrap = document.getElementById('record-cust-umum-wrap');
            if (regWrap) {
                regWrap.classList.toggle('hidden', radio.value !== 'registered');
            }
            if (umumWrap) {
                umumWrap.classList.toggle('hidden', radio.value !== 'umum');
            }

            document.querySelectorAll('.js-record-cust-radio').forEach((item) => {
                const pill = item.parentElement?.querySelector('.js-record-cust-pill');
                if (!pill) {
                    return;
                }
                pill.className = `js-record-cust-pill py-2 rounded-xl text-center text-xs font-bold transition ${
                    item.checked ? 'bg-[#173628] text-white' : 'bg-gray-100 text-gray-700'
                }`;
            });
        });
    });

    if (recordForm) {
        let isRecording = false;
        recordForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (isRecording) {
                return;
            }
            isRecording = true;
            const errorBox = recordForm.querySelector('.js-kasbon-form-error');
            const originalText = recordSubmitBtn ? recordSubmitBtn.textContent : 'Simpan Catatan Kasbon';

            if (errorBox) {
                errorBox.textContent = '';
                errorBox.classList.add('hidden');
            }
            if (recordSubmitBtn) {
                recordSubmitBtn.disabled = true;
                recordSubmitBtn.textContent = 'Menyimpan...';
            }

            try {
                const result = await requestJson(recordForm.action, {
                    method: 'POST',
                    body: new FormData(recordForm),
                });
                closeAllDrawers();
                recordForm.reset();
                const defaultRadio = recordForm.querySelector('.js-record-cust-radio[value="registered"]');
                if (defaultRadio) {
                    defaultRadio.checked = true;
                    defaultRadio.dispatchEvent(new Event('change'));
                }
                if (dynamicRegion && result.html) {
                    dynamicRegion.innerHTML = result.html;
                    page.dataset.serverFiltered = '0';
                    bindPaymentDrawers();
                    applyClientFilter();
                }
                showToast('success', result.message || 'Catatan kasbon berhasil disimpan.');
            } catch (error) {
                if (errorBox) {
                    errorBox.textContent = error.message || 'Gagal menyimpan kasbon.';
                    errorBox.classList.remove('hidden');
                }
                showToast('error', error.message || 'Gagal menyimpan kasbon.');
            } finally {
                isRecording = false;
                if (recordSubmitBtn) {
                    recordSubmitBtn.disabled = false;
                    recordSubmitBtn.textContent = originalText;
                }
            }
        });
    }

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeAllDrawers();
        }
    });
}
