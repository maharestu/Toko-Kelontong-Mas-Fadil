import { requestJson } from '../lib/http';
import {
    createSequentialQueue,
    formatRupiah,
    showToast,
    updateBottomNavCartBadge,
} from '../lib/toast';

export function initReceiptModal() {
    const modal = document.getElementById('sale-receipt-modal');
    if (!modal) {
        return;
    }

    modal.addEventListener('click', (event) => {
        if (event.target === modal) {
            modal.classList.add('hidden');
        }
    });

    const newTxLink = modal.querySelector('.js-receipt-new-tx-link');
    if (newTxLink && document.getElementById('kasir-catalog-page')) {
        newTxLink.addEventListener('click', (event) => {
            event.preventDefault();
            modal.classList.add('hidden');
        });
    }
}

export function showReceiptModal(receipt) {
    const modal = document.getElementById('sale-receipt-modal');
    if (!modal || !receipt) {
        return;
    }

    const subtitle = document.getElementById('receipt-nota-subtitle');
    const customerName = document.getElementById('receipt-customer-name');
    const totalQty = document.getElementById('receipt-total-qty');
    const paymentMethod = document.getElementById('receipt-payment-method');
    const totalAmount = document.getElementById('receipt-total-amount');
    const creditRows = document.getElementById('receipt-credit-rows');
    const dueDateRow = document.getElementById('receipt-due-date-row');
    const dueDate = document.getElementById('receipt-due-date');
    const cashRows = document.getElementById('receipt-cash-rows');
    const paidAmount = document.getElementById('receipt-paid-amount');
    const changeAmount = document.getElementById('receipt-change-amount');

    const notaCode = receipt.nota_code || `#${receipt.sale_id}`;
    if (subtitle) {
        subtitle.textContent = `Nota ${notaCode} telah dicatat.`;
    }
    if (customerName) {
        customerName.textContent = receipt.customer_name || 'Pelanggan Umum';
    }
    if (totalQty) {
        totalQty.textContent = `${receipt.total_qty ?? 0} Item`;
    }
    if (paymentMethod) {
        paymentMethod.textContent = receipt.payment_method_label || 'Tunai';
    }
    if (totalAmount) {
        totalAmount.textContent = `Rp ${formatRupiah(receipt.total_amount ?? 0)}`;
    }

    const isCredit = receipt.payment_type === 'kredit';
    if (creditRows) {
        creditRows.classList.toggle('hidden', !isCredit);
    }
    if (cashRows) {
        cashRows.classList.toggle('hidden', isCredit);
    }
    if (dueDateRow && dueDate) {
        dueDateRow.classList.toggle('hidden', !receipt.due_date);
        dueDate.textContent = receipt.due_date || '';
    }
    if (paidAmount) {
        paidAmount.textContent = `Rp ${formatRupiah(receipt.paid_amount ?? 0)}`;
    }
    if (changeAmount) {
        changeAmount.textContent = `Rp ${formatRupiah(receipt.change ?? 0)}`;
    }

    modal.classList.remove('hidden');
}

export function initKasirCart() {
    const page = document.getElementById('kasir-cart-page');
    if (!page) {
        return;
    }

    let totalCartPrice = parseFloat(page.dataset.totalPrice || '0') || 0;
    let totalItemCount = parseInt(page.dataset.totalItems || '0', 10) || 0;
    let paymentMode = page.dataset.paymentMode || 'tunai';
    let nonTunaiMethod = page.dataset.nonTunaiMethod || 'qris';
    let orderType = page.dataset.orderType || 'direct';
    let courierId = page.dataset.courierId || '';
    let customerId = page.dataset.customerId || '';
    let paidAmountEdited = false;
    let pendingMutations = 0;

    const preferencesUrl = page.dataset.preferencesUrl || '/kasir/keranjang/pengaturan';
    const mutationQueue = createSequentialQueue();

    const emptyState = document.getElementById('cart-empty-state');
    const filledContent = document.getElementById('cart-filled-content');
    const clearForm = document.getElementById('cart-clear-form');
    const itemsList = document.getElementById('cart-items-list');
    const summaryItemCount = document.getElementById('cart-summary-item-count');
    const summaryTotalPrice = document.getElementById('cart-summary-total-price');
    const notaCodeEl = document.getElementById('cart-nota-code');
    const customerInitialsEl = document.getElementById('cart-customer-initials');
    const customerTitleEl = document.getElementById('cart-customer-title');
    const kasbonWarningEl = document.getElementById('cart-kasbon-customer-warning');

    const paymentForm = document.getElementById('payment-drawer-form');
    const paymentTotalLabel = document.getElementById('payment-drawer-total-label');
    const paymentModeBadge = document.getElementById('payment-drawer-mode-badge');
    const paymentItemsInputs = document.getElementById('payment-drawer-items-inputs');
    const paidInput = document.getElementById('paid_amount_input');
    const changeLabel = document.getElementById('change-amount-label');
    const checkoutSubmitBtn = document.getElementById('checkout-submit-btn');
    const checkoutSubmitLabel = document.getElementById('checkout-submit-btn-label');
    const checkoutPaymentType = document.getElementById('checkout-payment-type');
    const checkoutPaymentMethod = document.getElementById('checkout-payment-method');
    const checkoutCustomerType = document.getElementById('checkout-customer-type');
    const checkoutCustomerId = document.getElementById('checkout-customer-id');
    const checkoutCustomerName = document.getElementById('checkout-customer-name');
    const checkoutOrderType = document.getElementById('checkout-order-type');
    const checkoutDeliveryAddress = document.getElementById('checkout-delivery-address');
    const checkoutCourierId = document.getElementById('checkout-courier-id');
    const checkoutIsCod = document.getElementById('checkout-is-cod');
    const deliveryFieldsEl = document.getElementById('cart-delivery-fields');
    const deliveryAddressInput = document.getElementById('cart-delivery-address-input');
    const courierSelect = document.getElementById('cart-courier-select');
    const paymentModeGrid = document.getElementById('cart-payment-mode-grid');
    const paymentKasbonCustomerName = document.getElementById('payment-kasbon-customer-name');
    const kasbonDueInput = document.getElementById('kasbon_due_date');
    const uangPasBtn = document.getElementById('payment-uang-pas-btn');

    const openDrawer = (id) => {
        document.getElementById(id)?.classList.remove('hidden');
    };

    const closeDrawer = (id) => {
        document.getElementById(id)?.classList.add('hidden');
    };

    const updateCashChange = () => {
        if (!checkoutSubmitBtn) {
            return;
        }
        if (totalItemCount === 0) {
            checkoutSubmitBtn.disabled = true;
            return;
        }
        if (paymentMode !== 'tunai') {
            checkoutSubmitBtn.disabled = false;
            return;
        }
        if (!paidInput || !changeLabel) {
            return;
        }

        const paid = parseFloat(paidInput.value) || 0;
        if (paid >= totalCartPrice) {
            changeLabel.textContent = `Rp ${formatRupiah(paid - totalCartPrice)}`;
            changeLabel.className = 'font-black text-base tabular-nums text-emerald-700';
            checkoutSubmitBtn.disabled = false;
        } else {
            changeLabel.textContent = 'Uang kurang';
            changeLabel.className = 'font-black text-base tabular-nums text-rose-600';
            checkoutSubmitBtn.disabled = true;
        }
    };

    const syncQuickCashButtons = () => {
        document.querySelectorAll('.js-quick-cash-btn').forEach((btn) => {
            const nom = parseFloat(btn.dataset.quickNominal || '0') || 0;
            btn.classList.toggle('hidden', nom < totalCartPrice);
        });
    };

    const syncPaymentModeUi = () => {
        document.querySelectorAll('.js-payment-mode-btn').forEach((btn) => {
            const isActive = btn.dataset.mode === paymentMode;
            btn.className = `js-payment-mode-btn w-full py-2.5 px-2 rounded-xl text-xs font-bold transition cursor-pointer ${
                isActive
                    ? 'bg-[#173628] text-white shadow-xs'
                    : 'bg-gray-100 text-gray-700 hover:bg-gray-200/70'
            }`;
        });

        if (kasbonWarningEl) {
            kasbonWarningEl.classList.toggle('hidden', !(paymentMode === 'kasbon' && !customerId));
        }

        if (paymentModeBadge) {
            paymentModeBadge.textContent = paymentMode === 'tunai'
                ? 'TUNAI'
                : (paymentMode === 'nontunai' ? 'NON-TUNAI' : (paymentMode === 'cod' ? 'COD' : 'KASBON'));
        }

        const panelTunai = document.getElementById('payment-panel-tunai');
        const panelNonTunai = document.getElementById('payment-panel-nontunai');
        const panelCod = document.getElementById('payment-panel-cod');
        const panelKasbon = document.getElementById('payment-panel-kasbon');

        if (panelTunai) {
            panelTunai.classList.toggle('hidden', paymentMode !== 'tunai');
        }
        if (panelNonTunai) {
            panelNonTunai.classList.toggle('hidden', paymentMode !== 'nontunai');
        }
        if (panelCod) {
            panelCod.classList.toggle('hidden', paymentMode !== 'cod');
        }
        if (panelKasbon) {
            panelKasbon.classList.toggle('hidden', paymentMode !== 'kasbon');
        }

        if (paidInput) {
            paidInput.disabled = paymentMode !== 'tunai';
        }
        if (kasbonDueInput) {
            kasbonDueInput.disabled = paymentMode !== 'kasbon';
        }

        if (checkoutPaymentType) {
            checkoutPaymentType.value = paymentMode === 'kasbon' ? 'kredit' : 'langsung';
        }
        if (checkoutPaymentMethod) {
            checkoutPaymentMethod.value = paymentMode === 'nontunai' ? nonTunaiMethod : 'cash';
        }
        if (checkoutIsCod) {
            checkoutIsCod.value = paymentMode === 'cod' ? '1' : '0';
        }
        if (checkoutSubmitLabel) {
            checkoutSubmitLabel.textContent = paymentMode === 'kasbon'
                ? 'Catat Sebagai Kasbon'
                : (paymentMode === 'cod' ? 'Buat Pesanan COD' : 'Selesaikan Transaksi');
        }

        updateCashChange();
    };

    const syncOrderTypeUi = () => {
        const isDelivery = orderType === 'delivery';

        document.querySelectorAll('.js-order-type-btn').forEach((btn) => {
            const isActive = btn.dataset.orderType === orderType;
            btn.className = `js-order-type-btn w-full py-2.5 px-3 rounded-xl text-xs font-bold transition cursor-pointer ${
                isActive
                    ? 'bg-[#173628] text-white shadow-xs'
                    : 'bg-gray-100 text-gray-700 hover:bg-gray-200/70'
            }`;
        });

        if (deliveryFieldsEl) {
            deliveryFieldsEl.classList.toggle('hidden', !isDelivery);
        }
        if (checkoutOrderType) {
            checkoutOrderType.value = orderType;
        }
        if (paymentModeGrid) {
            paymentModeGrid.className = `grid ${isDelivery ? 'grid-cols-2 sm:grid-cols-4' : 'grid-cols-3'} gap-2`;
        }
        document.querySelectorAll('.js-cod-mode-wrapper').forEach((el) => {
            el.classList.toggle('hidden', !isDelivery);
        });

        if (!isDelivery && paymentMode === 'cod') {
            paymentMode = 'tunai';
            syncPaymentModeUi();
        }
    };

    const syncNonTunaiUi = () => {
        if (checkoutPaymentMethod && paymentMode === 'nontunai') {
            checkoutPaymentMethod.value = nonTunaiMethod;
        }
        document.querySelectorAll('.js-nontunai-btn').forEach((btn) => {
            const isActive = btn.dataset.nontunaiMethod === nonTunaiMethod;
            btn.className = `js-nontunai-btn p-3 rounded-xl border text-xs font-bold transition cursor-pointer ${
                isActive ? 'bg-[#173628] text-white border-[#173628]' : 'bg-white text-gray-700 border-gray-200'
            }`;
        });
    };

    const syncHiddenCheckoutItems = (cartItems) => {
        if (!paymentItemsInputs) {
            return;
        }
        const fragment = document.createDocumentFragment();
        (cartItems || []).forEach((item) => {
            const idInput = document.createElement('input');
            idInput.type = 'hidden';
            idInput.name = `items[${item.id}][product_id]`;
            idInput.value = String(item.id);

            const qtyInput = document.createElement('input');
            qtyInput.type = 'hidden';
            qtyInput.name = `items[${item.id}][quantity]`;
            qtyInput.value = String(item.qty);

            fragment.append(idInput, qtyInput);
        });
        paymentItemsInputs.replaceChildren(fragment);
    };

    const syncTotalsUi = (newCount, newPrice) => {
        totalItemCount = Math.max(0, Number(newCount) || 0);
        totalCartPrice = Math.max(0, Number(newPrice) || 0);

        if (summaryItemCount) {
            summaryItemCount.textContent = `${totalItemCount} Item`;
        }
        if (summaryTotalPrice) {
            summaryTotalPrice.textContent = `Rp ${formatRupiah(totalCartPrice)}`;
        }
        if (paymentTotalLabel) {
            paymentTotalLabel.textContent = `Rp ${formatRupiah(totalCartPrice)}`;
        }
        if (paidInput && !paidAmountEdited) {
            paidInput.value = String(Math.round(totalCartPrice));
        }

        const isEmpty = totalItemCount === 0;
        if (emptyState) {
            emptyState.classList.toggle('hidden', !isEmpty);
        }
        if (filledContent) {
            filledContent.classList.toggle('hidden', isEmpty);
        }
        if (clearForm) {
            clearForm.classList.toggle('hidden', isEmpty);
        }

        syncQuickCashButtons();
        updateCashChange();
        updateBottomNavCartBadge(totalItemCount);
    };

    const computeOptimisticCartTotals = () => {
        let count = 0;
        let priceSum = 0;
        document.querySelectorAll('.js-cart-item-card').forEach((card) => {
            if (card.classList.contains('hidden')) {
                return;
            }
            const qty = parseInt(card.dataset.qty || '0', 10) || 0;
            const price = parseFloat(card.dataset.price || '0') || 0;
            count += qty;
            priceSum += qty * price;
        });
        return { count, priceSum };
    };

    const reconcileFromServer = (payload) => {
        if (!payload) {
            return;
        }

        const itemsById = new Map((payload.cartItems || []).map((item) => [String(item.id), item]));
        document.querySelectorAll('.js-cart-item-card').forEach((card) => {
            const id = String(card.dataset.productId || '');
            const serverItem = itemsById.get(id);
            if (!serverItem || serverItem.qty <= 0) {
                card.remove();
                return;
            }
            card.classList.remove('hidden');
            card.dataset.qty = String(serverItem.qty);
            card.dataset.stock = String(serverItem.stock);

            const qtyEl = card.querySelector('.js-cart-item-qty');
            const subtotalEl = card.querySelector('.js-cart-item-subtotal');
            const addBtn = card.querySelector('.js-cart-item-add-btn');

            if (qtyEl) {
                qtyEl.textContent = String(serverItem.qty);
            }
            if (subtotalEl) {
                subtotalEl.textContent = `Rp ${formatRupiah(serverItem.subtotal)}`;
            }
            if (addBtn) {
                addBtn.disabled = serverItem.qty >= serverItem.stock;
            }
        });

        syncHiddenCheckoutItems(payload.cartItems || []);
        syncTotalsUi(payload.totalItemCount ?? 0, payload.totalCartPrice ?? 0);

        if (notaCodeEl && payload.nextNotaCode) {
            notaCodeEl.textContent = `Nota ${payload.nextNotaCode}`;
        }

        if (payload.cartState) {
            customerId = payload.cartState.customer_id ? String(payload.cartState.customer_id) : '';
            orderType = payload.cartState.order_type || orderType;
            courierId = payload.cartState.courier_id ? String(payload.cartState.courier_id) : '';
            paymentMode = payload.cartState.payment_mode || paymentMode;
            nonTunaiMethod = payload.cartState.non_tunai_method || nonTunaiMethod;

            if (checkoutCustomerType) {
                checkoutCustomerType.value = payload.cartState.customer_type || 'umum';
            }
            if (checkoutCustomerId) {
                checkoutCustomerId.value = customerId;
            }
            if (checkoutCustomerName) {
                checkoutCustomerName.value = payload.cartState.customer_name || '';
            }
            if (checkoutOrderType) {
                checkoutOrderType.value = orderType;
            }
            if (checkoutDeliveryAddress) {
                checkoutDeliveryAddress.value = payload.cartState.delivery_address || '';
            }
            if (deliveryAddressInput && document.activeElement !== deliveryAddressInput) {
                deliveryAddressInput.value = payload.cartState.delivery_address || '';
            }
            if (checkoutCourierId) {
                checkoutCourierId.value = courierId;
            }
            if (courierSelect) {
                courierSelect.value = courierId;
            }
        }

        if (customerTitleEl && payload.customerDisplayTitle) {
            customerTitleEl.textContent = payload.customerDisplayTitle;
        }
        if (customerInitialsEl && payload.customerDisplayInitials) {
            customerInitialsEl.textContent = payload.customerDisplayInitials;
        }
        if (paymentKasbonCustomerName && payload.customerDisplayTitle) {
            paymentKasbonCustomerName.textContent = payload.customerDisplayTitle;
        }

        syncOrderTypeUi();
        syncPaymentModeUi();
        syncNonTunaiUi();
    };

    page.addEventListener('click', (event) => {
        const openBtn = event.target.closest('[data-open-drawer]');
        if (openBtn) {
            if (
                openBtn.dataset.openDrawer === 'payment-drawer'
                && orderType === 'delivery'
                && !(checkoutDeliveryAddress?.value || '').trim()
            ) {
                showToast('warning', 'Alamat pengiriman wajib diisi untuk pesanan antar kurir.');
                deliveryAddressInput?.focus();
                return;
            }
            openDrawer(openBtn.dataset.openDrawer);
            return;
        }
        const closeBtn = event.target.closest('[data-close-drawer]');
        if (closeBtn) {
            closeDrawer(closeBtn.dataset.closeDrawer);
        }
    });

    const customerSearch = document.getElementById('customer-drawer-search');
    if (customerSearch) {
        customerSearch.addEventListener('input', () => {
            const q = customerSearch.value.toLowerCase().trim();
            let visibleCount = 0;
            document.querySelectorAll('.js-customer-option').forEach((row) => {
                const hay = row.dataset.search || '';
                const match = !q || hay.includes(q);
                row.classList.toggle('hidden', !match);
                if (match) {
                    visibleCount++;
                }
            });
            const emptyEl = document.getElementById('customer-drawer-empty');
            if (emptyEl) {
                emptyEl.classList.toggle('hidden', visibleCount > 0);
            }
        });
    }

    document.querySelectorAll('.js-customer-option').forEach((form) => {
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            const chosenId = form.dataset.customerId || '';
            const chosenName = form.dataset.customerName || 'Pelanggan Umum';
            const chosenInitials = form.dataset.customerInitials || 'UM';
            const chosenAddress = form.dataset.customerAddress || '';

            customerId = chosenId;
            if (customerTitleEl) {
                customerTitleEl.textContent = chosenName;
            }
            if (customerInitialsEl) {
                customerInitialsEl.textContent = chosenInitials;
            }
            if (paymentKasbonCustomerName) {
                paymentKasbonCustomerName.textContent = chosenName;
            }
            if (checkoutCustomerType) {
                checkoutCustomerType.value = 'registered';
            }
            if (checkoutCustomerId) {
                checkoutCustomerId.value = chosenId;
            }
            if (checkoutCustomerName) {
                checkoutCustomerName.value = chosenName;
            }
            if (checkoutDeliveryAddress && !checkoutDeliveryAddress.value.trim()) {
                checkoutDeliveryAddress.value = chosenAddress;
            }
            if (deliveryAddressInput && !deliveryAddressInput.value.trim()) {
                deliveryAddressInput.value = chosenAddress;
            }

            document.querySelectorAll('.js-customer-option').forEach((opt) => {
                const btn = opt.querySelector('.js-customer-option-btn');
                if (!btn) {
                    return;
                }
                const isSelected = opt.dataset.customerId === chosenId;
                btn.classList.toggle('bg-emerald-50/60', isSelected);
                btn.classList.toggle('bg-white', !isSelected);
            });

            syncPaymentModeUi();
            closeDrawer('customer-drawer');

            mutationQueue(async () => {
                try {
                    const payload = await requestJson(form.action, {
                        method: 'POST',
                        body: {
                            customer_type: 'registered',
                            customer_id: Number(chosenId),
                        },
                    });
                    if (pendingMutations === 0) {
                        reconcileFromServer(payload);
                    }
                } catch (error) {
                    showToast('error', error.message || 'Gagal memilih pelanggan.');
                }
            });
        });
    });

    if (itemsList) {
        itemsList.addEventListener('submit', (event) => {
            const form = event.target.closest('.js-cart-page-item-form');
            if (!form) {
                return;
            }
            event.preventDefault();

            const card = form.closest('.js-cart-item-card');
            if (!card) {
                return;
            }

            const action = form.dataset.action;
            const stock = parseInt(card.dataset.stock || '0', 10) || 0;
            const price = parseFloat(card.dataset.price || '0') || 0;
            const currentQty = parseInt(card.dataset.qty || '0', 10) || 0;

            if (action === 'add' && currentQty >= stock) {
                showToast('warning', 'Maksimal stok produk sudah di keranjang.');
                return;
            }
            if (action === 'decrease' && currentQty <= 0) {
                return;
            }

            const nextQty = action === 'add' ? currentQty + 1 : Math.max(0, currentQty - 1);
            card.dataset.qty = String(nextQty);
            if (nextQty === 0) {
                card.classList.add('hidden');
            } else {
                const qtyEl = card.querySelector('.js-cart-item-qty');
                const subtotalEl = card.querySelector('.js-cart-item-subtotal');
                const addBtn = card.querySelector('.js-cart-item-add-btn');
                if (qtyEl) {
                    qtyEl.textContent = String(nextQty);
                }
                if (subtotalEl) {
                    subtotalEl.textContent = `Rp ${formatRupiah(nextQty * price)}`;
                }
                if (addBtn) {
                    addBtn.disabled = nextQty >= stock;
                }
            }

            const totals = computeOptimisticCartTotals();
            syncTotalsUi(totals.count, totals.priceSum);

            pendingMutations++;
            mutationQueue(async () => {
                try {
                    const payload = await requestJson(form.action, {
                        method: 'POST',
                        body: {},
                    });
                    if (pendingMutations === 1) {
                        reconcileFromServer(payload);
                    }
                } catch (error) {
                    showToast('error', error.message || 'Gagal memperbarui keranjang.');
                    if (error.data?.cartItems) {
                        reconcileFromServer(error.data);
                    }
                } finally {
                    pendingMutations = Math.max(0, pendingMutations - 1);
                }
            });
        });
    }

    if (clearForm) {
        clearForm.addEventListener('submit', (event) => {
            event.preventDefault();
            pendingMutations++;
            mutationQueue(async () => {
                try {
                    const payload = await requestJson(clearForm.action, {
                        method: 'POST',
                        body: {},
                    });
                    reconcileFromServer(payload);
                    showToast('success', payload.message || 'Keranjang berhasil dikosongkan.');
                } catch (error) {
                    showToast('error', error.message || 'Gagal mengosongkan keranjang.');
                } finally {
                    pendingMutations = Math.max(0, pendingMutations - 1);
                }
            });
        });
    }

    document.querySelectorAll('.js-order-type-form').forEach((form) => {
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            const nextOrderType = form.dataset.orderType || 'direct';
            orderType = nextOrderType;
            syncOrderTypeUi();

            mutationQueue(async () => {
                try {
                    const payload = await requestJson(preferencesUrl, {
                        method: 'POST',
                        body: { order_type: nextOrderType },
                    });
                    if (payload?.cartState) {
                        reconcileFromServer(payload);
                    }
                } catch (error) {
                    showToast('error', error.message || 'Gagal mengubah tipe layanan.');
                }
            });
        });
    });

    if (deliveryAddressInput) {
        let addressSaveTimer = null;
        const persistAddress = () => {
            const val = deliveryAddressInput.value.trim();
            if (checkoutDeliveryAddress) {
                checkoutDeliveryAddress.value = val;
            }
            mutationQueue(async () => {
                try {
                    await requestJson(preferencesUrl, {
                        method: 'POST',
                        body: { delivery_address: val },
                    });
                } catch {
                    // Alamat tetap tersimpan di hidden input saat checkout
                }
            });
        };

        deliveryAddressInput.addEventListener('input', () => {
            if (checkoutDeliveryAddress) {
                checkoutDeliveryAddress.value = deliveryAddressInput.value.trim();
            }
            clearTimeout(addressSaveTimer);
            addressSaveTimer = setTimeout(persistAddress, 500);
        });

        deliveryAddressInput.addEventListener('blur', () => {
            clearTimeout(addressSaveTimer);
            persistAddress();
        });
    }

    if (courierSelect) {
        courierSelect.addEventListener('change', () => {
            courierId = courierSelect.value || '';
            if (checkoutCourierId) {
                checkoutCourierId.value = courierId;
            }
            mutationQueue(async () => {
                try {
                    await requestJson(preferencesUrl, {
                        method: 'POST',
                        body: { courier_id: courierId ? Number(courierId) : null },
                    });
                } catch (error) {
                    showToast('error', error.message || 'Gagal memilih kurir.');
                }
            });
        });
    }

    document.querySelectorAll('.js-payment-mode-form').forEach((form) => {
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            const mode = form.dataset.paymentMode || 'tunai';
            paymentMode = mode;
            if (mode === 'tunai' && paidInput && !paidAmountEdited) {
                paidInput.value = String(Math.round(totalCartPrice));
            }
            syncPaymentModeUi();

            mutationQueue(async () => {
                try {
                    await requestJson(preferencesUrl, {
                        method: 'POST',
                        body: { payment_mode: mode },
                    });
                } catch (error) {
                    showToast('error', error.message || 'Gagal menyimpan metode pembayaran.');
                }
            });
        });
    });

    document.querySelectorAll('.js-nontunai-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            const method = btn.dataset.nontunaiMethod || 'qris';
            nonTunaiMethod = method;
            syncNonTunaiUi();

            mutationQueue(async () => {
                try {
                    await requestJson(preferencesUrl, {
                        method: 'POST',
                        body: { non_tunai_method: method },
                    });
                } catch {
                    // Preferensi non-tunai tetap terbaca dari hidden input saat checkout
                }
            });
        });
    });

    if (uangPasBtn) {
        uangPasBtn.addEventListener('click', () => {
            if (!paidInput) {
                return;
            }
            paidAmountEdited = true;
            paidInput.value = String(Math.round(totalCartPrice));
            updateCashChange();
        });
    }

    document.querySelectorAll('.js-quick-cash-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!paidInput) {
                return;
            }
            paidAmountEdited = true;
            paidInput.value = btn.dataset.quickNominal || '0';
            updateCashChange();
        });
    });

    if (paidInput) {
        paidInput.addEventListener('input', () => {
            paidAmountEdited = true;
            updateCashChange();
        });
    }

    document.querySelectorAll('.js-kasbon-due-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!kasbonDueInput) {
                return;
            }
            const days = parseInt(btn.dataset.dueDays || '7', 10) || 7;
            const d = new Date();
            d.setDate(d.getDate() + days);
            kasbonDueInput.value = d.toISOString().slice(0, 10);
        });
    });

    if (paymentForm) {
        let isSubmittingCheckout = false;
        paymentForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (isSubmittingCheckout) {
                return;
            }

            isSubmittingCheckout = true;
            const originalLabel = checkoutSubmitLabel ? checkoutSubmitLabel.textContent : 'Selesaikan Transaksi';
            if (checkoutSubmitBtn) {
                checkoutSubmitBtn.disabled = true;
            }
            if (checkoutSubmitLabel) {
                checkoutSubmitLabel.textContent = 'Memproses...';
            }

            try {
                const result = await requestJson(paymentForm.action, {
                    method: 'POST',
                    body: new FormData(paymentForm),
                });

                paidAmountEdited = false;
                closeDrawer('payment-drawer');
                if (result.cart) {
                    reconcileFromServer(result.cart);
                } else {
                    syncTotalsUi(0, 0);
                }
                showToast('success', result.message || 'Transaksi kasir berhasil diselesaikan!');
                if (result.sale_receipt) {
                    showReceiptModal(result.sale_receipt);
                }
            } catch (error) {
                showToast('error', error.message || 'Gagal memproses transaksi.');
                updateCashChange();
            } finally {
                isSubmittingCheckout = false;
                if (checkoutSubmitLabel) {
                    checkoutSubmitLabel.textContent = originalLabel;
                }
                updateCashChange();
            }
        });
    }

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeDrawer('customer-drawer');
            closeDrawer('payment-drawer');
        }
    });

    syncOrderTypeUi();
    syncPaymentModeUi();
    syncNonTunaiUi();
    syncQuickCashButtons();
}
