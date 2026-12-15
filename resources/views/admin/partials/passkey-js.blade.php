<script>
window.gftPasskey = (function () {
    function b64uToBuf(s) { s = s.replace(/-/g, '+').replace(/_/g, '/'); while (s.length % 4) s += '='; var b = atob(s), a = new Uint8Array(b.length); for (var i = 0; i < b.length; i++) a[i] = b.charCodeAt(i); return a.buffer; }
    function bufToB64u(buf) { var b = '', a = new Uint8Array(buf); for (var i = 0; i < a.length; i++) b += String.fromCharCode(a[i]); return btoa(b).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, ''); }
    async function post(url, token, body) {
        var r = await fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token }, body: JSON.stringify(body || {}), credentials: 'same-origin' });
        var j = {}; try { j = await r.json(); } catch (e) {}
        if (!r.ok) throw new Error(j.message || 'Something went wrong (' + r.status + ').');
        return j;
    }
    return {
        async login(optionsUrl, loginUrl, token) {
            var o = await post(optionsUrl, token);
            o.publicKey.challenge = b64uToBuf(o.publicKey.challenge);
            (o.publicKey.allowCredentials || []).forEach(function (c) { c.id = b64uToBuf(c.id); });
            var cred;
            try { cred = await navigator.credentials.get(o); } catch (e) { throw new Error('Passkey sign-in was cancelled.'); }
            return post(loginUrl, token, { id: cred.id, clientDataJSON: bufToB64u(cred.response.clientDataJSON), authenticatorData: bufToB64u(cred.response.authenticatorData), signature: bufToB64u(cred.response.signature) });
        },
        async register(optionsUrl, storeUrl, token, name) {
            var o = await post(optionsUrl, token);
            o.publicKey.challenge = b64uToBuf(o.publicKey.challenge);
            o.publicKey.user.id = b64uToBuf(o.publicKey.user.id);
            (o.publicKey.excludeCredentials || []).forEach(function (c) { c.id = b64uToBuf(c.id); });
            var cred;
            try { cred = await navigator.credentials.create(o); } catch (e) { throw new Error('Adding the passkey was cancelled or this device does not support it.'); }
            return post(storeUrl, token, { name: name, clientDataJSON: bufToB64u(cred.response.clientDataJSON), attestationObject: bufToB64u(cred.response.attestationObject) });
        }
    };
})();
</script>
