# Design Direction — Playground Management System

- **Brand Asset:** Official Playground logo (`playground-logo.jpg`) — red & white play castle with yellow slide, blue/yellow/red play balls on a deep midnight navy backdrop.
- **Dial:** `ENERGY 2 / RHYTHM 2 / MOTION 1`
- **Design Read:** Operational owner and cashier dashboard for an Indonesian family playground cashless platform, using crisp high-contrast financial typography anchored by Playground's midnight-navy and arcade-red identity.

---

## 1. Color System (Light & Dark Modes)

- **Core Neutrals (Light):** Canvas `#F8FAFC`, Surface `#FFFFFF`, Border `#CBD5E1`, Primary Text `#0F172A`, Secondary Text `#475569` (all text pairings >= 4.5:1 WCAG AA).
- **Core Brand Navy:** `#0B1030` (sidebar shell and logo backdrop), Dark Mode Canvas `#090D24`, Dark Card `#11173D`, Dark Text `#F8FAFC`, Dark Muted `#CBD5E1`.
- **Deliberate Accent (Arcade Red):** `#D92027` (Light primary CTA, active nav indicator) / `#F0444A` with `#FFFFFF` or dark ink tested for >= 4.5:1 contrast. Used only on primary actions, active destination markers, and critical alert highlights.
- **Semantic & Chart Palette (strictly limited):**
  - Play Revenue / Success: `#0F766E` (teal-emerald, >= 4.5:1 on white)
  - Top-Up / Liability: `#1D4ED8` (blue from logo play balls)
  - Warning / Shift Variance / Slide Gold: `#B45309` (amber text) / `#F59E0B` (chart fill with dark navy text on badges)
  - Danger / Blocked / Refund: `#B91C1C` (red)

---

## 2. Typography

- **UI & Headings:** `Plus Jakarta Sans` — clean, friendly humanist proportions suitable for a family playground brand while keeping high legibility across small mobile viewports and desktop tables.
- **Financial Numbers & Codes:** `JetBrains Mono` with `font-variant-numeric: tabular-nums` — applied exclusively to IDR amounts, transaction IDs (`TRX-...`), shift IDs, and normalized NFC UIDs so vertical columns align cleanly.
- **Scale:** Fluid sizing for page headings (`clamp(1.25rem, 1.1rem + 0.75vw, 1.75rem)`), `14px`–`16px` readable body text, zero tiny grey labels below AA contrast.

---

## 3. Navigation & Responsive Breakpoints

- **Desktop (`>= 1024px`):** Collapsible navy sidebar (`260px` expanded, `72px` icon rail with `aria-expanded` toggle and accessible labels), grouped destinations (`Operasional`, `Keuangan & Laporan`, `Pengaturan`), plus sticky top bar with light/dark toggle and signed-in role badge.
- **Tablet (`640px–1023px`):** 2-column KPI & chart splits, compact top bar with `Menu` trigger (`shadcn-svelte` `Sheet` drawer), responsive card/table layouts.
- **Mobile (`< 640px`):** Single-column stacked layout, compact header with labeled `Menu` button opening a focus-trapped `Sheet` drawer (`Escape` closes, returns focus), `>= 44x44px` touch targets with clear spacing, tables switching cleanly to stacked summary cards or accessible scroll regions with zero horizontal page overflow.

---

## 4. UI Craft Rules

- Built with `shadcn-svelte` primitives (`Button`, `Card`, `Table`, `Dialog`, `Sheet`, `Select`, `Input`, `Badge`, `Tabs`, `Alert`, `Skeleton`) styled to the Playground tokens above.
- Every view implements real **Empty**, **Loading**, and **Error** states explaining the cause and next action.
- Every interactive control uses native `<button>` / `<a href>` with `cursor: pointer`, visible `:focus-visible` ring, keyboard navigation (`Tab`, `Enter`, `Space`, `Escape`), and descriptive labels.
- No invented statistics, no decorative emoji, no em dashes (`—`), and no endless pulsing animations.
