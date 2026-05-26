import { auth } from './firebase-config';

/**
 * Get CSRF token from the meta tag in main.blade.php
 */
function getCsrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') : '';
}

/**
 * Get the current Firebase ID token (fresh, auto-refreshed)
 * Returns null if no user is logged in.
 */
async function getFirebaseToken() {
    const user = auth.currentUser;
    if (!user) return null;
    try {
        return await user.getIdToken(/* forceRefresh */ false);
    } catch (e) {
        console.error('Firebase token error:', e);
        return null;
    }
}

/**
 * Build headers for every request: JSON + CSRF + Firebase token if available
 */
async function buildHeaders(extra = {}) {
    const headers = {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': getCsrfToken(),
        'X-Requested-With': 'XMLHttpRequest',
        ...extra,
    };

    const fbToken = await getFirebaseToken();
    if (fbToken) {
        headers['Authorization'] = `Bearer ${fbToken}`;
    }

    return headers;
}

/**
 * Core request function. Handles errors uniformly.
 */
async function request(method, url, data = null, extraHeaders = {}) {
    const headers = await buildHeaders(extraHeaders);

    const options = {
        method,
        headers,
        credentials: 'same-origin',
    };

    if (data !== null && method !== 'GET') {
        options.body = JSON.stringify(data);
    }

    try {
        const response = await fetch(url, options);

        // Try parsing JSON, but handle empty responses gracefully
        let payload = null;
        const text = await response.text();
        if (text) {
            try { payload = JSON.parse(text); } catch { payload = text; }
        }

        if (!response.ok) {
            return {
                ok: false,
                status: response.status,
                data: payload,
                error: payload?.message || `Request failed with status ${response.status}`,
            };
        }

        return { ok: true, status: response.status, data: payload };
    } catch (err) {
        console.error(`${method} ${url} failed:`, err);
        return { ok: false, status: 0, data: null, error: err.message };
    }
}

// ===== Public API =====
export const http = {
    get:    (url, headers = {})       => request('GET', url, null, headers),
    post:   (url, data, headers = {}) => request('POST', url, data, headers),
    put:    (url, data, headers = {}) => request('PUT', url, data, headers),
    patch:  (url, data, headers = {}) => request('PATCH', url, data, headers),
    delete: (url, headers = {})       => request('DELETE', url, null, headers),
};

// Expose globally so Blade inline scripts can use it as `window.http`
window.http = http;

// ===== Global UI helpers =====

/**
 * Show a Bootstrap toast notification
 */
window.notify = function (message, type = 'success') {
    const container = document.getElementById('toast-container');
    if (!container) {
        console.log(`[${type}]`, message);
        return;
    }

    const toast = document.createElement('div');
    toast.className = `toast align-items-center text-bg-${type} border-0`;
    toast.setAttribute('role', 'alert');
    toast.innerHTML = `
        <div class="d-flex">
            <div class="toast-body">${message}</div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    `;
    container.appendChild(toast);

    const bsToast = new bootstrap.Toast(toast, { delay: 4000 });
    bsToast.show();
    toast.addEventListener('hidden.bs.toast', () => toast.remove());
};