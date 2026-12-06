import { requestPartial } from '../lib/http';
import { showToast } from '../lib/toast';

export function initKasirHistory() {
    const page = document.getElementById('kasir-history-page');
    if (!page) {
        return;
    }

    const searchForm = document.getElementById('history-search-form');
    const searchInput = document.getElementById('history-search-input');
    const searchClear = document.getElementById('history-search-clear');
    const resultsContainer = document.getElementById('history-results-container');
    const baseUrl = page.dataset.historyUrl || '/kasir/riwayat';
    const currentFilter = page.dataset.filter || 'all';

    let debounceTimer = null;
    let activeController = null;

    const buildSearchUrl = (pageNum = null) => {
        const params = new URLSearchParams();
        if (currentFilter !== 'all') {
            params.set('filter', currentFilter);
        }
        const search = (searchInput?.value || '').trim();
        if (search !== '') {
            params.set('search', search);
        }
        if (pageNum) {
            params.set('page', String(pageNum));
        }
        const query = params.toString();
        return query ? `${baseUrl}?${query}` : baseUrl;
    };

    const loadResults = async (targetUrl, { pushHistory = false } = {}) => {
        if (activeController) {
            activeController.abort();
        }
        activeController = new AbortController();

        if (resultsContainer) {
            resultsContainer.classList.add('opacity-60');
        }

        try {
            const { html } = await requestPartial(targetUrl, { signal: activeController.signal });
            if (resultsContainer) {
                resultsContainer.innerHTML = html;
            }
            if (pushHistory) {
                window.history.pushState({}, '', targetUrl);
            } else {
                window.history.replaceState({}, '', targetUrl);
            }
        } catch (error) {
            if (error.name !== 'AbortError') {
                showToast('error', error.message || 'Gagal memuat riwayat nota.');
            }
        } finally {
            if (resultsContainer) {
                resultsContainer.classList.remove('opacity-60');
            }
        }
    };

    if (searchForm) {
        searchForm.addEventListener('submit', (event) => {
            event.preventDefault();
            clearTimeout(debounceTimer);
            loadResults(buildSearchUrl());
        });
    }

    if (searchInput) {
        searchInput.addEventListener('input', () => {
            if (searchClear) {
                searchClear.classList.toggle('hidden', searchInput.value.trim() === '');
            }
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => {
                loadResults(buildSearchUrl());
            }, 250);
        });
    }

    if (searchClear) {
        searchClear.addEventListener('click', (event) => {
            event.preventDefault();
            clearTimeout(debounceTimer);
            if (searchInput) {
                searchInput.value = '';
                searchInput.focus();
            }
            searchClear.classList.add('hidden');
            loadResults(buildSearchUrl());
        });
    }

    if (resultsContainer) {
        resultsContainer.addEventListener('click', (event) => {
            const link = event.target.closest('#history-pagination-wrap a');
            if (!link) {
                return;
            }
            event.preventDefault();
            loadResults(link.href, { pushHistory: true });
        });
    }

    window.addEventListener('popstate', () => {
        const params = new URLSearchParams(window.location.search);
        if (searchInput) {
            searchInput.value = params.get('search') || '';
        }
        if (searchClear) {
            searchClear.classList.toggle('hidden', !(searchInput?.value || '').trim());
        }
        loadResults(window.location.href, { pushHistory: false });
    });
}
