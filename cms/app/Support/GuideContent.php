<?php

namespace App\Support;

/**
 * Single source of truth for the player Guide. Shared by the in-client Help & Support
 * embed (HelpEmbedController) and the CMS Guide page (GuideController) so both stay in sync.
 */
class GuideContent
{
    /** The guide, categorized. Copy is plain and friendly (no em-dashes). */
    public static function categories(): array
    {
        $hotel = setting('hotel_name', 'Solana Hotel');
        $ic = fn (string $n): string => asset("/assets/images/help-icons/{$n}.png");

        return [
            ['id' => 'welcome', 'icon' => $ic('building'), 'title' => 'Solana Hotel', 'body' => "
                <h3>Welcome to {$hotel}!</h3>
                <p>{$hotel} is a social pixel hotel where you hang out in rooms, meet people, build
                   your own spaces, collect furniture, and trade with others. It plays like the classic
                   pixel hotels you grew up with, with a friendly twist: a real, player run economy.</p>
                <p>This guide walks you through everything step by step. Pick a topic on the left to get
                   started. If you ever get stuck, head to the <b>Support</b> tab at the top to talk to our team.</p>
            "],
            ['id' => 'getting-started', 'icon' => $ic('getting-started'), 'title' => 'Getting Started', 'body' => "
                <h3>Your first few minutes</h3>
                <ol>
                  <li><b>Land in the hotel.</b> When you log in you arrive in the welcome room. Click a tile
                      on the floor to walk there.</li>
                  <li><b>Chat.</b> Click the chat bar at the bottom, type a message and press enter. Everyone
                      in the room can see it.</li>
                  <li><b>Change your look.</b> Open your avatar menu (your face, bottom left) and choose the
                      clothing option to dress up.</li>
                  <li><b>Explore rooms.</b> Open the Navigator (the rooms icon in the bottom bar) to find
                      public rooms and rooms made by other players.</li>
                  <li><b>Make friends.</b> Click another player to see their profile and add them as a friend.</li>
                </ol>
                <div class='shg-tip'>Tip: the bottom left icons are your menu (avatar), inventory and rooms.
                   The top right shows your credits and your Solana Club status.</div>
            "],
            ['id' => 'rooms', 'icon' => $ic('rooms'), 'title' => 'Rooms &amp; Building', 'body' => "
                <h3>Rooms and building</h3>
                <p>Anyone can create their own room and decorate it however they like.</p>
                <ul>
                  <li><b>Create a room:</b> open the Navigator, choose Create Room, pick a name and a layout.</li>
                  <li><b>Decorate:</b> open your Inventory, then drag furniture into the room. Drag again to move it,
                      and rotate with a click.</li>
                  <li><b>Room settings:</b> as the owner you can set who is allowed in, lock the door, hide walls,
                      and change wall and floor thickness from the room settings.</li>
                  <li><b>Rights:</b> give trusted friends rights so they can help you build.</li>
                </ul>
                <div class='shg-tip'>Room owners have handy chat commands like <code>:pickall</code> and
                   <code>:ejectall</code>. See the <b>Commands</b> topic for the full list.</div>
            "],
            ['id' => 'credits', 'icon' => $ic('credits'), 'title' => 'Credits &amp; Earning', 'body' => "
                <h3>Credits and how to earn them</h3>
                <p>Credits are the main currency of the hotel. You use them to buy furniture in the Shop and to
                   trade on the Marketplace. The best part: you earn them by playing.</p>
                <ul>
                  <li><b>Daily Tasks:</b> open the Daily Tasks panel and complete simple goals each day for credits.</li>
                  <li><b>Daily Wheel:</b> spin the wheel once a day for a credit reward.</li>
                  <li><b>Just being around:</b> you slowly earn credits for spending active time in rooms and for
                      visiting rooms.</li>
                  <li><b>Achievements:</b> unlock achievements as you play to earn more.</li>
                  <li><b>Marketplace:</b> sell items and credits to other players.</li>
                </ul>
                <div class='shg-tip'>Solana Club members earn at a higher rate, so your credits add up faster.</div>
            "],
            ['id' => 'shop', 'icon' => $ic('shop'), 'title' => 'The Shop', 'body' => "
                <h3>The Shop</h3>
                <p>The Shop (the coin icon in the bottom bar) is where you buy furniture and effects with credits.</p>
                <ul>
                  <li>Browse the categories on the left of the shop window.</li>
                  <li>Click an item to preview it and see the price.</li>
                  <li>Buy it, then find it in your Inventory ready to place in a room.</li>
                </ul>
            "],
            ['id' => 'marketplace', 'icon' => $ic('marketplace'), 'title' => 'Marketplace', 'body' => "
                <h3>Marketplace</h3>
                <p>This is where you sell items you no longer want and buy items / credits from other players.</p>
                <ul>
                  <li><b>Buy:</b> Open the Marketplace and browse listings. Buy items with credits, buy credits with \$HOTEL tokens.</li>
                  <li><b>Sell:</b> Open the Marketplace and hover over to My Listings. Sell your items for a fixed price of credits and sell your credits for a fixed price of \$HOTEL tokens.</li>
                </ul>
            "],
            ['id' => 'club', 'icon' => $ic('sc'), 'title' => 'Solana Club', 'body' => "
                <h3>Solana Club</h3>
                <p>Solana Club members get perks across the hotel.</p>
                <ul>
                  <li>Exclusive Items, Clothing and Effects</li>
                  <li>Extra dances &amp; chat styles</li>
                  <li>Earn more credits</li>
                  <li>Access to groups</li>
                  <li>Own more rooms</li>
                  <li>SC Member rooms</li>
                  <li>Bigger friendlist</li>
                  <li>Customizable Rooms with Floor Plan Editor</li>
                </ul>
                <p>Become a Solana Club member in the SC Center.
                   Membership is paid with SOL straight from your wallet.</p>
            "],
            ['id' => 'wallet', 'icon' => $ic('wallet'), 'title' => 'Wallet', 'body' => "
                <h3>Your wallet</h3>
                <p>You sign in with a Solana wallet (Phantom). That wallet is your account, so there is no password
                   to forget.</p>
                <ul>
                  <li><b>Connect:</b> on the welcome page, click Connect Wallet and approve in Phantom.</li>
                  <li><b>SOL:</b> Your live SOL balance shows in the hotel.</li>
                  <li><b>\$HOTEL:</b> Your live \$HOTEL balance shows in the hotel.</li>
                </ul>
                <p>The hotel only ever asks you to sign a quick message to prove the wallet is yours. It never asks
                   for your secret recovery phrase. Never share that with anyone.</p>
            "],
            ['id' => 'trading', 'icon' => '🤝', 'title' => 'Trading', 'body' => "
                <h3>Trading safely</h3>
                <p>You can trade items directly with other players.</p>
                <ol>
                  <li>Click on another player and select Trade.</li>
                  <li>Both players add what they want to offer.</li>
                  <li>Review the offer carefully, both players click accept once ready.</li>
                </ol>
                <div class='shg-tip'>Always review the full offer before you accept. If something looks off, just cancel.
                   Staff will never ask you to trade your items to them.</div>
            "],
            ['id' => 'commands', 'icon' => '⌨️', 'title' => 'Commands', 'body' => '__COMMANDS__'],
            ['id' => 'safety', 'icon' => '🛡️', 'title' => 'Safety &amp; Support', 'body' => "
                <h3>Staying safe</h3>
                <ul>
                  <li>Never share your wallet secret recovery phrase. Not with staff, not with anyone.</li>
                  <li>Staff will never ask for your items, credits or login.</li>
                  <li>Be kind. Bullying, scamming and spamming is not allowed.</li>
                </ul>
                <h3>Need help?</h3>
                <p>Open the <b>Support</b> tab at the top of this window to message our team directly.</p>
            "],
        ];
    }

    /**
     * Commands a normal Member or Solana Club member can use, with friendly descriptions.
     * Only player-available commands appear here (staff/admin commands are intentionally excluded).
     * 'sc' marks Solana Club extras.
     */
    public static function commands(): array
    {
        return [
            ['group' => 'Everyday', 'items' => [
                [':commands', 'Lists the commands you can use.', false],
                [':coords', 'Shows the tile you are standing on. Handy while building.', false],
                [':enable <effect id>', 'Turns on an avatar effect by its id (for example a glow).', false],
                [':diagonal', 'Lets you walk diagonally instead of only straight.', false],
            ]],
            ['group' => 'Room owner', 'items' => [
                [':pickall', 'Picks up every piece of furniture in your room at once.', false],
                [':ejectall', 'Sends all furniture in your room back to your inventory.', false],
                [':bots', 'Opens the bot controls for your room.', false],
                [':setspeed <speed>', 'Sets the roller and wired speed in your room.', false],
            ]],
            ['group' => 'Solana Club extras', 'items' => [
                [':handitem <id>', 'Hold a hand item such as a drink.', true],
                [':freezebots', 'Freeze your bots in place.', true],
            ]],
        ];
    }
}
