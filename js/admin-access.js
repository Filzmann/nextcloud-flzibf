(function() {
    'use strict';

    const shared = window.OCA.Flzibf?.Shared?.ui;
    const translate = typeof t === 'function' ? t : (_app, text, params) => Object.entries(params || {}).reduce((acc, [k, v]) => acc.split('{' + k + '}').join(String(v)), text)
    if (!shared?.AdminAccessOverlay) return;

    const request = async (path, options = {}) => {
        const headers = options.headers || {};
        if (options.method && options.method !== 'GET') headers.requesttoken = OC.requestToken;
        const response = await fetch(OC.generateUrl('/apps/flzibf' + path), { credentials: 'same-origin', ...options, headers });
        const payload = await response.json();
        if (!response.ok) throw new Error(payload.message || translate('flzibf', 'Anfrage fehlgeschlagen.'));
        return payload;
    };

    new shared.AdminAccessOverlay({
        overlayId: 'flz-ibf-admin-access-overlay',
        triggerId: 'bq-admin-grant-warning',
        closeId: 'flz-ibf-admin-access-overlay-close',
        formId: 'flz-ibf-full-access-form',
        historyId: 'flz-ibf-full-access-history',
        statusId: 'flz-ibf-full-access-status',
        api: {
            getState: () => request('/api/admin/full-access'),
            activate: (targetUid, durationMinutes) => request('/api/admin/full-access', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ targetUid, durationMinutes }),
            }),
            revoke: (targetUid) => request('/api/admin/full-access/' + encodeURIComponent(targetUid), { method: 'DELETE' }),
        },
    });
}());
