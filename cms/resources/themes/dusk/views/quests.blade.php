<x-app-layout>
    @push('title', __('Daily Tasks'))

    <div class="col-span-12 md:col-span-8 md:col-start-3 bg-gray-900/50 rounded-xl py-8 px-8 text-white">
        <h2 class="text-2xl font-semibold text-center">📋 Daily Tasks</h2>
        <p class="text-sm text-gray-400 mt-1 text-center">Complete tasks for Credits. Resets every day.</p>

        <div class="mt-6 space-y-3">
            @foreach($tasks as $task)
                <div class="flex items-center justify-between bg-gray-800/60 rounded-lg px-4 py-3" data-task="{{ $task['key'] }}">
                    <div class="flex items-center gap-3">
                        <span class="text-xl">{{ $task['claimed'] ? '✅' : ($task['completed'] ? '🎁' : '⬜') }}</span>
                        <div>
                            <p class="font-medium">{{ $task['label'] }}</p>
                            <p class="text-xs text-gray-400">+{{ $task['reward'] }} Credits</p>
                        </div>
                    </div>
                    <button
                        class="claim-btn py-2 px-5 rounded-md text-sm font-semibold transition disabled:opacity-40 disabled:cursor-not-allowed
                               {{ $task['completed'] && ! $task['claimed'] ? 'bg-green-500 hover:scale-[102%]' : 'bg-gray-600' }}"
                        data-key="{{ $task['key'] }}"
                        @if($task['claimed'] || ! $task['completed']) disabled @endif>
                        {{ $task['claimed'] ? 'Claimed' : ($task['completed'] ? 'Claim' : 'Locked') }}
                    </button>
                </div>
            @endforeach
        </div>

        <p id="quests-result" class="mt-5 text-center text-sm min-h-[20px]"></p>
    </div>

    <script>
    (function () {
        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        const result = document.getElementById('quests-result');

        document.querySelectorAll('.claim-btn').forEach(btn => {
            btn.addEventListener('click', async () => {
                if (btn.disabled) return;
                btn.disabled = true;
                try {
                    const res = await fetch('{{ route('quests.claim') }}', {
                        method: 'POST',
                        headers: { 'Accept': 'application/json', 'Content-Type': 'application/json',
                                   'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
                        body: JSON.stringify({ key: btn.dataset.key }),
                    });
                    const data = await res.json();
                    result.textContent = data.message || 'Done.';
                    if (res.ok) {
                        btn.textContent = 'Claimed';
                        btn.classList.remove('bg-green-500', 'hover:scale-[102%]');
                        btn.classList.add('bg-gray-600');
                        const row = btn.closest('[data-task]');
                        if (row) row.querySelector('span').textContent = '✅';
                    } else {
                        btn.disabled = true;
                    }
                } catch (e) {
                    result.textContent = 'Network error — try again.';
                    btn.disabled = false;
                }
            });
        });
    })();
    </script>
</x-app-layout>
