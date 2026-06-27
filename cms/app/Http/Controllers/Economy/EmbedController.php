<?php

namespace App\Http\Controllers\Economy;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\Request;

/**
 * Base for all token-authenticated embed controllers.
 * tokenUser() resolves the user and opportunistically delivers any pending
 * offline notifications so they appear as RCON popups now that the user is online.
 */
abstract class EmbedController extends Controller
{
    protected function tokenUser(Request $request): ?User
    {
        $token = $request->input('token') ?: $request->query('token');
        if (!$token) return null;

        $user = User::where('web_token', $token)->first();

        // Guests may resolve here so they can VIEW panels; the BlockGuestActions
        // middleware rejects any guest write, so viewing is all they can do.
        if ($user) {
            (new NotificationService())->deliverPending($user);
        }
        return $user;
    }
}
