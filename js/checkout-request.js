(function () {
    window.checkoutRequest = function (scope, payload) {
        const key = 'checkout-request:' + scope;
        const fingerprint = JSON.stringify(payload);
        let saved = null;
        try { saved = JSON.parse(sessionStorage.getItem(key) || 'null'); } catch (error) { /* Replace invalid state. */ }
        if (!saved || saved.fingerprint !== fingerprint) {
            const bytes = new Uint8Array(16);
            window.crypto.getRandomValues(bytes);
            saved = { id: Array.from(bytes, value => value.toString(16).padStart(2, '0')).join(''), fingerprint: fingerprint };
            sessionStorage.setItem(key, JSON.stringify(saved));
        }
        return saved.id;
    };
    window.clearCheckoutRequest = function (scope) {
        sessionStorage.removeItem('checkout-request:' + scope);
    };
})();
