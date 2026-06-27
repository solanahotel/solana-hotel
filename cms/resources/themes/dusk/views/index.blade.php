<x-app-layout>
    @push('title', __('Welcome to the best hotel on the web!'))

    {{-- Phantom Wallet login --}}
    <div class="col-span-12 md:col-span-6 min-h-[250px] bg-gray-900/50 rounded-xl flex flex-col py-6 px-8 text-white">
        <h2 class="text-2xl">Connect Wallet</h2>
        <p class="text-sm text-gray-400 mt-1">Log in to {{ setting('hotel_name') }} by connecting your Phantom wallet.</p>

        <div id="wallet-status" class="mt-3 text-sm hidden"></div>

        {{-- Connect button --}}
        <button id="connect-wallet"
                class="mt-4 flex items-center justify-center gap-x-2 py-3 px-4 text-white bg-[#ab9ff2] hover:bg-[#9d8cf0] border-2 border-[#8a78e0] rounded-md font-semibold transition duration-300 ease-in-out hover:scale-[101%] disabled:opacity-60 disabled:cursor-not-allowed">
            <img src="https://phantom.app/img/phantom-icon-purple.svg" onerror="this.style.display='none'" class="h-5 w-5" alt="">
            <span id="connect-wallet-label">Connect Phantom Wallet</span>
        </button>

        {{-- Username step (shown for first-time wallets) --}}
        <div id="username-step" class="mt-4 hidden">
            <p class="text-sm text-gray-300">Welcome! Pick a username for your new account — it'll be tied to your wallet.</p>
            <input id="wallet-username" type="text" maxlength="25" placeholder="Choose a username"
                   class="relative py-2 rounded-md mt-3 text-black w-full">
            <div id="username-error" class="mt-2 text-sm text-red-400 hidden"></div>
            <button id="create-account"
                    class="mt-3 py-2 px-4 text-white bg-yellow-500 border-2 border-yellow-300 w-full rounded-md transition duration-300 ease-in-out hover:scale-[101%]">
                Create account &amp; enter
            </button>
        </div>

        <div class="mt-auto pt-4 text-xs text-gray-500">
            Don't have Phantom? <a href="https://phantom.app/" target="_blank" rel="noopener" class="underline">Get it here</a>.
            &middot; <a href="{{ route('staff.login') }}" class="underline">Staff login</a>
        </div>
    </div>

    {{-- Articles --}}
    <div class="col-span-12 md:col-span-6 h-[250px]">
        <div class="swiper h-[250px] rounded-md">
            <div class="swiper-pagination"></div>
            <div class="swiper-button-prev"></div>
            <div class="swiper-button-next"></div>
            <div class="swiper-wrapper" style="z-index: 14;">
                @foreach($articles as $article)
                    <x-article-card :article="$article" />
                @endforeach
            </div>
        </div>
    </div>

    <div class="col-span-12 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        @foreach($photos as $photo)
            <a href="{{ $photo->url }}" data-fancybox="gallery" class="cursor-pointer relative transition duration-300 ease-in-out hover:scale-[102%]">
                <div class="photo-overlay"></div>
                <img class="h-[250px] w-full object-cover object-center rounded-md custom-shadow" src="{{ $photo->url }}" alt="">
                <div class="absolute right-2 bottom-2 bg-black/70 p-2 rounded-md text-white flex gap-x-2 z-[5]">
                    <img class="self-center" src="{{ asset('/assets/images/dusk/author_camera_icon.png') }}" alt="">
                    <small>{{ $photo->user->username }}</small>
                </div>
            </a>
        @endforeach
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

        let publicKey = null;
        let signatureB64 = null;

        function getProvider() {
            if (window.phantom?.solana?.isPhantom) return window.phantom.solana;
            if (window.solana?.isPhantom) return window.solana;
            return null;
        }

        function setStatus(msg, isError) {
            statusEl.textContent = msg;
            statusEl.classList.remove('hidden', 'text-red-400', 'text-gray-300');
            statusEl.classList.add(isError ? 'text-red-400' : 'text-gray-300');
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
                connectLabel.textContent = 'Connect Phantom Wallet';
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
</x-app-layout>
