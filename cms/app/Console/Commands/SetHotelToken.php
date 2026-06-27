<?php

namespace App\Console\Commands;

use App\Services\SolanaService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

/**
 * Switch the $HOTEL token to a new mint safely:
 *   php artisan hotel:set-token <MINT_ADDRESS>
 *
 * It validates the address is a real SPL / Token-2022 mint on-chain, reads its program + decimals
 * (so amounts can't mis-scale), writes HOTEL_MINT/HOTEL_DECIMALS to .env, and clears the caches.
 * The token program (standard vs Token-2022) and decimals are auto-detected at runtime too, so the
 * whole marketplace / balance / gate stack adapts to the new token without any code change.
 */
class SetHotelToken extends Command
{
    protected $signature = 'hotel:set-token {mint : the SPL/Token-2022 mint (contract) address}';
    protected $description = 'Switch the $HOTEL token to a new mint (validates on-chain, updates .env, clears caches).';

    private const STANDARD = 'TokenkegQfeZyiNwAJbNbGKPFXCWuBvf9Ss623VQ5DA';
    private const TOKEN_2022 = 'TokenzQdBNbLqP5VEhdkAS6EPFLC1PHnBqCXEpPxuEb';

    public function handle(SolanaService $solana): int
    {
        $mint = trim((string) $this->argument('mint'));

        if (!$solana->isValidPubkey($mint)) {
            $this->error("Not a valid Solana address: {$mint}");
            return self::FAILURE;
        }

        // STRICT on-chain validation: must be a real, initialized mint owned by a token program.
        $info = $solana->getMintInfo($mint);
        if ($info === null) {
            $this->error("That address is not a valid SPL/Token-2022 mint (it may be a wallet, a token account, or not exist on-chain). Aborting — the current \$HOTEL token is unchanged.");
            return self::FAILURE;
        }
        $program  = $info['program'];
        $decimals = $info['decimals'];

        $this->setEnv('HOTEL_MINT', $mint);
        $this->setEnv('HOTEL_DECIMALS', (string) $decimals);

        // Drop cached config + the old mint's program/decimals/balances so the switch is immediate.
        Artisan::call('config:clear');
        Artisan::call('cache:clear');

        $this->info('$HOTEL token switched successfully.');
        $this->line('  mint:     '.$mint);
        $this->line('  program:  '.($program === self::STANDARD ? 'SPL Token (standard)' : 'Token-2022'));
        $this->line('  decimals: '.$decimals);
        $this->newLine();
        $this->line('New marketplace purchases use the new token immediately.');
        $this->line('Players should re-login to refresh their $HOTEL balance display.');

        return self::SUCCESS;
    }

    /** Set or replace a KEY=value line in the project .env (appends it if missing). */
    private function setEnv(string $key, string $value): void
    {
        $path = base_path('.env');
        $contents = file_get_contents($path);
        $line = $key.'='.$value;

        if (preg_match('/^'.preg_quote($key, '/').'=.*$/m', $contents)) {
            $contents = preg_replace('/^'.preg_quote($key, '/').'=.*$/m', $line, $contents);
        } else {
            $contents = rtrim($contents, "\n")."\n".$line."\n";
        }

        file_put_contents($path, $contents);
    }
}
