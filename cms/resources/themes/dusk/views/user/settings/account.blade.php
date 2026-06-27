<x-app-layout>
    @push('title', __('Account settings'))

    <div class="col-span-12 flex flex-col gap-y-3 md:col-span-3">
        <x-user.settings.settings-navigation />
    </div>

    <div class="col-span-12 flex flex-col gap-y-3 md:col-span-9">
        <x-content.content-card icon="hotel-icon">
            <x-slot:title>
                {{ __('Account settings') }}
            </x-slot:title>

            <x-slot:under-title>
                {{ __('Manage your account settings') }}
            </x-slot:under-title>

            <form action="{{ route('settings.account.update') }}" method="POST" class="flex flex-col gap-y-4">
                @method('PUT')
                @csrf

                {{-- Wallet (read-only): the user's real Solana wallet address with its original casing and
                     without the @phantom.wallet suffix. Display-only (no name) so it is never submitted,
                     and the server ignores it regardless — it cannot be changed. --}}
                <div class="flex flex-col gap-y-1">
                    <x-form.label for="wallet">
                        {{ __('Wallet') }}

                        <x-slot:info>
                            {{ __('Your Solana wallet.') }}
                        </x-slot:info>
                    </x-form.label>

                    <input
                        class="focus:ring-0 border-2 border-gray-700 rounded bg-[#21242e] w-full text-gray-200 cursor-not-allowed select-all"
                        id="wallet" type="text" value="{{ $user->wallet_address }}" readonly>
                </div>

                {{-- Username (read-only). Display-only (no name); not submitted and not changeable. --}}
                <div class="flex flex-col gap-y-1">
                    <x-form.label for="username">
                        {{ __('Username') }}

                        <x-slot:info>
                            {{ __('Your username.') }}
                        </x-slot:info>
                    </x-form.label>

                    <input
                        class="focus:ring-0 border-2 border-gray-700 rounded bg-[#21242e] w-full text-gray-200 cursor-not-allowed select-all"
                        id="username" type="text" value="{{ $user->username }}" readonly>
                </div>

                <div class="flex flex-col gap-y-1">
                    <x-form.label for="motto">
                        {{ __('Motto') }}

                        <x-slot:info>
                            {{ __('Spice up your profile with a nice motto') }}
                        </x-slot:info>
                    </x-form.label>

                    <x-form.input name="motto" value="{{ $user->motto }}" />
                </div>

                <x-site-captchas />

                <div class="flex w-full justify-start md:justify-end">
                    <x-form.secondary-button classes="lg:w-1/4">
                        {{ __('Update settings') }}
                    </x-form.secondary-button>
                </div>
            </form>
        </x-content.content-card>
    </div>
</x-app-layout>
