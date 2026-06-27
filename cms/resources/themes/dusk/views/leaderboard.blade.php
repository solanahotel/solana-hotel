<x-app-layout>
    @push('title', __('Leaderboard'))

    <div class="col-span-12">
        <x-page-header>
            <x-slot:icon>
                <img src="{{ asset('/assets/images/dusk/leaderboard_icon.png') }}" alt="">
            </x-slot:icon>

            {{ __('Leaderboards') }}
        </x-page-header>

        <div class="grid grid-cols-1 gap-5 md:grid-cols-3 mt-4">
            <x-leaderboard-card title="{{ __('Top credits') }}" icon="credits.png" :data="$credits" valueKey="credits" valueType="Credits" />
            <x-leaderboard-card title="{{ __('Room visitors') }}" icon="room.png" :data="$roomVisitors" valueKey="visitors" valueType="Room visitors" />
            <x-leaderboard-card title="{{ __('Events won') }}" icon="trophy.png" :data="$eventsWon" relationship="user" valueKey="events_won" valueType="Events won" />
            <x-leaderboard-card title="{{ __('Hours online') }}" icon="clock.gif" :data="$mostOnline" relationship="user" valueKey="online_time" valueType="Hours online" :formatValue="fn($value) => round($value / 3600, 1)" />
            <x-leaderboard-card title="{{ __('Respects received') }}" icon="heart.gif" :data="$respectsReceived" relationship="user" valueKey="respects_received" valueType="Respect received" />
            <x-leaderboard-card title="{{ __('Achievement score') }}" icon="star.gif" :data="$achievementScores" relationship="user" valueKey="achievement_score" valueType="Achievement points" />
        </div>
    </div>
</x-app-layout>
