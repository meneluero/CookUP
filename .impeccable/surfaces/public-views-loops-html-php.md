---
version: 1
slug: "public-views-loops-html-php"
primary_target: "public/views/loops.html.php"
related_targets: ["public/css/style.css","public/views/home.html.php","public/views/loop.html.php","public/views/profile.html.php","public/views/pricing.html.php"]
---

# Surface brief: CookUP+ (whole site, loops list as primary surface)

- **Scope:** replacement visual world for every view in `public/views/` (one shared `public/css/style.css`). The loops list `/loops` is the primary surface.
- **Mode:** Operate. Home and Pricing are Persuade, held inside the same world.
- **Audience and job:** see PRODUCT.md. A beatmaker at a laptop next to a DAW, or on a phone, hears a loop, judges BPM, key and format, downloads it, and sends a collab. The author reviews collabs.
- **Constraints:** see PRODUCT.md. Plain PHP/JS/CSS, PL/EN keys, WCAG AA in both themes, dark/light themes with anti-FOUC.
- **Staged build:**
  1. foundation (tokens, font, pads, headings, themes);
  2. layout and pages;
  3. player;
  4. behaviour fixes;
  5. demo data.
- **Open decisions:** none for stage 1. The exact waveform rendering is decided in stage 3.

## Direction contract

THESIS: A loop exchange that feels like the pad bank of a sampler. Every loop is a pad you hit to hear it, and the readouts you choose by (BPM, key, format) are big and aligned. It refuses the category default of a grey SaaS card grid with pill buttons and a stock audio bar.

OWN-WORLD: Neutral near-black ground (#0b0b0c; panels #141416, raised pads #1c1c1f, hairline #232326), white in the light theme. Primary action is an inverse pad (white on black / black on white). Cool violet (#9d8cff dark, #6443cc light) appears only as small lit LEDs: active nav, selected genre, logo plus pad, focus ring, and (stage 3) the playing loop pad; never as fills of whole buttons or tinted grounds. Archivo (self-hosted, wght 400-700) with tabular numerals. Loops are rows in a hairline-divided list like a DAW sample browser: cover | title + producer | BPM, key and genre readouts in fixed columns | square icon pads. No glow, no gradients, no bordered cards per row.

STORY: The visitor sees loops as rows of pads with readable BPM/key, presses a pad, and hears the loop in the bottom transport without leaving the page. They trust the numbers, download the format their plan allows, and send a collab. The author sees what waits for review.

FIRST VIEWPORT: Sidebar shell on the left (desktop) with the logo, search, nav (active item LED-lit) and account. On the right, the page title, a compact filter bar, then loop rows: cover | title + producer | BPM, key and genre readouts in aligned columns | square icon pads (Play, favourite; the title links to details). The transport bar is pinned at the bottom. On phones the header is one row and the filters are collapsed.

FORM: seed: none (pinned). The user chose the direction whole from the critique round: "Studio i sprzęt muzyczny: grafitowe tło, jeden pomarańczowy kolor jak dioda LED, przyciski jak pady, duże BPM i tonacja, fala dźwięku w każdym wierszu, limit Startera jako 5 padów." Palette translated at the user's request: "chłodny fiolet", "coś pomiędzy tym grafitem a czarnym", "jakiś fajny fiolet do czarnego"; revised after the first build: "myślałem że głównie będzie czarna strona i małe dodatki fioletowe". The waveform appears on the loop page and in the transport, not in every row (no DB change). Signature move: pad-lit playback, where the Play pad and the row light violet while that loop plays, and the same pad language shows the Starter limit as 5 pads.

FINISH: "unreviewed and undocumented is unfinished; this build ends with the finish review, the verdict, DESIGN.md, and every shipping raster carrying its provenance"
