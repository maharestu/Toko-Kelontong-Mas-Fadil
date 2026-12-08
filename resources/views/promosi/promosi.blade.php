<script>
    function formatRupiah(amount) {
        return 'Rp ' + Number(amount).toLocaleString('id-ID');
    }

    const POSTER_TEMPLATES = [
        { id: 'layout_1', cols: 1, rows: 1, gap: 28 },
        { id: 'layout_4', cols: 2, rows: 2, gap: 28 },
        { id: 'layout_6', cols: 2, rows: 3, gap: 20 },
        { id: 'layout_9', cols: 3, rows: 3, gap: 16 },
    ].map((layout) => ({
        ...layout,
        maxProducts: layout.cols * layout.rows,
        name: `${layout.cols * layout.rows} Produk`,
    }));

    const DEFAULT_TEMPLATE_ID = 'layout_4';
    const POSTER_BADGE = 'PROMO SPESIAL';

    const SERVER_CATEGORIES = @json($categories ?? []);
    const SERVER_PRODUCTS = @json($products ?? []);

    const CATEGORIES = SERVER_CATEGORIES.map(c => ({
        id: String(c.id),
        name: c.name,
        productsCount: c.products_count ?? 0,
        icon: c.name.toLowerCase().includes('sembako') ? 'wheat' : 'box'
    }));

    const STORE_PRODUCTS = SERVER_PRODUCTS.map(p => ({
        id: String(p.id),
        name: p.name,
        price: Number(p.current_selling_price || p.price || 0),
        unit: p.unit || 'pcs',
        categoryId: String(p.category_id),
        imageUrl: p.image_url || null,
    }));

    // Default: template 4 produk terpilih, kategori pertama (sembako) tercentang
    const defaultCat = CATEGORIES.find(c => c.name.toLowerCase().includes('sembako')) || CATEGORIES[0];
    const defaultCatId = defaultCat ? defaultCat.id : '1';

    const appState = {
        selectedTemplateId: DEFAULT_TEMPLATE_ID,
        selectionMode: 'category',
        selectedCategoryId: defaultCatId,
        selectedProductIds: STORE_PRODUCTS.filter(p => p.categoryId === defaultCatId).map(p => p.id),
        searchQuery: '',
        promoTitle: 'Promo Berkah Ramadan!',
        promoDesc: @js('Belanja hemat kebutuhan pokok menyambut bulan suci hanya di '.config('app.name').'.'),
        isGenerating: false,
    };

    function getActiveTemplate() {
        return POSTER_TEMPLATES.find(t => t.id === appState.selectedTemplateId)
            || POSTER_TEMPLATES.find(t => t.id === DEFAULT_TEMPLATE_ID);
    }

    function getSelectedProducts() {
        return STORE_PRODUCTS.filter(p => appState.selectedProductIds.includes(p.id));
    }

    function getNextLargerTemplate(count) {
        const active = getActiveTemplate();
        return POSTER_TEMPLATES.find(t => t.maxProducts > active.maxProducts && t.maxProducts >= count) || null;
    }

    function renderTemplateGrid() {
        const container = document.getElementById('template-grid');
        container.innerHTML = POSTER_TEMPLATES.map((tpl) => {
            const isSelected = tpl.id === appState.selectedTemplateId;
            const slots = '<span class="rounded-[2px] border border-emerald-900/20 bg-emerald-900/10"></span>'.repeat(tpl.maxProducts);
            return `
                <button type="button" onclick="selectTemplate('${tpl.id}')" class="relative text-left p-2.5 rounded-xl border transition-all ${isSelected ? 'border-[#173628] bg-emerald-50/50 ring-2 ring-[#173628]' : 'border-gray-200 bg-white hover:bg-gray-50'}">
                    ${isSelected ? '<span class="absolute top-2 right-2 w-4 h-4 rounded-full bg-[#173628] text-white flex items-center justify-center text-[10px] font-bold">✓</span>' : ''}
                    <div class="w-full h-12 rounded-lg border border-gray-200 bg-white p-1.5 mb-2">
                        <div class="w-full h-full grid gap-[2px]" style="grid-template-columns: repeat(${tpl.cols}, minmax(0, 1fr)); grid-template-rows: repeat(${tpl.rows}, minmax(0, 1fr));">${slots}</div>
                    </div>
                    <div class="text-xs font-bold text-gray-900 truncate">${tpl.name}</div>
                    <div class="text-[10px] font-semibold text-gray-400 mt-0.5">A4 • Maks. ${tpl.maxProducts} produk</div>
                </button>
            `;
        }).join('');
    }

    function selectTemplate(templateId) {
        appState.selectedTemplateId = templateId;
        renderTemplateGrid();
        updateValidationUI();
        renderPosterCanvas();
    }

    function renderCategoryList() {
        const container = document.getElementById('category-list-container');
        container.innerHTML = CATEGORIES.map((cat) => {
            const isSelected = appState.selectedCategoryId === cat.id;
            const count = STORE_PRODUCTS.filter(p => p.categoryId === cat.id).length;
            return `
                <button type="button" onclick="selectCategory('${cat.id}')" class="w-full p-3 rounded-xl border flex items-center justify-between gap-2.5 text-left transition-all ${isSelected ? 'bg-emerald-50/70 border-[#173628] text-[#173628]' : 'bg-white border-gray-200 hover:bg-gray-50 text-gray-800'}">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-8 h-8 rounded-lg bg-gray-100 flex items-center justify-center shrink-0 font-bold text-xs">
                            📦
                        </div>
                        <div class="min-w-0">
                            <div class="text-xs font-bold truncate">${cat.name}</div>
                            <div class="text-[11px] ${isSelected ? 'text-emerald-700' : 'text-gray-400'}">${count} produk otomatis terpilih</div>
                        </div>
                    </div>
                    <div class="w-5 h-5 rounded-full border flex items-center justify-center shrink-0 ${isSelected ? 'bg-[#173628] border-[#173628] text-white text-[11px]' : 'border-gray-300 bg-white'}">
                        ${isSelected ? '✓' : ''}
                    </div>
                </button>
            `;
        }).join('');
    }

    function renderProductList() {
        const container = document.getElementById('product-list-container');
        const q = appState.searchQuery.trim().toLowerCase();
        const filtered = STORE_PRODUCTS
            .filter(p => p.name.toLowerCase().includes(q))
            .sort((a, b) => {
                if (!q) return 0;
                const aName = a.name.toLowerCase();
                const bName = b.name.toLowerCase();
                const aRank = aName === q ? 0 : (aName.startsWith(q) ? 1 : 2);
                const bRank = bName === q ? 0 : (bName.startsWith(q) ? 1 : 2);
                if (aRank !== bRank) return aRank - bRank;
                return aName.localeCompare(bName);
            });

        if (filtered.length === 0) {
            container.innerHTML = `<div class="py-6 text-center text-xs text-gray-400">Produk tidak ditemukan</div>`;
            return;
        }

        container.innerHTML = filtered.map(prod => {
            const checked = appState.selectedProductIds.includes(prod.id);
            return `
                <button type="button" onclick="toggleProduct('${prod.id}')" class="w-full px-3 py-2.5 flex items-center justify-between gap-2 text-left hover:bg-white transition-colors ${checked ? 'bg-emerald-50/60' : ''}">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-4 h-4 rounded border flex items-center justify-center shrink-0 ${checked ? 'bg-[#173628] border-[#173628] text-white text-[10px]' : 'border-gray-300 bg-white'}">
                            ${checked ? '✓' : ''}
                        </div>
                        <div class="min-w-0">
                            <div class="text-xs font-semibold text-gray-900 truncate">${prod.name}</div>
                            <div class="text-[11px] font-mono text-emerald-800 font-bold">${formatRupiah(prod.price)}</div>
                        </div>
                    </div>
                </button>
            `;
        }).join('');
    }

    function selectCategory(catId) {
        appState.selectedCategoryId = catId;
        appState.selectedProductIds = STORE_PRODUCTS.filter(p => p.categoryId === catId).map(p => p.id);
        renderCategoryList();
        renderProductList();
        updateValidationUI();
        renderPosterCanvas();
    }

    function toggleProduct(prodId) {
        appState.selectedCategoryId = null;
        const idx = appState.selectedProductIds.indexOf(prodId);
        if (idx >= 0) appState.selectedProductIds.splice(idx, 1);
        else appState.selectedProductIds.push(prodId);

        renderProductList();
        renderCategoryList();
        updateValidationUI();
        renderPosterCanvas();
    }

    function updateValidationUI() {
        const tpl = getActiveTemplate();
        const count = appState.selectedProductIds.length;
        const isOver = count > tpl.maxProducts;

        const badge = document.getElementById('selected-counter-badge');
        badge.textContent = `${count} / ${tpl.maxProducts} produk dipilih`;
        badge.className = isOver
            ? 'px-2 py-0.5 rounded-full text-[11px] font-semibold font-mono tabular-nums bg-red-50 text-red-700 border border-red-200'
            : 'px-2 py-0.5 rounded-full text-[11px] font-semibold font-mono tabular-nums bg-emerald-50 text-emerald-800 border border-emerald-200';

        const warnBanner = document.getElementById('capacity-warning-banner');
        const warnText = document.getElementById('capacity-warning-text');
        const switchBtn = document.getElementById('switch-larger-template-btn');

        if (isOver) {
            warnBanner.classList.remove('hidden');
            warnText.textContent = `Jumlah produk (${count}) melebihi kapasitas template ${tpl.name} (maks. ${tpl.maxProducts}).`;

            const nextTpl = getNextLargerTemplate(count);
            switchBtn.classList.toggle('hidden', !nextTpl);
            if (nextTpl) {
                switchBtn.textContent = `Pindah ke Template ${nextTpl.name} (Maks. ${nextTpl.maxProducts})`;
            }
        } else {
            warnBanner.classList.add('hidden');
        }

        document.getElementById('generate-poster-btn').disabled = isOver || appState.isGenerating;
    }

    // Draw Canvas WYSIWYG
    function drawRoundRect(ctx, x, y, w, h, r) {
        const radius = Math.min(r, w / 2, h / 2);
        ctx.beginPath();
        ctx.moveTo(x + radius, y);
        ctx.arcTo(x + w, y, x + w, y + h, radius);
        ctx.arcTo(x + w, y + h, x, y + h, radius);
        ctx.arcTo(x, y + h, x, y, radius);
        ctx.arcTo(x, y, x + w, y, radius);
        ctx.closePath();
    }

    function drawWrappedText(ctx, text, x, y, maxWidth, lineHeight, maxLines) {
        const words = String(text || '').trim().split(/\s+/);
        let line = '';
        let lines = [];
        for (let i = 0; i < words.length; i++) {
            const testLine = line ? line + ' ' + words[i] : words[i];
            if (ctx.measureText(testLine).width > maxWidth && line) {
                lines.push(line);
                line = words[i];
                if (lines.length === maxLines - 1) break;
            } else {
                line = testLine;
            }
        }
        if (line) lines.push(line);
        lines.slice(0, maxLines).forEach((l, idx) => {
            ctx.fillText(l, x, y + idx * lineHeight);
        });
        return lines.length * lineHeight;
    }

    const posterImageCache = new Map();

    function getCachedProductImage(url) {
        if (!url) return null;
        const cached = posterImageCache.get(url);
        if (cached) {
            return cached.status === 'loaded' ? cached.img : null;
        }

        const entry = { status: 'loading', img: new Image() };
        entry.img.crossOrigin = 'anonymous';
        entry.img.onload = () => {
            entry.status = 'loaded';
            renderPosterCanvas();
        };
        entry.img.onerror = () => {
            entry.status = 'error';
            renderPosterCanvas();
        };
        posterImageCache.set(url, entry);
        entry.img.src = url;
        return null;
    }

    function drawImageContain(ctx, img, boxX, boxY, boxW, boxH) {
        const imgRatio = img.naturalWidth / img.naturalHeight;
        const boxRatio = boxW / boxH;
        let drawW, drawH, drawX, drawY;

        if (imgRatio > boxRatio) {
            drawW = boxW;
            drawH = boxW / imgRatio;
            drawX = boxX;
            drawY = boxY + (boxH - drawH) / 2;
        } else {
            drawH = boxH;
            drawW = boxH * imgRatio;
            drawX = boxX + (boxW - drawW) / 2;
            drawY = boxY;
        }

        ctx.drawImage(img, drawX, drawY, drawW, drawH);
    }

    function drawProductPlaceholder(ctx, boxX, boxY, boxW, boxH) {
        const cx = boxX + boxW / 2;
        const cy = boxY + boxH / 2;
        const size = Math.min(boxW, boxH) * 0.34;
        ctx.save();
        ctx.strokeStyle = '#CBD5E1';
        ctx.lineWidth = 3;
        ctx.lineCap = 'round';
        ctx.lineJoin = 'round';
        ctx.beginPath();
        ctx.rect(cx - size * 0.55, cy - size * 0.45, size * 1.1, size * 0.9);
        ctx.moveTo(cx - size * 0.55, cy - size * 0.15);
        ctx.lineTo(cx + size * 0.55, cy - size * 0.15);
        ctx.stroke();
        ctx.restore();
    }

    function renderPosterCanvas() {
        const canvas = document.getElementById('poster-canvas');
        if (!canvas) return;
        const ctx = canvas.getContext('2d');
        const W = canvas.width;
        const H = canvas.height;
        const tpl = getActiveTemplate();
        const products = getSelectedProducts().slice(0, tpl.maxProducts);

        ctx.clearRect(0, 0, W, H);

        const background = ctx.createLinearGradient(0, 0, 0, H);
        background.addColorStop(0, '#F8F9FA');
        background.addColorStop(1, '#FFFFFF');
        ctx.fillStyle = background;
        ctx.fillRect(0, 0, W, H);

        // Badge
        ctx.textAlign = 'center';
        ctx.font = '700 24px sans-serif';
        const badgeW = ctx.measureText(POSTER_BADGE).width + 64;
        drawRoundRect(ctx, (W - badgeW) / 2, 76, badgeW, 50, 25);
        ctx.fillStyle = '#EBF3F0';
        ctx.fill();
        ctx.fillStyle = '#173628';
        ctx.fillText(POSTER_BADGE, W / 2, 110);

        // Judul
        ctx.fillStyle = '#173628';
        ctx.font = '800 54px sans-serif';
        const titleHeight = drawWrappedText(ctx, appState.promoTitle, W / 2, 196, W - 160, 66, 2);

        // Deskripsi
        ctx.fillStyle = '#6B7280';
        ctx.font = '500 26px sans-serif';
        drawWrappedText(ctx, appState.promoDesc, W / 2, 196 + titleHeight + 12, W - 180, 36, 2);

        // Grid produk: kolom/baris mengikuti template, ukuran kartu menyesuaikan
        const footerH = 110;
        const gridTop = 420;
        const marginX = 68;
        const cols = Math.min(tpl.cols, Math.max(1, products.length));
        const rows = Math.max(1, Math.ceil(products.length / cols));
        const gap = tpl.gap;
        const availableH = H - footerH - gridTop - 28;
        const cardW = (W - marginX * 2 - gap * (cols - 1)) / cols;
        const cardH = Math.floor((availableH - gap * (rows - 1)) / rows);

        const padY = 18;
        const priceFontSize = Math.max(24, Math.min(48, Math.round(cardW * 0.065)));
        const priceBoxH = Math.max(44, Math.round(priceFontSize * 1.5));
        const nameFontSize = Math.max(20, Math.min(40, Math.round(cardW * 0.06)));
        const nameLineHeight = Math.round(nameFontSize * 1.25);
        const nameSpaceH = nameLineHeight * 2 + 20;

        products.forEach((p, idx) => {
            const col = idx % cols;
            const row = Math.floor(idx / cols);
            const x = marginX + col * (cardW + gap);
            const y = gridTop + row * (cardH + gap);

            drawRoundRect(ctx, x, y, cardW, cardH, 20);
            ctx.fillStyle = '#FFFFFF';
            ctx.fill();
            ctx.strokeStyle = '#E5E7EB';
            ctx.lineWidth = 3;
            ctx.stroke();

            // Kotak Gambar Produk
            const padX = Math.max(16, Math.round(cardW * 0.05));
            const imgBoxX = x + padX;
            const imgBoxY = y + padY;
            const imgBoxW = cardW - padX * 2;
            const imgBoxH = Math.max(80, cardH - padY * 2 - nameSpaceH - priceBoxH);

            ctx.save();
            drawRoundRect(ctx, imgBoxX, imgBoxY, imgBoxW, imgBoxH, 14);
            ctx.fillStyle = '#F3F4F6';
            ctx.fill();
            ctx.clip();

            const img = getCachedProductImage(p.imageUrl);
            if (img) {
                drawImageContain(ctx, img, imgBoxX + 8, imgBoxY + 8, imgBoxW - 16, imgBoxH - 16);
            } else {
                drawProductPlaceholder(ctx, imgBoxX, imgBoxY, imgBoxW, imgBoxH);
            }
            ctx.restore();

            // Nama Produk
            const imgBottom = imgBoxY + imgBoxH;
            const nameY = imgBottom + Math.round((nameSpaceH - nameLineHeight * 2) / 2) + nameFontSize;
            ctx.textAlign = 'center';
            ctx.fillStyle = '#173628';
            ctx.font = `700 ${nameFontSize}px sans-serif`;
            drawWrappedText(ctx, p.name, x + cardW / 2, nameY, cardW - padX * 2, nameLineHeight, 2);

            // Harga Produk
            const priceY = y + cardH - priceBoxH - padY;
            drawRoundRect(ctx, x + padX, priceY, cardW - padX * 2, priceBoxH, 12);
            ctx.fillStyle = '#173628';
            ctx.fill();
            ctx.fillStyle = '#FFFFFF';
            ctx.font = `700 ${priceFontSize}px monospace`;
            ctx.fillText(formatRupiah(p.price), x + cardW / 2, priceY + priceBoxH / 2 + priceFontSize * 0.35);
        });

        // Footer
        ctx.fillStyle = '#173628';
        ctx.fillRect(0, H - footerH, W, footerH);
        ctx.textAlign = 'left';
        ctx.fillStyle = '#FFFFFF';
        ctx.font = '800 28px sans-serif';
        ctx.fillText(@js(strtoupper(config('app.name'))), 64, H - 56);
        ctx.fillStyle = '#C5DBD2';
        ctx.font = '500 20px sans-serif';
        ctx.fillText('Kebutuhan Pokok Terlengkap & Terpercaya', 64, H - 26);
    }

    document.addEventListener('DOMContentLoaded', () => {
        const posterCanvas = document.getElementById('poster-canvas');
        document.getElementById('poster-size-label').textContent = `A4 • ${posterCanvas.width} × ${posterCanvas.height} px`;

        document.querySelectorAll('.product-mode-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                const mode = btn.getAttribute('data-mode');
                appState.selectionMode = mode;
                document.querySelectorAll('.product-mode-btn').forEach(b => {
                    const active = b.getAttribute('data-mode') === mode;
                    b.className = active
                        ? 'product-mode-btn py-2 text-xs font-semibold rounded-lg bg-white text-[#173628] shadow-xs transition-all'
                        : 'product-mode-btn py-2 text-xs font-semibold rounded-lg text-gray-500 hover:text-gray-900 transition-all';
                });
                document.getElementById('individual-product-panel').classList.toggle('hidden', mode !== 'individual');
                document.getElementById('category-product-panel').classList.toggle('hidden', mode !== 'category');
            });
        });

        document.getElementById('promo-title-input').addEventListener('input', e => {
            appState.promoTitle = e.target.value;
            document.getElementById('title-char-count').textContent = `${e.target.value.length}/48`;
            renderPosterCanvas();
        });

        document.getElementById('promo-desc-input').addEventListener('input', e => {
            appState.promoDesc = e.target.value;
            document.getElementById('desc-char-count').textContent = `${e.target.value.length}/120`;
            renderPosterCanvas();
        });

        document.getElementById('switch-larger-template-btn').addEventListener('click', () => {
            const nextTpl = getNextLargerTemplate(appState.selectedProductIds.length);
            if (nextTpl) {
                selectTemplate(nextTpl.id);
            }
        });

        document.getElementById('generate-poster-btn').addEventListener('click', () => {
            const tpl = getActiveTemplate();
            const link = document.createElement('a');
            link.href = posterCanvas.toDataURL('image/png');
            link.download = `poster-a4-${tpl.id}-${Date.now()}.png`;
            link.click();
        });

        const productSearchInput = document.getElementById('product-search-input');
        const clearSearchBtn = document.getElementById('clear-search-btn');

        if (productSearchInput) {
            productSearchInput.addEventListener('input', e => {
                appState.searchQuery = e.target.value;
                if (clearSearchBtn) {
                    clearSearchBtn.classList.toggle('hidden', e.target.value.trim() === '');
                }
                renderProductList();
            });
        }

        if (clearSearchBtn && productSearchInput) {
            clearSearchBtn.addEventListener('click', () => {
                productSearchInput.value = '';
                appState.searchQuery = '';
                clearSearchBtn.classList.add('hidden');
                productSearchInput.focus();
                renderProductList();
            });
        }

        document.getElementById('reset-form-btn').addEventListener('click', () => {
            if (productSearchInput) {
                productSearchInput.value = '';
            }
            appState.searchQuery = '';
            if (clearSearchBtn) {
                clearSearchBtn.classList.add('hidden');
            }
            selectCategory(defaultCatId);
            selectTemplate(DEFAULT_TEMPLATE_ID);
        });

        renderTemplateGrid();
        renderCategoryList();
        renderProductList();
        updateValidationUI();
        renderPosterCanvas();
    });
</script>
