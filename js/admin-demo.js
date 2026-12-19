(function() {
    'use strict';
    const section = document.getElementById('flzibf-admin-demo');
    const status = document.getElementById('flzibf-demo-status');
    const notice = document.getElementById('flzibf-demo-notice');
    if (!section || !status || !notice) return;

    const translate = typeof t === 'function' ? t : (_app, text) => text;

    function setStatus(text) {
        status.textContent = text;
    }

    async function post(url) {
        const response = await fetch(window.OC.generateUrl(url), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'requesttoken': window.OC.requestToken },
            body: JSON.stringify({ confirmed: true })
        });
        const data = await response.json().catch(() => ({}));
        if (!response.ok) throw new Error(data.error || response.statusText);
        return data;
    }

    function wireAction(confirmId, buttonId, url, pendingText, successText, failureText, onSuccess) {
        const confirmBox = document.getElementById(confirmId);
        const button = document.getElementById(buttonId);
        if (!confirmBox || !button || !url) return;
        confirmBox.addEventListener('change', function() { button.disabled = !confirmBox.checked; });
        button.addEventListener('click', async function() {
            if (!confirmBox.checked || button.disabled) return;
            button.disabled = true;
            notice.hidden = false;
            notice.className = '';
            notice.textContent = pendingText;
            try {
                await post(url);
                notice.textContent = successText;
                confirmBox.checked = false;
                if (onSuccess) onSuccess();
            } catch (error) {
                notice.textContent = (error && error.message) || failureText;
                button.disabled = false;
            }
        });
    }

    wireAction(
        'flzibf-demo-confirm',
        'flzibf-demo-install',
        section.dataset.installUrl || '/apps/flzibf/api/admin/demo-pack/install',
        translate('flzibf', 'Demo-Pack wird installiert …'),
        translate('flzibf', 'Synthetische Demo-Fortbildungen, -Termine und -Anmeldungen wurden angelegt.'),
        translate('flzibf', 'Das Demo-Pack konnte nicht installiert werden.'),
        function() { setStatus(translate('flzibf', 'Demo-Pack ist aktiv.')); }
    );
    wireAction(
        'flzibf-demo-cleanup-confirm',
        'flzibf-demo-cleanup',
        section.dataset.cleanupUrl || '/apps/flzibf/api/admin/demo-pack/cleanup',
        translate('flzibf', 'Demo-Pack wird entfernt …'),
        translate('flzibf', 'Demo-Fortbildungen, -Anmeldungen und Demokonto wurden entfernt.'),
        translate('flzibf', 'Das Demo-Pack konnte nicht entfernt werden.'),
        function() { setStatus(translate('flzibf', 'Demo-Pack ist nicht aktiv.')); }
    );
}());
