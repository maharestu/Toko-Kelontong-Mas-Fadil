export function getCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

export async function requestJson(url, { method = 'POST', body = null, signal = null } = {}) {
    const headers = {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': getCsrfToken(),
    };

    const options = {
        method,
        headers,
        credentials: 'same-origin',
        signal,
    };

    if (body instanceof FormData) {
        options.body = body;
    } else if (body !== null) {
        headers['Content-Type'] = 'application/json';
        options.body = JSON.stringify(body);
    }

    const response = await fetch(url, options);

    if (response.status === 419) {
        const err = new Error('Sesi berakhir. Memuat ulang halaman...');
        err.status = 419;
        setTimeout(() => window.location.reload(), 600);
        throw err;
    }

    if (response.status === 401) {
        window.location.assign('/login');
        const err = new Error('Silakan login kembali.');
        err.status = 401;
        throw err;
    }

    const contentType = response.headers.get('content-type') || '';
    const data = contentType.includes('application/json')
        ? await response.json().catch(() => ({}))
        : {};

    if (!response.ok) {
        const firstValidationError = data?.errors
            ? Object.values(data.errors).flat()[0]
            : null;
        const message = firstValidationError || data?.message || 'Terjadi kesalahan saat memproses permintaan.';
        const err = new Error(message);
        err.status = response.status;
        err.errors = data?.errors || {};
        err.data = data;
        throw err;
    }

    return data;
}

export async function requestPartial(url, { signal = null } = {}) {
    const response = await fetch(url, {
        method: 'GET',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'X-Partial-Content': '1',
        },
        credentials: 'same-origin',
        signal,
    });

    if (response.status === 401 || response.redirected && response.url.includes('/login')) {
        window.location.assign('/login');
        throw new Error('Silakan login kembali.');
    }

    if (!response.ok) {
        throw new Error('Gagal memuat data terbaru.');
    }

    return {
        html: await response.text(),
        url: response.url,
    };
}
