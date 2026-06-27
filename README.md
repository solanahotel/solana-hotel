# Solana Hotel

Open-source code for **[Solana Hotel](https://solanahotel.gg)** — a pixel-art virtual world (a Habbo-style "retro") with an on-chain economy built on Solana: a `$HOTEL` SPL token, an on-chain marketplace, pay-with-SOL club membership and badge creation, in-game casino games, limited-mint rooms, and SOL prize events.

This repository contains **source code only**. It does **not** include game assets, any database contents, or secrets (see [What's not here](#whats-not-included)).

## Architecture

Solana Hotel is assembled from four components, each a customized fork of an existing open-source Habbo-retro project, plus the original Solana integration layered on top:

| Folder | What it is | Upstream project |
| --- | --- | --- |
| [`cms/`](cms) | Web CMS / website / housekeeping admin (Laravel + Filament). Hosts the landing page, economy panels, Solana Club, badge generator, marketplace endpoints. | [duckietm/atomcms](https://github.com/duckietm/atomcms) |
| [`emulator/`](emulator) | Game server (Java). Handles rooms, users, currency, RCON, and the custom Solana economy/casino logic. | [duckietm/Arcturus-Morningstar-Extended](https://github.com/duckietm/Arcturus-Morningstar-Extended) |
| [`client/`](client) | Browser game client (React + PixiJS). | [billsonnn/nitro-react](https://github.com/billsonnn/nitro-react) |
| [`docker/`](docker) | Container orchestration for the emulator + client + asset pipeline. | [Holo5/nitro-docker](https://github.com/Holo5/nitro-docker) |
| [`patches/`](patches) | Renderer and emulator patches applied on top of the upstreams at build time. | — (original) |
| [`docs/`](docs) | Design specs for the economy, landing, and `$HOTEL` token / exchange. | — (original) |

The Solana-specific work (the reason this project exists) lives mainly in:
- `cms/app/Services/SolanaService.php`, `cms/app/Http/Controllers/Economy/*`, `cms/app/Http/Controllers/Badge/*`, `cms/config/solana.php`
- `emulator/` Solana economy, casino, and club-rank logic
- `patches/` and the custom CMS Blade views/themes

## On-chain

- **Token:** `$HOTEL` — an SPL (Token-2022) mint on Solana mainnet.
- Payments (Solana Club, badge creation) and the marketplace fee are validated **server-side and read-only** — the server never holds a private key. Buyers sign with their own wallet (Phantom); the server only verifies the finalized on-chain transaction before delivering.

## What's NOT included

By design, to respect copyright and privacy:
- **Game assets** — furniture, figure data, sounds, SWF/Nitro bundles, `c_images`, `dcr`, etc. These are not ours to redistribute. Supply your own assets to run the project.
- **Database contents** — no user data. Only schema/migrations and upstream *default* seed databases are included.
- **Secrets** — no `.env`, API keys, RCON secrets, or passwords. All config files ship with `CHANGE_ME_*` placeholders. Copy the `.env.example` templates and fill in your own values.

## Running it

Each component keeps its upstream build process (`composer install` for the CMS, Maven for the emulator, `yarn` + Vite for the client, `docker compose` for orchestration). Start from the upstream project's documentation, then apply this repo's customizations and `patches/`. You must provide your own game assets and fill in the `.env` / `config.ini` placeholders.

## Security

If you find a security issue, please open a private report rather than a public issue. Never commit a real `.env`, `config.ini` secret, or wallet key.

## Licensing & attribution

See [NOTICE.md](NOTICE.md). Each component remains under its upstream license; the original Solana Hotel additions are released as noted there.
