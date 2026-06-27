# Notice & Attribution

Solana Hotel is built on top of several open-source Habbo-retro projects. This repository
is a **source snapshot** of customized forks plus original Solana integration work. Each
component remains the property of, and under the license of, its upstream project.

## Upstream components

| Component | Upstream | Upstream license |
| --- | --- | --- |
| `cms/` | [duckietm/atomcms](https://github.com/duckietm/atomcms) | MIT (see `cms/LICENSE`) |
| `emulator/` | [duckietm/Arcturus-Morningstar-Extended](https://github.com/duckietm/Arcturus-Morningstar-Extended) | See upstream repository |
| `client/` | [billsonnn/nitro-react](https://github.com/billsonnn/nitro-react) | See upstream repository |
| `docker/` | [Holo5/nitro-docker](https://github.com/Holo5/nitro-docker) | See upstream repository |

The Arcturus emulator and the Nitro client carry their own licensing terms. Before
redistributing or relicensing, review each upstream project's license — some may be
copyleft and impose obligations on derivative works. Where an upstream `LICENSE` file is
present in a component folder, it is retained and continues to govern that component.

## Original work

The original Solana Hotel additions (the `$HOTEL` token integration, on-chain marketplace,
Solana Club / badge payment flows, casino games, economy logic, custom CMS pages, and the
contents of `patches/` and `docs/`) are authored by the Solana Hotel team.

> **TODO (maintainer):** choose and add a license for the original work. MIT keeps it
> compatible with the AtomCMS base; if any included component is GPL/copyleft, the combined
> distribution may need to follow those terms instead. Review before relying on a single
> blanket license.

## Trademarks & assets

"Habbo" and related game assets are trademarks/property of Sulake. No Habbo/Sulake game
assets are included in this repository. This project is not affiliated with or endorsed by
Sulake.
