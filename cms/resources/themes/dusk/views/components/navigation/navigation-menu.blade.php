<nav class="nav-header">
    <div class="max-w-7xl w-full flex justify-between items-center h-[120px]">
        <a href="/" class="transition duration-300 ease-in-out hover:scale-105">
            <img src="{{ setting('cms_logo') }}" alt="">
        </a>

        <div class="flex text-white gap-x-14">
            <a href="{{ route('staff.index') }}" class="flex flex-col gap-1 items-center transition ease-in-out hover:text-[#ac93da]">
                <img class="icon" src="{{ asset('/assets/images/dusk/staff_icon.png') }}" alt="staff icon">
                Staff
            </a>

            <a href="{{ route('leaderboard.index') }}" class="flex flex-col gap-1 items-center transition ease-in-out hover:text-[#ac93da]">
                <img class="icon" src="{{ asset('/assets/images/dusk/leaderboard_icon.png') }}" alt="community icon">
                Leaderboards
            </a>

            <a href="{{ route('article.index') }}" class="flex flex-col gap-1 items-center transition ease-in-out hover:text-[#ac93da]">
                <img class="icon" src="{{ asset('/assets/images/dusk/news_icon.png') }}" alt="community icon">
                News
            </a>

            {{--
            <a href="#" class="flex flex-col gap-1 items-center transition ease-in-out hover:text-[#ac93da]">
                <img class="icon" src="{{ asset('/assets/images/dusk/events_icon.png') }}" alt="community icon">
                Events
            </a>
            --}}


            <a href="{{ route('shop.index') }}" class="flex flex-col gap-1 items-center transition ease-in-out hover:text-[#ac93da]">
                <img class="icon" src="{{ asset('/assets/images/dusk/store_icon.png') }}" alt="community icon">
                Shop
            </a>

            <x-navigation.dropdown icon="rules_icon.png" route-group="guide,events,wired" :uppercase="true">
                {{ __('Guide') }}

                <x-slot:children>
                    <x-navigation.dropdown-child :route="route('guide.index')">
                        {{ __('Guide') }}
                    </x-navigation.dropdown-child>

                    <x-navigation.dropdown-child :route="route('events.index')">
                        {{ __('Events') }}
                    </x-navigation.dropdown-child>

                    <x-navigation.dropdown-child :route="route('wired.index')">
                        {{ __('Wired') }}
                    </x-navigation.dropdown-child>
                </x-slot:children>
            </x-navigation.dropdown>

            <x-navigation.dropdown icon="home_icon.png" route-group="user*" :uppercase="true" align="right">
                {{ __('Home') }}

                <x-slot:children>
                    @auth
                        <x-navigation.dropdown-child :route="route('profile.show', Auth::user()->username)">
                            {{ __('My profile') }}
                        </x-navigation.dropdown-child>
						
						<x-navigation.dropdown-child :route="route('draw-badge')">
							{{ __('Badge Drawer') }}
						</x-navigation.dropdown-child>

                        <x-navigation.dropdown-child :route="route('settings.account.show')">
                            {{ __('Account settings') }}
                        </x-navigation.dropdown-child>

                        <button class="dropdown-item" @click.stop.prevent="document.getElementById('logout-form').submit();">
                            {{ __('Logout') }}
                        </button>

                        <form id="logout-form" action="{{ route('logout') }}" method="POST" class="hidden">
                            @csrf
                        </form>
                    @endauth

                    @guest
                        <x-navigation.dropdown-child :route="route('login')">
                            {{ __('Login') }}
                        </x-navigation.dropdown-child>


                        <x-navigation.dropdown-child :route="route('register')">
                            {{ __('Register') }}
                        </x-navigation.dropdown-child>
                    @endguest
                </x-slot:children>
            </x-navigation.dropdown>
        </div>
    </div>
</nav>
