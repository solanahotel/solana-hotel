<x-app-layout>
    @push('title', $user->username)

    <div class="col-span-12 md:col-span-8 md:max-h-[250px] bg-gray-900/50 rounded-xl text-gray-200">
        <div class="flex mt-6">
            <div class="ml-6 hidden md:block">
                <div class="md:h-[200px] md:w-[200px] rounded-full relative overflow-hidden"
                     style="background: url('/assets/images/dusk/me_circle_image.png')">
                    <div>
                        <a href="{{ route('profile.show', $user) }}"
                           class="absolute -bottom-12 left-8 lg:left-8 drop-shadow transition duration-300 ease-in-out hover:scale-105">
                            <img style="image-rendering: pixelated;"
                                 src="{{ setting('avatar_imager') }}{{ $user->look }}&direction=2&head_direction=3&gesture=sml&action=wav&size=l"
                                 alt="">
                        </a>
                    </div>
                </div>
            </div>

            <div class="flex flex-col w-full">
                <div class="flex flex-col md:flex-row justify-between w-full px-4 pr-6">
                    <div class="flex flex-col gap-1 self-start lg:ml-2 py-2 text-white">
                        <h4 class="text-lg font-semibold">
                            {{ __('My name is,') }}
                        </h4>

                        <h2 class="text-3xl font-semibold">
                            {{ $user->username }}
                        </h2>

                        <div class="flex flex-col">
                            <p class="mt-4 italic">{{ $user->motto }}</p>
                            <small class="text-gray-400">Last online: {{ date('Y-m-d', $user->last_online) }}</small>
                        </div>
                    </div>

                    <div class="flex flex-col align-content-end gap-y-4 h-full mt-4">
                        <x-currency icon="nav-credit-icon">
                            <x-slot:currency>
                                {{ auth()->user()->credits }}
                            </x-slot:currency>

                            <span>{{ __('Credits') }}</span>
                        </x-currency>

                        {{-- Other users' SOL / $HOTEL balances are private. We never compute or send the
                             real value here (no SolanaService call) — just a static "hidden" placeholder. --}}
                        <x-currency icon="nav-ducket-icon">
                            <x-slot:currency>
                                <span style="font-style:italic;color:#9ca3af;font-weight:400">{{ __('hidden') }}</span>
                            </x-slot:currency>

                            <span>SOL</span>
                        </x-currency>

                        <x-currency icon="nav-diamond-icon">
                            <x-slot:currency>
                                <span style="font-style:italic;color:#9ca3af;font-weight:400">{{ __('hidden') }}</span>
                            </x-slot:currency>

                            <span>Hotel</span>
                        </x-currency>
                    </div>
                </div>

                <div class="flex justify-end md:pr-6">

                    <div class="flex items-center gap-3 mt-6 text-xs ml-6 md:ml-8">
                        @foreach($user->badges as $badge)
                            <div>
                                <img src="{{ setting('badges_path') }}/{{  $badge->badge_code }}.gif" alt="">
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 mt-10">
            @foreach($photos as $photo)
                <a href="{{ $photo->url }}" data-fancybox="gallery"
                   class="cursor-pointer relative transition duration-300 ease-in-out hover:scale-[102%]">
                    <div class="photo-overlay"></div>
                    <img class="h-[250px] w-full object-cover object-center rounded-md custom-shadow"
                         src="{{ $photo->url }}" alt="">

                    <div class="absolute right-2 bottom-2 bg-black/70 p-2 rounded-md text-white flex gap-x-2 z-[5]">
                        <img class="self-center" src="{{ asset('/assets/images/dusk/author_camera_icon.png') }}" alt="">
                        <small>
                            {{ $photo->user->username }}
                        </small>
                    </div>
                </a>
            @endforeach
        </div>
    </div>

    <div class="col-span-12 md:col-span-4">
        <x-content.content-card>
            <x-slot:title>
                {{  __('Rooms') }}
            </x-slot:title>

            <div class="grid grid-cols-3 sm:grid-cols-6 md:grid-cols-3 lg:grid-cols-4 gap-4 w-full">
                @forelse($user->rooms as $room)
                    <div class="flex flex-col justify-center">
                        <div class="relative w-[80px] h-[80px]">
                            <img
                                class="rounded"
                                src="{{ asset('/assets/images/profile/room_placeholder.png') }}"
                                alt="Test"
                            >

                            <div class="absolute -bottom-2 left-1/2 transform -translate-x-1/2">
                                <div
                                    class="{{ 0 > 0 ? 'bg-[#00800B]' : 'bg-gray-400' }} px-1 py-[1px] font-semibold rounded flex gap-x-[3px] text-white items-center text-xs">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-[12px]" viewBox="0 0 20 20"
                                         fill="currentColor">
                                        <path
                                            fill-rule="evenodd"
                                            d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z"
                                            clip-rule="evenodd"
                                        />
                                    </svg>

                                    0
                                </div>
                            </div>
                        </div>

                        <p class="mt-4 ml-2 text-sm truncate  w-[80px]">
                            {{ $room->name }}
                        </p>
                    </div>
                @empty
                    <div class="col-span-12 text-center">
                        <p>This user currently does not have any rooms</p>
                    </div>
                @endforelse
            </div>
        </x-content.content-card>
    </div>


    @push('javascript')
        <script type="module">
            tippy('.user-badge');
            tippy('.friend');
            tippy('.group');
        </script>
    @endpush
</x-app-layout>
