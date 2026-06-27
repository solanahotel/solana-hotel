<?php

namespace App\Services\Community;

use App\Models\Game\Permission;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class StaffService
{
    public function fetchStaffPositions(): Collection
    {
        $cacheEnabled = setting('enable_caching') === '1';

        if ($cacheEnabled && Cache::has('staff_positions')) {
            return Cache::get('staff_positions');
        }

        // Solana Hotel: the public Staff page shows Administrators (rank 7) and KOLs (rank 3) only.
        // Support (4), Moderator (5) and Super Mod (6) are intentionally not listed.
        $employees = Permission::query()
            ->select('id', 'rank_name', 'badge', 'staff_color', 'job_description')
            ->when(Auth::user()->rank < (int) setting('min_rank_to_see_hidden_staff'), function ($query) {
                return $query->where('hidden_rank', false);
            })
            ->whereIn('id', [7, 3])
            ->orderByDesc('id')
            ->with(['users' => function ($query) {
                // Solana Hotel: hidden_staff accounts are hidden from the staff page for EVERYONE
                // (including admins), so "hide this account" actually removes it from the listing.
                $query->select('id', 'username', 'rank', 'motto', 'look', 'hidden_staff', 'online')
                    ->where('hidden_staff', false);
            }])
            ->get();

        if ($cacheEnabled) {
            $cacheTimer = (int) setting('cache_timer');
            Cache::put('staff_positions', $employees, now()->addMinutes($cacheTimer));
        }

        return $employees;
    }

    public function fetchEmployeeIds(): array
    {
        $cacheEnabled = setting('enable_caching') === '1';

        if ($cacheEnabled && Cache::has('staff_ids')) {
            return Cache::get('staff_ids');
        }

        $staffIds = User::select('id')
            ->where('rank', '>=', setting('min_staff_rank'))
            ->get()
            ->pluck('id')->toArray();

        if ($cacheEnabled) {
            $cacheTimer = (int) setting('cache_timer');
            Cache::put('staff_ids', $staffIds, now()->addMinutes($cacheTimer));
        }

        return $staffIds;
    }
}
