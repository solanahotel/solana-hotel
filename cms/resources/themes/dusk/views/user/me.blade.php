<x-app-layout>
    @push('title', __('Welcome to the best hotel on the web!'))


    <div class="col-span-12 md:col-span-8 h-[250px] bg-gray-900/50 rounded-xl flex lg:px-8 py-8 items-center text-white relative overflow-hidden">
        <div class="block lg:hidden w-40">
            <a href="{{ route('profile.show', $user) }}"
               class="absolute bottom-2 -left-4 lg:left-8 drop-shadow transition duration-300 ease-in-out hover:scale-105">
                <img style="image-rendering: pixelated;"
                     src="{{ setting('avatar_imager') }}{{ $user->look }}&direction=2&head_direction=3&gesture=sml&action=wav&size=l"
                     alt="">
            </a>
        </div>

        <div class="z-10">
            <div class="hidden lg:block h-[200px] w-[200px] rounded-full relative overflow-hidden" style="background: url('/assets/images/dusk/me_circle_image.png')">
                <div>
                    <a href="{{ route('profile.show', $user) }}"
                       class="absolute -bottom-12 left-2 lg:left-8 drop-shadow transition duration-300 ease-in-out hover:scale-105">
                        <img style="image-rendering: pixelated;"
                             src="{{ setting('avatar_imager') }}{{ $user->look }}&direction=2&head_direction=3&gesture=sml&action=wav&size=l"
                             alt="">
                    </a>
                </div>
            </div>
        </div>

        <div class="flex flex-col lg:flex-row justify-between self-start w-full px-4">
            <div class="flex flex-col gap-1 self-start lg:ml-2 py-2 text-white ">
                <h2 class="text-3xl font-semibold">
                    Hey {{ Auth::user()->username }}!
                </h2>

                <p class="italic">{{ Auth::user()->motto }}</p>
            </div>

           <div class="self-start lg:ml-14 w-full lg:w-64">
               <a href="{{ route('nitro-client') }}">
                   <button type="submit" class="w-full text-white bg-yellow-500 border-2 border-yellow-300 w-full rounded transition duration-300 ease-in-out hover:scale-[102%] py-2 px-4">
                       {{ __('Play :hotel', ['hotel' => setting('hotel_name')]) }}
                   </button>
               </a>
           </div>
        </div>

        <div class="absolute w-full bottom-0 left-0 h-20 bg-gray-900 py-4 lg:pl-64 px-4 lg:px-0">
            <div class="flex gap-x-6 h-full items-center justify-center lg:justify-start">
                <x-currency icon="nav-credit-icon">
                    <x-slot:currency>
                        {{ auth()->user()->credits }}
                    </x-slot:currency>

                    <span class="hidden lg:block">{{ __('Credits') }}</span>
                </x-currency>

                <x-currency icon="nav-ducket-icon">
                    <x-slot:currency>
                        {{ number_format(app(\App\Services\SolanaService::class)->getSolBalance(auth()->user()->wallet_address ?? '') ?? 0, 2) }}
                    </x-slot:currency>

                    <span class="hidden lg:block">SOL</span>
                </x-currency>

                <x-currency icon="nav-diamond-icon">
                    <x-slot:currency>
                        {{ number_format(app(\App\Services\SolanaService::class)->getHotelBalance(auth()->user()->wallet_address ?? '') ?? 0, 2) }}
                    </x-slot:currency>

                    <span class="hidden lg:block">Hotel</span>
                </x-currency>
            </div>
        </div>
    </div>


    {{-- Articles --}}
    <div class="col-span-12 md:col-span-4 h-[250px]">
        <!-- Slider main container -->
        <div class="swiper h-[250px] rounded-md">

            <!-- If we need pagination -->
            <div class="swiper-pagination"></div>

            <!-- If we need navigation buttons -->
            <div class="swiper-button-prev"></div>
            <div class="swiper-button-next"></div>

            <!-- Additional required wrapper -->
            <div class="swiper-wrapper" style="z-index: 14;">
                @foreach($articles as $article)
                    <x-article-card :article="$article" />
                @endforeach
            </div>
        </div>
    </div>

   <div class="col-span-12 md:col-span-8">
       <div
           class="flex flex-col gap-3 rounded bg-[#2b303c] p-1 shadow-md lg:flex-row lg:items-center lg:justify-between">
           <div
               class="relative flex items-center justify-center rounded bg-[#e9b124] py-2 px-2 text-sm font-semibold">
               <div class="invisible h-6 w-6 -right-1 rotate-45 bg-[#e9b124] lg:visible lg:absolute"></div>
               <img src="{{ asset('/assets/images/icons/online-friends.png') }}" alt="{{ __('Online Friends') }}"
                    class="mr-2 mb-1 inline-flex" style="max-width: 24px; max-height: 24px">
               <span class="relative text-white">{{ __('Online Friends') }}</span>
           </div>

           <div class="relative flex flex-wrap items-center justify-center gap-2 pl-2 sm:justify-start">
               @foreach ($onlineFriends as $friend)
                   <div data-popover-target="friend-{{ $friend->username }}"
                        style="image-rendering: pixelated; background-image: url({{ setting('avatar_imager') }}{{ $friend->look }}&direction=2&head_direction=3&gesture=sml&action=wav&headonly=1&size=s)"
                        class="inline-block h-10 w-10 rounded-full border-2 border-gray-300 bg-center bg-no-repeat">
                   </div>

                   <div data-popover id="friend-{{ $friend->username }}" role="tooltip"
                        class="invisible absolute z-10 inline-block w-64 rounded-lg border border-gray-200 bg-white text-sm font-light text-gray-500 opacity-0 shadow-xs transition-opacity duration-300">
                       <div
                           class="rounded-t-lg border-b border-gray-200 bg-gray-100 px-3 py-2">
                           <div
                               class="flex w-full items-center justify-center font-semibold text-gray-900">
                               {{ $friend->username }}
                           </div>
                       </div>
                       <div class="overflow-y-auto px-3 py-2" style="max-height: 200px">
                           <b class="mr-1 font-bold">{{ __('Motto') }}:</b>{{ $friend->motto }}<br>
                           <b
                               class="mr-1 font-bold">{{ __('Online Since') }}
                               :</b>{{ date(config('habbo.site.date_format'), $friend->last_online) }}
                       </div>
                       <div data-popper-arrow></div>
                   </div>
               @endforeach
           </div>
       </div>
   </div>

</x-app-layout>
