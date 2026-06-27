<?php

namespace App\Observers;

use App\Models\WebsiteDrawBadge;
use Illuminate\Support\Facades\DB;

class WebsiteDrawBadgeObserver
{
    /** Badges are created already published (no approval step), so grant them to the user immediately. */
    public function created(WebsiteDrawBadge $websiteDrawBadge): void
    {
        if ($websiteDrawBadge->badge_path && $websiteDrawBadge->published) {
            $this->grant($websiteDrawBadge);
        }
    }

    public function updated(WebsiteDrawBadge $websiteDrawBadge): void
    {
        if (! $websiteDrawBadge->wasChanged() || ! $websiteDrawBadge->badge_path) {
            return;
        }

        $websiteDrawBadge->published
            ? $this->grant($websiteDrawBadge)
            : $this->revoke($websiteDrawBadge);
    }

    /** Add the badge to the user's inventory + register its Nitro texts. */
    protected function grant(WebsiteDrawBadge $websiteDrawBadge): void
    {
        $badgeCode = pathinfo($websiteDrawBadge->badge_path, PATHINFO_FILENAME);

        $exists = DB::table('users_badges')
            ->where('user_id', $websiteDrawBadge->user_id)
            ->where('badge_code', $badgeCode)
            ->exists();

        if (! $exists) {
            DB::table('users_badges')->insert([
                'user_id' => $websiteDrawBadge->user_id,
                'slot_id' => 0,
                'badge_code' => $badgeCode,
            ]);
        }

        $this->updateExternalTexts(true, $badgeCode, $websiteDrawBadge->badge_name, $websiteDrawBadge->badge_desc);
    }

    /** Remove the badge from the user's inventory + drop its Nitro texts. */
    protected function revoke(WebsiteDrawBadge $websiteDrawBadge): void
    {
        $badgeCode = pathinfo($websiteDrawBadge->badge_path, PATHINFO_FILENAME);

        DB::table('users_badges')
            ->where('user_id', $websiteDrawBadge->user_id)
            ->where('badge_code', $badgeCode)
            ->delete();

        $this->updateExternalTexts(false, $badgeCode);
    }

    protected function updateExternalTexts(bool $add, string $badgeCode, ?string $name = null, ?string $desc = null): void
    {
        $filePath = DB::table('website_settings')->where('key', 'nitro_external_texts_file')->value('value');

        if (! $filePath || ! file_exists($filePath) || ! is_writable($filePath)) {
            return;
        }

        $json = json_decode(file_get_contents($filePath), true);

        if ($add) {
            $json = array_merge($json, [
                "badge_name_{$badgeCode}" => $name,
                "badge_desc_{$badgeCode}" => $desc,
            ]);
        } else {
            unset($json["badge_name_{$badgeCode}"]);
            unset($json["badge_desc_{$badgeCode}"]);
        }

        file_put_contents($filePath, json_encode($json, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }
}
