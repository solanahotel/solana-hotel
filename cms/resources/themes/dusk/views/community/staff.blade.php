<x-app-layout>
    @push('title', __('Staff'))

    <div class="col-span-12 lg:col-span-9 lg:w-[96%]">
        <div class="flex flex-col gap-y-4">
            @foreach ($employees as $employee)
                <x-content.staff-content-section :badge="$employee->badge" :color="$employee->staff_color">
                    <x-slot:title>
                        {{ $employee->rank_name }}
                    </x-slot:title>

                    <x-slot:under-title>
                        {{ $employee->job_description }}
                    </x-slot:under-title>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($employee->users as $staff)
                            <x-community.staff-card :user="$staff" />
                        @endforeach
                    </div>

                    @if (count($employee->users) === 0)
                        <div class="text-center text-gray-400">
                            {{ __('We currently have no public KOLs in this position') }}
                        </div>
                    @endif
                </x-content.staff-content-section>
            @endforeach
        </div>
    </div>

    <div class="col-span-12 lg:col-span-3 lg:w-[110%] space-y-4 lg:-ml-[32px]">
        <x-content.content-card icon="chat-icon" classes="borderborder-gray-900">
            <x-slot:title>
                {{ __('Apply for KOL') }}
            </x-slot:title>

            <x-slot:under-title>
                {{ __('How to apply') }}
            </x-slot:under-title>

            <div class="px-2 text-sm space-y-4 text-gray-200">
                <p>
                    {{ __('Send us a DM on twitter with your username and we will review your application.') }}
                </p>

                <a href="https://x.com/PlaySolanaHotel" target="_blank" rel="noopener"
                   class="inline-flex items-center justify-center gap-x-2 w-full rounded-lg bg-black hover:bg-[#1a1a1a] text-white font-semibold py-2.5 px-4 border border-gray-700 transition duration-150 ease-in-out">
                    <svg viewBox="0 0 24 24" fill="currentColor" class="w-5 h-5" aria-hidden="true">
                        <path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"></path>
                    </svg>
                </a>
            </div>
        </x-content.content-card>
    </div>
</x-app-layout>
