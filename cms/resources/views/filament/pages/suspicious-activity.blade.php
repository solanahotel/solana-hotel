<x-filament-panels::page>

    {{-- ── Daily Economy Snapshot ────────────────────────────────────────── --}}
    <div class="mb-6 rounded-xl bg-gray-800 border border-gray-700 p-5">
        <h2 class="text-lg font-semibold text-gray-100 mb-3">Economy Today ({{ $today }})</h2>
        @if ($todayStats)
            <div class="grid grid-cols-2 sm:grid-cols-5 gap-4">
                @foreach ([
                    'Total Supply'   => number_format($todayStats->total_supply),
                    'Minted Today'   => '+'.number_format($todayStats->minted_today),
                    'Burned Today'   => '-'.number_format($todayStats->burned_today),
                    'Net Change'     => ($todayStats->net_change >= 0 ? '+' : '').number_format($todayStats->net_change),
                    'Active Players' => number_format($todayStats->active_players),
                ] as $label => $value)
                    <div class="rounded-lg bg-gray-700/60 p-3 text-center">
                        <div class="text-xs text-gray-400">{{ $label }}</div>
                        <div class="text-xl font-bold text-white mt-1">{{ $value }}</div>
                    </div>
                @endforeach
            </div>
        @else
            <p class="text-gray-400 text-sm">No snapshot yet for today. Run <code class="text-yellow-400">php artisan economy:snapshot</code> to generate one.</p>
        @endif
    </div>

    {{-- ── Top Earners Today ──────────────────────────────────────────────── --}}
    <div class="mb-6 rounded-xl bg-gray-800 border border-gray-700 p-5">
        <h2 class="text-lg font-semibold text-gray-100 mb-3">Top Credit Earners Today</h2>
        @if ($topEarners->isEmpty())
            <p class="text-gray-400 text-sm">No data yet today.</p>
        @else
            <table class="w-full text-sm text-left text-gray-300">
                <thead class="text-xs text-gray-400 uppercase border-b border-gray-700">
                    <tr>
                        <th class="py-2 pr-4">#</th>
                        <th class="py-2 pr-4">Username</th>
                        <th class="py-2 pr-4">Credits Earned</th>
                        <th class="py-2">Transactions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($topEarners as $i => $row)
                        <tr class="border-b border-gray-700/40 hover:bg-gray-700/30">
                            <td class="py-2 pr-4 text-gray-500">{{ $i + 1 }}</td>
                            <td class="py-2 pr-4 font-medium text-white">{{ $row->username }}</td>
                            <td class="py-2 pr-4 text-emerald-400 font-semibold">{{ number_format($row->total_earned) }}</td>
                            <td class="py-2 text-gray-400">{{ $row->tx_count }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    {{-- ── Multi-IP Accounts ──────────────────────────────────────────────── --}}
    <div class="mb-6 rounded-xl bg-gray-800 border border-gray-700 p-5">
        <h2 class="text-lg font-semibold text-gray-100 mb-1">Multi-IP Accounts (Last 7 Days)</h2>
        <p class="text-xs text-gray-400 mb-3">Users who listed items from more than one IP address.</p>
        @if ($multiIp->isEmpty())
            <p class="text-gray-400 text-sm">None detected.</p>
        @else
            <table class="w-full text-sm text-left text-gray-300">
                <thead class="text-xs text-gray-400 uppercase border-b border-gray-700">
                    <tr>
                        <th class="py-2 pr-4">Username</th>
                        <th class="py-2 pr-4">Distinct IPs</th>
                        <th class="py-2">Transactions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($multiIp as $row)
                        <tr class="border-b border-gray-700/40 hover:bg-gray-700/30">
                            <td class="py-2 pr-4 font-medium text-white">{{ $row->username }}</td>
                            <td class="py-2 pr-4 text-yellow-400 font-semibold">{{ $row->ip_count }}</td>
                            <td class="py-2 text-gray-400">{{ $row->tx_count }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    {{-- ── New Account Farmers ────────────────────────────────────────────── --}}
    <div class="mb-6 rounded-xl bg-gray-800 border border-gray-700 p-5">
        <h2 class="text-lg font-semibold text-gray-100 mb-1">New-Account Farmers (>500cr in first 7 days)</h2>
        <p class="text-xs text-gray-400 mb-3">Accounts registered within the last 7 days that have earned large amounts.</p>
        @if ($newAccFarmers->isEmpty())
            <p class="text-gray-400 text-sm">None detected.</p>
        @else
            <table class="w-full text-sm text-left text-gray-300">
                <thead class="text-xs text-gray-400 uppercase border-b border-gray-700">
                    <tr>
                        <th class="py-2 pr-4">Username</th>
                        <th class="py-2 pr-4">Registered</th>
                        <th class="py-2">Total Earned</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($newAccFarmers as $row)
                        <tr class="border-b border-gray-700/40 hover:bg-gray-700/30">
                            <td class="py-2 pr-4 font-medium text-white">{{ $row->username }}</td>
                            <td class="py-2 pr-4 text-gray-400">{{ $row->account_created }}</td>
                            <td class="py-2 text-orange-400 font-semibold">{{ number_format($row->total_earned) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    {{-- ── Circular Credit Flows ──────────────────────────────────────────── --}}
    <div class="mb-6 rounded-xl bg-gray-800 border border-gray-700 p-5">
        <h2 class="text-lg font-semibold text-gray-100 mb-1">Potential Circular Credit Flows (Last 7 Days)</h2>
        <p class="text-xs text-gray-400 mb-3">User A sold to B <em>and</em> B sold to A — possible wash-trading to move credits.</p>
        @if ($circularTrades->isEmpty())
            <p class="text-gray-400 text-sm">None detected.</p>
        @else
            <table class="w-full text-sm text-left text-gray-300">
                <thead class="text-xs text-gray-400 uppercase border-b border-gray-700">
                    <tr>
                        <th class="py-2 pr-4">Pair</th>
                        <th class="py-2 pr-4">Round Trips</th>
                        <th class="py-2">Total Credits</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($circularTrades as $row)
                        <tr class="border-b border-gray-700/40 hover:bg-gray-700/30">
                            <td class="py-2 pr-4 font-medium text-white">
                                {{ $row->seller }} <span class="text-gray-500">↔</span> {{ $row->buyer }}
                            </td>
                            <td class="py-2 pr-4 text-red-400 font-semibold">{{ $row->round_trips }}</td>
                            <td class="py-2 text-red-300">{{ number_format($row->total_credits) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

</x-filament-panels::page>
