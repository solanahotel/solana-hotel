<?php

namespace App\Http\Controllers\Economy;

use App\Models\User;
use App\Services\EconomyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class QuestController extends EmbedController
{
    // ---- session (website) ----

    public function index(EconomyService $economy)
    {
        return view('quests', [
            'tasks' => $economy->dailyTasks(Auth::user()),
        ]);
    }

    public function claim(Request $request, EconomyService $economy): JsonResponse
    {
        return $this->claimFor(Auth::user(), $request, $economy);
    }

    // ---- token-authed (in-client iframe) ----

    public function embed(Request $request, EconomyService $economy)
    {
        $user = $this->tokenUser($request);
        abort_unless($user, 403, 'Invalid token');

        return view('quests-embed', [
            'tasks' => $economy->dailyTasks($user),
            'token' => $request->query('token'),
        ]);
    }

    public function embedClaim(Request $request, EconomyService $economy): JsonResponse
    {
        $user = $this->tokenUser($request);
        abort_unless($user, 403, 'Invalid token');

        return $this->claimFor($user, $request, $economy);
    }

    // ---- shared ----

    private function claimFor(User $user, Request $request, EconomyService $economy): JsonResponse
    {
        $key = (string) $request->input('key');
        $result = $economy->claimTask($user, $key, $request->ip());

        return match ($result['status']) {
            'granted'         => response()->json(['message' => "Task complete! +{$result['amount']} Credits.", 'amount' => $result['amount']]),
            'incomplete'      => response()->json(['message' => 'That task is not complete yet.'], 422),
            'claimed_already' => response()->json(['message' => 'You already claimed that task today.'], 409),
            default           => response()->json(['message' => 'Unknown task.'], 404),
        };
    }
}
