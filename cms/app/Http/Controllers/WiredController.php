<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Player guide for every Wired item in the in-game Shop "Wired" category, pulled straight from the
 * game's furni data (items_base, wf_* items) and grouped by what each piece does.
 */
class WiredController extends Controller
{
    public function index(): View
    {
        $rows = DB::table('items_base')
            ->where('item_name', 'like', 'wf\_%')
            ->orderBy('item_name')
            ->get(['item_name', 'public_name']);

        $categories = [
            'trigger' => [
                'title' => 'Triggers',
                'intro' => "A trigger is the <b>“when”</b>. It starts a wired sequence the moment something happens in the room — a user walks on furni, says a keyword, a game starts. Every setup begins with a trigger.",
                'items' => [],
            ],
            'effect' => [
                'title' => 'Effects',
                'intro' => "An effect is the <b>“then”</b> — the action that runs when its trigger fires. Stack several effects under one trigger to move furni, teleport users, give points, control bots and more, all at once.",
                'items' => [],
            ],
            'condition' => [
                'title' => 'Conditions',
                'intro' => "A condition is the <b>“if”</b> — an optional check placed between a trigger and its effects. The effects only run when the condition passes. Some are <i>negative</i> checks that run only when something is NOT true.",
                'items' => [],
            ],
            'addon' => [
                'title' => 'Add-ons',
                'intro' => "Add-ons change how a whole stack behaves — for example picking a random effect each time, or adding a delay or variable.",
                'items' => [],
            ],
            'game' => [
                'title' => 'Game &amp; Special Wired Furni',
                'intro' => "Classic wired-game furniture — switches, gates, pressure plates, fuses and timers — combined with triggers and effects to build games and puzzles.",
                'items' => [],
            ],
        ];

        foreach ($rows as $r) {
            $key = $this->categorize($r->item_name, (string) $r->public_name);
            $categories[$key]['items'][] = [
                'item_name' => $r->item_name,
                'name'      => $this->cleanName($r->item_name, (string) $r->public_name),
                'icon'      => asset('assets/wired/' . $r->item_name . '_icon.png'),
            ];
        }

        return view('wired', ['categories' => $categories]);
    }

    private function categorize(string $item, string $pub): string
    {
        $u = strtoupper($pub);
        if (str_starts_with($u, 'WIRED TRIGGER') || str_starts_with($item, 'wf_trg')) return 'trigger';
        if (str_starts_with($u, 'WIRED EFFECT') || str_starts_with($item, 'wf_act')) return 'effect';
        if (str_starts_with($u, 'WIRED CONDITION') || str_starts_with($item, 'wf_cnd')) return 'condition';
        if (str_contains($u, 'ADD-ON') || str_contains($u, 'ADDON') || str_starts_with($item, 'wf_xtra')) return 'addon';
        return 'game';
    }

    /** Turn the raw public_name into a clean, human label (or humanise the item name for blank ones). */
    private function cleanName(string $item, string $pub): string
    {
        $pn = trim($pub);

        if ($pn === '' || str_ends_with($pn, ' name') || strtolower($pn) === strtolower($item)
            || str_starts_with(strtolower($pn), strtolower($item) . ' ')) {
            $base = $item;
            foreach (['wf_act_', 'wf_trg_', 'wf_cnd_', 'wf_xtra_', 'wf_'] as $p) {
                if (str_starts_with($base, $p)) { $base = substr($base, strlen($p)); break; }
            }
            return ucwords(str_replace('_', ' ', $base));
        }

        if (str_contains($pn, ':')) {
            [$head, $tail] = explode(':', $pn, 2);
            if (str_starts_with(strtoupper(trim($head)), 'WIRED')) {
                return trim($tail);
            }
        }

        return $pn;
    }
}
