# Solana Hotel — Landing Page Spec (Modern, Playful, Habbo-Styled)

> **Purpose:** Replace the current CMS homepage/landing with a **modern, interactive,
> playful landing page** — bright, colorful, inviting, and **Habbo-styled**. Lead with
> **the world and the fun**, not with crypto. The Solana/$HOTEL integration is a quiet
> strength mentioned matter-of-factly, NOT the headline.
>
> **Reference point:** `https://kintara.gg/` is a useful benchmark for the *energy
> and qualities* to aim for — modern, lively, interactive, playful, leading with the
> game world rather than the token. Use it for **feel and energy, NOT as a visual
> template to copy.** Solana Hotel should have its own distinct identity (more
> Habbo-styled), not look like a Kintara clone. Borrow the spirit, not the specifics.
>
> This is a **CMS frontend task only** (Laravel/Blade + Tailwind + JS). It does NOT
> touch the emulator or game client. The existing Phantom wallet-connect logic is
> reused as the primary call-to-action.

---

## ⚠️ READ FIRST (instructions for Claude Code)

**Do NOT build immediately. Plan and show the direction first.**

1. **Locate the current landing/homepage** in the active theme (homepage route `/`
   → `HomeController` → `index` view in the active theme; currently the Dusk theme's
   `index.blade.php`, which already contains the wallet-connect login). Confirm
   exactly which view + components render the current homepage.
2. **Preserve the working wallet-connect flow** — the Phantom connect → challenge →
   verify → username flow already built must remain the primary CTA. Do not break it.
   **AND: do NOT overwrite or delete the existing landing/homepage.** Build the new
   landing as a SEPARATE view/file so the original is preserved and the owner can
   revert at any time (see "Preserve the original" below).
3. **Read the `frontend-design` skill** (`/mnt/skills/public/frontend-design/SKILL.md`
   if present) and follow its philosophy: a distinctive, intentional identity — NOT
   a templated default, and NOT the generic dark "crypto launch" look. Spend boldness
   on ONE signature element.
4. **Produce a short design plan first** (palette tokens, type pairing, ASCII
   wireframe, the single "signature" element) and **show it to the owner for approval
   before writing any code.**

The owner wants to review the design direction before the build.

---

## 1. Design Direction

### Tone: bright, playful, inviting — like Kintara, but more Habbo
- **NOT dark.** Avoid the near-black crypto-launch aesthetic. Habbo's world is
  colorful, cheerful, cartoonish and welcoming — the landing should feel like a fun
  place to hang out, not a token sale. Kintara's page is lively and colorful, not
  gloomy — match that energy.
- **Lead with the world and the fun.** The hero and first impression are about the
  *hotel* — a vibrant pixel/isometric social world, characters, rooms, personality.
  Gameplay and vibe first.
- **Modern polish, Habbo soul.** Aim for the smooth, modern, lively web feel that
  makes pages like Kintara's engaging (clean layout, orchestrated motion, scroll
  reveals, hover interactions) — but give it its OWN identity, with content and
  styling that lean into Habbo's playful pixel/isometric charm. Not a clone of any
  reference; its own distinct, friendly character.

### De-emphasize crypto (deliberately)
- The Solana/$HOTEL integration is **present but understated** — a feature, not the
  headline. Mention it where it's genuinely useful (e.g. "your items are really
  yours," "a real player-run economy"), framed in player-benefit language, not
  token-hype language.
- **No** big token-price tickers up top, no "tokenomics" as a hero, no Web3 buzzwords.
  A curious player should understand "fun social pixel hotel" in the first second;
  the crypto layer reveals itself as they read on.

### Palette
- **Bright and colorful**, anchored in a cheerful base (light/warm, not black).
  Choose a cohesive, friendly palette that reads as a sunny, welcoming pixel hotel
  — warm, playful colors (e.g. sky blues, warm yellows, soft pinks, fresh greens —
  Claude Code to choose a distinctive, cohesive set that fits the brief). Do NOT
  default to "brand/crypto colors"; pick what makes the hotel feel inviting and fun.
- Deliver a cohesive 4–6 named token palette in the design plan. The mood: a sunny,
  welcoming hotel lobby, not a trading terminal.

### Typography
- Pair a **friendly, characterful display face** (rounded/playful, used with
  restraint) with a clean readable **body face**, and optionally a **pixel/retro
  utility face** used sparingly for Habbo-flavored labels or the wordmark. Warm and
  approachable, not corporate, not cold-tech.

### The signature element (pick ONE, make it memorable)
Candidates (Claude Code chooses/justifies one):
- An **animated isometric hotel scene** in the hero — a lively pixel room with
  avatars walking, light parallax on scroll/mouse. Colorful and full of life.
- A **"live hotel" window** — real rendered avatars of online players milling about,
  fed by the existing online-users API.
- An **isometric room that assembles itself** on load (furni dropping into place).
Spend the boldness here; keep everything else quiet and disciplined.

---

## 1c. Preserve the original landing (non-destructive build)

**Do not overwrite, edit-in-place, or delete the current homepage view.** The owner
wants the existing landing kept intact as a fallback to revert to.

Approach:
- **Keep the current `index` view untouched** (e.g. leave the existing
  `resources/themes/dusk/views/index.blade.php` exactly as-is, or copy it to a clearly
  named backup such as `index.original.blade.php` before doing anything).
- **Build the new landing as a separate view/file** (e.g. `index-new.blade.php` or a
  dedicated landing view/component), and switch the homepage route to render the new
  one **via a simple, reversible toggle** — ideally a setting/flag (or a one-line
  controller/route change) so the owner can flip back to the original instantly
  without restoring files.
- **Document the revert step** in your hand-off: tell the owner exactly how to switch
  back to the original landing (which flag to flip or which one line to change).
- The new landing reuses the existing wallet-connect logic (don't duplicate-and-diverge
  it; share/import the same flow so both old and new stay consistent if kept).

Result: the owner can preview the new landing, and revert to the old one at any time
with a trivial, clearly-documented switch — nothing is lost.

## 2. Page Sections

A single-scroll modern landing, playful and skimmable:

1. **Hero** — bright, full-screen. The signature isometric/Habbo moment + the hotel
   name/logo + a warm one-line value proposition (about hanging out / building /
   playing, not about crypto) + the **primary CTA: Connect Phantom Wallet** (reusing
   the existing flow) and a "look around" scroll cue. Live accent: players-online.
2. **What is Solana Hotel** — plain and friendly: a social pixel hotel where you
   hang out, build rooms, collect, and trade — with a real player-run economy.
   Colorful Habbo imagery alongside. (Crypto mentioned lightly here at most.)
3. **Things to do** — the fun: decorate rooms, meet people, collect rare items,
   join events, climb leaderboards. Lead with play.
4. **A real economy (understated)** — *here* is where the economy/Solana part lives,
   framed as player benefit: earn by playing, truly own your items, trade on the
   marketplace. Calm and concrete, not hyped.
5. **How to start** — 3 honest steps: Connect wallet → Pick username → Enter hotel.
   (Numbered only because it's a true sequence.)
6. **Live stats band** (optional, when data exists) — players online now, items
   traded, etc. Real data only — never fabricated.
7. **Footer** — socials (X, Discord), links, the existing not-affiliated-with-Sulake
   notice.

Copy voice: warm, plain, specific, a little playful. "Connect your wallet and come
hang out," not "Embark on your Web3 journey." Name the fun, not the tech.

---

## 3. Motion & Interactivity

- **Orchestrated, not scattered.** A page-load hero sequence + scroll-triggered
  reveals + hover micro-interactions. One well-directed moment beats many effects.
- Lightweight, cheerful motion that suits a playful world (bouncy/soft easing rather
  than cold/techy). Use what fits the existing Vite/Tailwind setup (GSAP, a small
  scroll-reveal lib, or CSS + IntersectionObserver).
- **Respect `prefers-reduced-motion`** with a calm fallback.
- Parallax/mouse-reactive depth on the hero isometric scene is encouraged as the
  signature interaction.

---

## 4. Live Data Hooks (real data only)

- **Players online** — existing online-users / online-count API (already built).
- **$HOTEL price / supply / traded volume** — later, once the token + marketplace
  exist. Until then omit or mark "coming soon"; do NOT show fake numbers (and keep
  these understated regardless, per the de-emphasize-crypto direction).

---

## 5. Constraints & Quality Floor

- **Reuse, don't break, the existing wallet-connect** (Phantom challenge/verify/
  username). It stays the primary CTA.
- **CMS frontend only** — Blade view(s) in the active theme + Tailwind + JS via the
  existing Vite build. No emulator/client work.
- **Bright, not dark.** If a draft trends toward near-black/crypto-terminal, correct
  course toward colorful/playful.
- **Responsive to mobile**, visible keyboard focus, reduced-motion respected.
- Don't over-build before the game loop is live: a clean, striking, playful landing
  now; full polish pass once real stats exist.
- Keep the existing not-affiliated-with-Sulake footer notice.

---

## 6. Build Order (refine after design-plan approval)

1. Locate current homepage view/components; confirm wallet-connect wiring. **Wait.**
   Back up / leave the original landing intact (non-destructive — see 1c).
2. Produce the design plan (bright palette tokens, friendly type pairing, ASCII
   wireframe, signature element) → **show owner, get approval.**
3. Build the new landing section by section, reusing wallet-connect as CTA.
4. Add orchestrated, cheerful motion + reduced-motion fallback.
5. Wire live players-online; stub future stats cleanly.
6. Responsive + accessibility pass; rebuild theme assets; review in browser.

---

## 7. Relationship to other specs

- Independent of the token/emulator — can be built now (doesn't need $HOTEL to exist).
- Live $HOTEL / marketplace stats become available later; design the stats slots so
  they fill in when that data exists — kept understated per the crypto-light direction.
- Strong fit for **Claude Design** if available on the owner's plan (purpose-built
  for visual/landing work); otherwise Claude Code with the frontend-design skill.

---

*End of landing page spec. Modern and playful, Habbo-styled, bright not dark, fun
over crypto. Show the design plan and get approval before building. Reuse the
existing wallet-connect; show only real data.*
