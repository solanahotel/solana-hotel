{{--
    Shared Phantom wallet-connect (markup + logic).
    The frozen original index.blade.php keeps its own inline copy as the fallback;
    this partial is the canonical flow used by the new landing. Same routes, same IDs.
--}}
<div class="sh-wallet">
    <div id="wallet-status" class="sh-wallet-status hidden"></div>

    <button id="connect-wallet" type="button" class="sh-cta sh-cta--wallet">
        <img src="https://phantom.app/img/phantom-icon-purple.svg" onerror="this.style.display='none'" class="sh-cta-ico" alt="">
        <span id="connect-wallet-label">Connect Wallet</span>
    </button>

    <div id="username-step" class="sh-username hidden">
        <p class="sh-username-hint">Welcome! Pick a username for your new account — it'll be tied to your wallet.</p>
        <input id="wallet-username" type="text" maxlength="25" placeholder="Choose a username" class="sh-username-input">
        <div id="username-error" class="sh-username-error hidden"></div>
        <button id="create-account" type="button" class="sh-cta sh-cta--go">Create account &amp; enter</button>
    </div>

    <p class="sh-wallet-foot">
        <form method="POST" action="{{ route('guest.login') }}" class="sh-guest-form">
            @csrf
            <button type="submit" class="sh-guest-link">Log in as guest</button>
        </form>
    </p>
</div>

<script>
(function () {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    const connectBtn = document.getElementById('connect-wallet');
    const connectLabel = document.getElementById('connect-wallet-label');
    const statusEl = document.getElementById('wallet-status');
    const usernameStep = document.getElementById('username-step');
    const usernameInput = document.getElementById('wallet-username');
    const usernameError = document.getElementById('username-error');
    const createBtn = document.getElementById('create-account');

    if (!connectBtn) return;

    let publicKey = null;
    let signatureB64 = null;

    function getProvider() {
        if (window.phantom?.solana?.isPhantom) return window.phantom.solana;
        if (window.solana?.isPhantom) return window.solana;
        return null;
    }

    function setStatus(msg, isError) {
        statusEl.textContent = msg;
        statusEl.classList.remove('hidden');
        statusEl.classList.toggle('is-error', !!isError);
    }

    async function post(url, body) {
        const res = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify(body),
        });
        const data = await res.json().catch(() => ({}));
        return { ok: res.ok, status: res.status, data };
    }

    function toBase64(bytes) {
        let bin = '';
        const arr = new Uint8Array(bytes);
        for (let i = 0; i < arr.length; i++) bin += String.fromCharCode(arr[i]);
        return btoa(bin);
    }

    async function connectAndSign() {
        const provider = getProvider();
        if (!provider) {
            setStatus('Phantom wallet not found. Install it from phantom.app and refresh.', true);
            window.open('https://phantom.app/', '_blank');
            return false;
        }

        const resp = await provider.connect();
        publicKey = resp.publicKey.toString();
        setStatus('Wallet connected. Requesting signature…', false);

        const challenge = await post('{{ route('wallet.challenge') }}', { public_key: publicKey });
        if (!challenge.ok) { setStatus(challenge.data.message || 'Could not start login.', true); return false; }

        const encoded = new TextEncoder().encode(challenge.data.message);
        const signed = await provider.signMessage(encoded, 'utf8');
        signatureB64 = toBase64(signed.signature);
        return true;
    }

    connectBtn.addEventListener('click', async () => {
        connectBtn.disabled = true;
        connectLabel.textContent = 'Connecting…';
        try {
            if (!(await connectAndSign())) { return; }

            setStatus('Verifying…', false);
            const auth = await post('{{ route('wallet.authenticate') }}', { public_key: publicKey, signature: signatureB64 });

            if (auth.ok && auth.data.status === 'authenticated') {
                setStatus('Welcome back! Entering…', false);
                window.location = auth.data.redirect;
                return;
            }
            if (auth.ok && auth.data.status === 'register') {
                setStatus('New wallet detected.', false);
                connectBtn.classList.add('hidden');
                usernameStep.classList.remove('hidden');
                usernameInput.focus();
                return;
            }
            setStatus(auth.data.message || 'Login failed.', true);
        } catch (e) {
            setStatus((e && e.message) ? e.message : 'Wallet connection was cancelled.', true);
        } finally {
            connectBtn.disabled = false;
            connectLabel.textContent = 'Connect Wallet';
        }
    });

    createBtn.addEventListener('click', async () => {
        usernameError.classList.add('hidden');
        const username = usernameInput.value.trim();
        if (username.length < 3) {
            usernameError.textContent = 'Username must be at least 3 characters.';
            usernameError.classList.remove('hidden');
            return;
        }
        createBtn.disabled = true;
        const reg = await post('{{ route('wallet.register') }}', {
            public_key: publicKey, signature: signatureB64, username: username,
        });
        if (reg.ok && reg.data.status === 'authenticated') {
            setStatus('Account created! Entering…', false);
            window.location = reg.data.redirect;
            return;
        }
        const msg = reg.data?.errors?.username?.[0] || reg.data?.message || 'Could not create account.';
        usernameError.textContent = msg;
        usernameError.classList.remove('hidden');
        createBtn.disabled = false;
    });
})();
</script>
