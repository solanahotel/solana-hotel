<x-app-layout>
    @push('title', __('Daily Wheel'))

    <div class="col-span-12 md:col-span-6 md:col-start-4 bg-gray-900/50 rounded-xl py-8 px-8 text-white text-center">
        <h2 class="text-2xl font-semibold">🎡 Daily Wheel</h2>
        <p class="text-sm text-gray-400 mt-1">One free spin every day. Members get better odds.</p>

        <div id="wheel-result" class="my-6 min-h-[48px] flex items-center justify-center text-lg"></div>

        <button id="spin-btn"
                class="py-3 px-8 text-white bg-yellow-500 border-2 border-yellow-300 rounded-md font-semibold transition hover:scale-[102%] disabled:opacity-50 disabled:cursor-not-allowed"
                @if($spunToday) disabled @endif>
            {{ $spunToday ? 'Already spun today — come back tomorrow' : 'SPIN' }}
        </button>

        <div class="mt-6 text-xs text-gray-500 text-left max-w-sm mx-auto">
            <p class="font-semibold mb-1">Possible rewards:</p>
            <ul class="space-y-0.5">
                @foreach($rewards as $r)
                    <li>• {{ $r['kind'] === 'box' ? 'Rare Item Box' : $r['value'].' Credits' }}
                        <span class="text-gray-600">({{ $r['regular'] }}% / {{ $r['member'] }}% member)</span></li>
                @endforeach
            </ul>
        </div>
    </div>

    <script>
    (function () {
        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        const btn = document.getElementById('spin-btn');
        const result = document.getElementById('wheel-result');
        if (!btn) return;

        btn.addEventListener('click', async () => {
            btn.disabled = true;
            result.textContent = 'Spinning…';
            try {
                const res = await fetch('{{ route('wheel.spin') }}', {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
                });
                const data = await res.json();
                result.textContent = data.message || (res.ok ? 'Done!' : 'Something went wrong.');
                if (res.ok) {
                    btn.textContent = 'Come back tomorrow';
                } else {
                    btn.disabled = (res.status === 429); // already spun
                    if (res.status !== 429) btn.textContent = 'SPIN';
                }
            } catch (e) {
                result.textContent = 'Network error — try again.';
                btn.disabled = false;
            }
        });
    })();
    </script>
</x-app-layout>
