# Moothold design direction (binding for every page, theme and official extension)

Goal: Moothold must look like a product a small, opinionated design team made, not like a generated template.
People should recognise an Moothold forum the way they recognise Discourse or Flarum.

## 1. Character
An *moothold* is a public square: warm, calm, made for reading and talking. The UI is editorial and quiet,
content first, with one confident accent. Think of a good newspaper website or Linear's restraint, not a SaaS
landing page.

## 2. Banned (the "generated template" look)
- Tailwind default blue/indigo/violet (`#2563eb`, `#3b82f6`, `#6366f1`, `#8b5cf6` and relatives), purple-to-blue
  gradients, gradient text, glassmorphism, glowing shadows, aurora/blob backgrounds.
- Big rounded "cards everywhere" (no `border-radius` above 12 px, no card inside a card), heavy drop shadows on
  static content, centered hero sections, emoji as icons, generic stock illustrations.
- Inter / Roboto / system-ui as the visible brand font (system stack is only the fallback).
- Lorem-ipsum-style copy ("Welcome to our amazing community!"), "No data" empty states without an action.
- Raw unstyled HTML anywhere (default bullets, default buttons, browser-blue links, default focus rings).

## 3. Tokens of the default theme "Moothold" (CSS custom properties, overridable by themes and the customizer)
Typography (self-hosted woff2 in `public/assets/fonts/`, OFL licensed, no external CDN for privacy):
- UI and body: **IBM Plex Sans** 400/500/600; code: **IBM Plex Mono** 400.
- Display (forum name, page titles, thread titles >= 24 px): **Fraunces** 600 (opsz auto), used sparingly.
- Scale (px): 12, 13, 14, 16 (base), 18, 20, 24, 30, 36. Body line-height 1.6, headings 1.25.
  Post text max width 70ch.
Colour, light:
- `--bg` #F6F4EF (warm paper), `--surface` #FFFFFF, `--surface-2` #FBFAF7, `--border` #E3DED4,
  `--text` #1E2226, `--text-muted` #676C73, `--text-faint` #959AA1
- `--accent` #1F6F5C (moothold green), `--accent-hover` #175848, `--accent-soft` #E3F0EB, `--on-accent` #FFFFFF
- `--highlight` #C4552D (terracotta: unread dots, "new" markers, mentions; never large areas)
- `--danger` #B42318, `--warning` #B54708, `--success` #1F6F5C
Colour, dark: `--bg` #131518, `--surface` #1B1E22, `--surface-2` #22262B, `--border` #2E333A, `--text` #E7E4DE,
  `--text-muted` #A1A5AB, `--accent` #4DB394, `--accent-soft` #1D3A32, `--highlight` #E07A52.
Shape and depth: radius 6 px (controls), 10 px (panels); 1 px borders instead of shadows; shadow only on
popovers, menus, modals and the composer. Spacing grid 4 px (4, 8, 12, 16, 24, 32, 48).
Icons: Lucide paths, 1.75 stroke, 16/20 px, `currentColor`.
Category colours: admin-chosen; shown as a 3 px left bar or a small dot + name, never as large filled pills.
Contrast: WCAG AA in both modes (the customizer warns when an admin picks colours that fail).

## 4. Layout patterns
- **Top bar** (56 px, `--surface`, bottom border): logo (or forum name in Fraunces), primary nav
  (Latest, Categories, Unread for members), search field that expands, "New thread" button (accent),
  notification bell with count, avatar menu. Mobile: logo + search icon + bell + avatar; nav moves to a bottom
  tab bar (Home, Search, New, Notifications, Me).
- **Home / latest**: a dense list, not cards. Each row: category bar, title (16/600), one-line excerpt
  (`--text-muted`), up to 4 participant avatars (24 px), reply count, views, last activity ("vor 5 Min.",
  absolute time in `title`). Unread rows have a terracotta dot. Pinned rows have a pin icon. Header row with
  sort tabs (Latest / Top / Unanswered) and a category filter.
- **Categories page**: table-like list: colour bar, name + description, threads, posts, latest thread with avatar.
- **Thread**: title in Fraunces 30 px, category + tags under it, then posts. Post = avatar (40 px) left, header
  line (display name 600, @username muted, role chip, relative time), body in 70ch, quiet action row on hover/focus
  (reply, quote, react, share, more). OP is not boxed differently, posts are separated by a 1 px border, not by
  cards. Desktop: a sticky right timeline (post 3/12, jump to date). The composer opens as a bottom drawer.
- **Composer**: title, category select, markdown with toolbar (bold, italic, link, quote, code, list, image),
  write/preview tabs, drag-and-drop or paste images with upload progress, @mention and :emoji: autocomplete,
  draft autosave ("Entwurf gespeichert"), Ctrl+Enter submits.
- **Profile**: cover image (optional), avatar 96 px, name, bio, joined/last seen, stats, tabs (activity, threads,
  replies, reactions, badges).
- **Admin**: fixed left sidebar (240 px) with grouped sections, content area with page title + short help text,
  settings as sections with labels on the left and controls on the right, sticky "Save changes" bar appearing only
  when something changed, toasts for results. Every admin page has a useful empty state.

## 5. Copy
Short, human, specific, in the forum language (de/en). Buttons say what happens ("Thread erstellen",
"Änderungen speichern"). Empty states explain and offer the next step ("Noch keine Kategorien. Lege die erste an,
damit Mitglieder posten können." + button). Errors say what to do. Times relative with absolute on hover.

## 6. Motion and states
150-200 ms ease-out on hover/focus/menus; no bouncing, no parallax. Visible focus ring (2 px accent, offset 2 px).
Skeletons for async lists, optimistic UI for reactions. `prefers-reduced-motion` disables animation.

## 7. How a page is "done"
1. Screenshot desktop 1440x900 and mobile 390x844, light and dark (`devteam-browser look` or Playwright).
2. Check against this file: banned list, tokens, layout pattern, copy, empty/error states, keyboard focus.
3. No horizontal scrolling at 360 px; tap targets >= 40 px on mobile.
4. Fix, re-screenshot, then commit. The supervisor reviews the same screenshots.
