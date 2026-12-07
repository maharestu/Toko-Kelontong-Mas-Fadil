import { requestJson, requestPartial } from '../lib/http';
import { formatRupiah, showToast } from '../lib/toast';

export function initCourierStatus() {
    const root = document.getElementById('courier-status-root');
    if (!root) {
        return;
    }

    window.openSwitchDeliveryModal = () => {
        document.getElementById('switch-delivery-modal')?.classList.remove('hidden');
    };

    window.closeSwitchDeliveryModal = () => {
        document.getElementById('switch-delivery-modal')?.classList.add('hidden');
    };

    window.setFailNote = (text) => {
        const textarea = document.getElementById('gagal_notes');
        if (textarea) {
            textarea.value = text;
        }
    };

    const syncStatusActionPanels = (action) => {
        const heading = document.getElementById('status-section-heading');
        const panelTerkirim = document.getElementById('panel-terkirim');
        const panelGagal = document.getElementById('panel-gagal');
        const panelTransit = document.getElementById('panel-transit');
        const gagalNotes = document.getElementById('gagal_notes');
        const transitNotes = document.getElementById('transit_notes');

        if (heading) {
            heading.textContent = action === 'gagal'
                ? 'Keterangan Gagal Kirim'
                : (action === 'terkirim' ? 'Bukti Pengiriman' : 'Catatan Pengiriman');
        }

        if (panelTerkirim) {
            panelTerkirim.classList.toggle('hidden', action !== 'terkirim');
        }
        if (panelGagal) {
            panelGagal.classList.toggle('hidden', action !== 'gagal');
        }
        if (panelTransit) {
            panelTransit.classList.toggle('hidden', action !== 'diantar' && action !== 'tiba_di_lokasi');
        }

        if (gagalNotes) {
            if (action === 'gagal') {
                gagalNotes.setAttribute('name', 'delivery_notes');
            } else {
                gagalNotes.removeAttribute('name');
            }
        }

        if (transitNotes) {
            if (action === 'diantar' || action === 'tiba_di_lokasi') {
                transitNotes.setAttribute('name', 'delivery_notes');
            } else {
                transitNotes.removeAttribute('name');
            }
        }

        document.querySelectorAll('.js-action-label').forEach((label) => {
            const radio = label.querySelector('.js-action-radio');
            const circle = label.querySelector('.js-action-circle');
            const dot = label.querySelector('.js-action-dot');
            const isDanger = label.dataset.danger === '1';
            const isChecked = radio ? radio.checked : false;

            if (isDanger) {
                label.className = `js-action-label flex items-center gap-3 p-3.5 rounded-2xl border transition cursor-pointer ${
                    isChecked ? 'border-rose-500 bg-rose-50/40 ring-1 ring-rose-500' : 'border-gray-100 bg-gray-50/80 hover:bg-gray-100/70'
                }`;
                if (circle) {
                    circle.className = `js-action-circle w-5 h-5 rounded-full border-2 flex items-center justify-center shrink-0 ${
                        isChecked ? 'border-rose-600 bg-rose-600' : 'border-gray-300 bg-white'
                    }`;
                }
            } else {
                label.className = `js-action-label flex items-center gap-3 p-3.5 rounded-2xl border transition cursor-pointer ${
                    isChecked ? 'border-[#173628] bg-emerald-50/40 ring-1 ring-[#173628]' : 'border-gray-100 bg-gray-50/80 hover:bg-gray-100/70'
                }`;
                if (circle) {
                    circle.className = `js-action-circle w-5 h-5 rounded-full border-2 flex items-center justify-center shrink-0 ${
                        isChecked ? 'border-[#173628] bg-[#173628]' : 'border-gray-300 bg-white'
                    }`;
                }
            }

            if (dot) {
                dot.classList.toggle('hidden', !isChecked);
            }
        });
    };

    const loadPartialStatus = async (targetUrl) => {
        root.classList.add('opacity-60');
        try {
            const { html } = await requestPartial(targetUrl);
            root.innerHTML = html;
            window.history.replaceState({}, '', targetUrl);
            bindStatusContent();
            window.scrollTo({ top: 0, behavior: 'smooth' });
        } catch (error) {
            showToast('error', error.message || 'Gagal memuat data pengiriman.');
        } finally {
            root.classList.remove('opacity-60');
        }
    };

    const bindStatusContent = () => {
        document.querySelectorAll('.js-action-radio').forEach((radio) => {
            radio.addEventListener('change', () => syncStatusActionPanels(radio.value));
        });

        const proofInput = document.getElementById('proof_photo');
        if (proofInput) {
            proofInput.addEventListener('change', (event) => {
                const file = event.target.files && event.target.files[0];
                const label = document.getElementById('proof-photo-label');
                const attached = document.getElementById('proof-badge-attached');
                const upload = document.getElementById('proof-badge-upload');

                if (label) {
                    label.textContent = file ? file.name : (label.dataset.default || '');
                }
                if (attached) {
                    attached.classList.toggle('hidden', !file);
                }
                if (upload) {
                    upload.classList.toggle('hidden', Boolean(file));
                }
            });
        }

        const switchSearch = document.getElementById('switch-delivery-search');
        if (switchSearch) {
            switchSearch.addEventListener('input', () => {
                const q = switchSearch.value.toLowerCase().trim();
                let visibleCount = 0;
                document.querySelectorAll('.js-switch-delivery-item').forEach((item) => {
                    const hay = item.dataset.search || '';
                    const match = !q || hay.includes(q);
                    item.classList.toggle('hidden', !match);
                    if (match) {
                        visibleCount++;
                    }
                });
                const emptyEl = document.getElementById('switch-delivery-empty');
                if (emptyEl) {
                    emptyEl.classList.toggle('hidden', visibleCount > 0);
                }
            });
        }

        document.querySelectorAll('.js-switch-delivery-item').forEach((link) => {
            link.addEventListener('click', (event) => {
                event.preventDefault();
                window.closeSwitchDeliveryModal();
                loadPartialStatus(link.href);
            });
        });

        const reloadOtherLink = root.querySelector('.js-status-reload-other');
        if (reloadOtherLink) {
            reloadOtherLink.addEventListener('click', (event) => {
                event.preventDefault();
                loadPartialStatus(reloadOtherLink.href);
            });
        }

        const statusForm = document.getElementById('courier-status-form');
        if (statusForm) {
            let isSubmitting = false;
            statusForm.addEventListener('submit', async (event) => {
                event.preventDefault();
                if (isSubmitting) {
                    return;
                }

                isSubmitting = true;
                const submitBtn = document.getElementById('courier-status-submit-btn');
                const submitLabel = document.getElementById('courier-status-submit-label');
                const errorBox = document.getElementById('courier-status-form-error');
                const originalText = submitLabel ? submitLabel.textContent : 'Simpan Status';

                if (errorBox) {
                    errorBox.textContent = '';
                    errorBox.classList.add('hidden');
                }
                if (submitBtn) {
                    submitBtn.disabled = true;
                }
                if (submitLabel) {
                    submitLabel.textContent = 'Menyimpan...';
                }

                try {
                    const actionUrl = statusForm.getAttribute('action');
                    const result = await requestJson(actionUrl, {
                        method: 'POST',
                        body: new FormData(statusForm),
                    });
                    if (result.html) {
                        root.innerHTML = result.html;
                        bindStatusContent();
                        window.scrollTo({ top: 0, behavior: 'smooth' });
                    }
                    showToast('success', result.message || 'Status pengiriman berhasil diperbarui.');
                } catch (error) {
                    if (errorBox) {
                        errorBox.textContent = error.message || 'Gagal memperbarui status pengiriman.';
                        errorBox.classList.remove('hidden');
                    }
                    showToast('error', error.message || 'Gagal memperbarui status pengiriman.');
                    isSubmitting = false;
                    if (submitBtn) {
                        submitBtn.disabled = false;
                    }
                    if (submitLabel) {
                        submitLabel.textContent = originalText;
                    }
                }
            });
        }

        const depositForm = document.getElementById('courier-deposit-form');
        if (depositForm) {
            let isDepositing = false;
            depositForm.addEventListener('submit', async (event) => {
                event.preventDefault();
                if (isDepositing) {
                    return;
                }
                isDepositing = true;
                const depositBtn = document.getElementById('courier-deposit-submit-btn');
                const originalText = depositBtn ? depositBtn.textContent : 'Konfirmasi Sudah Setor ke Kasir';
                if (depositBtn) {
                    depositBtn.disabled = true;
                    depositBtn.textContent = 'Memproses...';
                }

                try {
                    const depositUrl = depositForm.getAttribute('action');
                    const result = await requestJson(depositUrl, {
                        method: 'POST',
                        body: new FormData(depositForm),
                    });
                    const pendingAmountEl = document.getElementById('courier-pending-deposit-amount');
                    if (pendingAmountEl) {
                        pendingAmountEl.textContent = `Rp ${formatRupiah(result.todayCashPendingDeposit ?? 0)}`;
                    }
                    depositForm.remove();
                    showToast('success', result.message || 'Setoran tunai berhasil dikonfirmasi.');
                } catch (error) {
                    showToast('error', error.message || 'Gagal mengonfirmasi setoran.');
                    isDepositing = false;
                    if (depositBtn) {
                        depositBtn.disabled = false;
                        depositBtn.textContent = originalText;
                    }
                }
            });
        }
    };

    bindStatusContent();

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            window.closeSwitchDeliveryModal();
        }
    });
}
