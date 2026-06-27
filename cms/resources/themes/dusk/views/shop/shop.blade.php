<x-app-layout>
    @push('title', __('Shop'))

    <div class="col-span-12 grid grid-cols-12 gap-4">
        <div class="col-span-12 md:col-span-3">
            <x-page-header>
                Categories
            </x-page-header>

            <div class="mt-3 space-y-2">
                <a href="{{ route('shop.index') }}"
                   class="w-full flex items-center gap-4 rounded-lg overflow-hidden bg-[#2b303c] p-4 shadow-sm text-gray-100 transition-all hover:scale-[101%]">
                    <img class="max-h-[50px] max-w-[50px]" src="{{ asset('/assets/images/help-icons/sc.png') }}" alt="">

                    {{ __('Solana Club') }}
                </a>

                @foreach($categories as $category)
                    <a href="{{ route('shop.index', $category->slug) }}"
                       class="w-full flex items-center gap-4 rounded-lg overflow-hidden bg-[#2b303c] p-4 shadow-sm text-gray-100 transition-all hover:scale-[101%]">
                        <img class="max-h-[50px] max-w-[50px]" src="{{ $category->icon }}" alt="">

                        {{ $category->name }}
                    </a>
                @endforeach
            </div>
        </div>

        <div class="col-span-12 md:col-span-9 space-y-3">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                {{-- Solana Club variants — purchased with real SOL via the same /club flow the in-client SC Center uses. --}}
                @foreach ($clubPlans as $key => $plan)
                    <x-content.shop-card iconUrl="{{ $scIcon }}" color="#21242e">
                        <x-slot:title>
                            <div class="flex justify-between w-full">
                                <p>{{ __('Solana Club') }} &middot; {{ $plan['months'] }} {{ $plan['months'] == 1 ? __('Month') : __('Months') }}</p>

                                <span class="font-bold">${{ $plan['usd'] }}</span>
                            </div>
                        </x-slot:title>

                        <div class="flex flex-col items-center w-full dark:text-white">
                            <div class="text-gray-100 mt-1 text-center text-sm">
                                {{ $plan['months'] }} {{ $plan['months'] == 1 ? __('month') : __('months') }}
                                ({{ $plan['days'] }} {{ __('days') }}) {{ __('of Solana Club membership.') }}<br>
                                {{ __('Paid in SOL at the live rate, straight from your wallet.') }}
                            </div>
                        </div>

                        <div class="pt-4 mt-auto">
                            <a href="{{ route('club.page') }}?token={{ $clubToken }}&plan={{ $key }}"
                               onclick="event.preventDefault(); window.open(this.href, 'solanaclub', 'width=600,height=820,menubar=no,toolbar=no,location=no');"
                               class="sc-solana-btn block w-full text-center rounded text-white p-2 border-2 transition ease-in-out duration-150 font-semibold cursor-pointer">
                                {{ __('Buy with Solana') }}
                            </a>
                        </div>
                    </x-content.shop-card>
                @endforeach

                {{-- Any other shop packages (e.g. Badges / Rares). --}}
                @foreach ($articles as $article)
                    <x-shop.packages :article="$article"/>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Solana Hotel: same lilac purple as the landing "Connect Wallet" button (--lilac / --lilac-deep). --}}
    <style>
        .sc-solana-btn { background-color: #AB9FF2; border-color: #8a78e0; }
        .sc-solana-btn:hover { background-color: #8a78e0; }
    </style>

    @push('javascript')
        <script type="module">
            tippy('.user-badge');
        </script>
    @endpush
</x-app-layout>
