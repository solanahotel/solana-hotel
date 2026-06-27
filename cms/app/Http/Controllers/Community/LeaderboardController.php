<?php

namespace App\Http\Controllers\Community;

use App\Http\Controllers\Controller;
use App\Models\Game\Player\UserSetting;
use App\Models\User;
use App\Services\Community\StaffService;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LeaderboardController extends Controller
{
    /** Usernames that must never appear on the leaderboards (system + known test accounts). */
    private const EXCLUDED_USERNAMES = ['Systemaccount', 'test2', 'Testaccount1'];

    protected array $staffIds = [];

    public function __construct(private readonly StaffService $staffService)
    {
        // Exclude staff, guests, the system account and test accounts from every leaderboard.
        $this->staffIds = array_values(array_unique(array_merge(
            $this->staffService->fetchEmployeeIds(),
            User::query()->where('is_guest', true)->pluck('id')->all(),
            User::query()->whereIn('username', self::EXCLUDED_USERNAMES)->pluck('id')->all()
        )));
    }

    public function __invoke(): View
    {
        $topCredits = User::query()
            ->whereNotIn('id', $this->staffIds)
            ->orderByDesc('credits')
            ->take(9)
            ->get();

        return view('leaderboard', [
            'credits' => $topCredits,
            'roomVisitors' => $this->retrieveRoomVisitors(),
            'eventsWon' => $this->retrieveSettings('events_won'),
            'mostOnline' => $this->retrieveSettings('online_time'),
            'respectsReceived' => $this->retrieveSettings('respects_received'),
            'achievementScores' => $this->retrieveSettings('achievement_score'),
        ]);
    }

    private function retrieveSettings($column)
    {
        return UserSetting::select('user_id', $column)
            ->whereNotIn('user_id', $this->staffIds)
            ->whereHas('user') // never show settings rows whose user account was deleted (blank entries)
            ->orderByDesc($column)
            ->take(9)
            ->with('user:id,username,look')
            ->get();
    }

    /**
     * Room visitors: the number of distinct users who have entered each user's room(s).
     * Read live from room_enter_log (so it stays current as people visit), the owner's own
     * visits are not counted, and a LEFT JOIN keeps users with 0 visitors on the board so it
     * always fills up to 9.
     */
    private function retrieveRoomVisitors()
    {
        $visitorCounts = DB::table('room_enter_log as rel')
            ->join('rooms as r', 'r.id', '=', 'rel.room_id')
            ->whereColumn('rel.user_id', '<>', 'r.owner_id')
            ->groupBy('r.owner_id')
            ->select('r.owner_id', DB::raw('COUNT(DISTINCT rel.user_id) as visitors'));

        return User::query()
            ->whereNotIn('users.id', $this->staffIds)
            ->leftJoinSub($visitorCounts, 'v', 'v.owner_id', '=', 'users.id')
            ->select('users.id', 'users.username', 'users.look', DB::raw('COALESCE(v.visitors, 0) as visitors'))
            ->orderByDesc('visitors')
            ->take(9)
            ->get();
    }
}
