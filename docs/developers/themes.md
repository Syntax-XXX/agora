# Themes

!!! warning "Being built"
    The default theme is being redesigned right now, and the theme SDK (a `theme.json` format, a customizer with
    live preview in the admin area, `make:theme` and `theme:pack` commands) is a planned milestone. This page
    describes the design system themes build on and what a theme package looks like today.

## Design tokens

Colours, fonts, radii and spacing in Moothold's CSS are CSS custom properties. A theme mostly overrides these
properties and rarely needs new selectors. The default theme uses:

```css
:root {
  /* colour, light */
  --bg: #F6F4EF;          /* page background, warm paper */
  --surface: #FFFFFF;     /* panels, lists, the top bar */
  --surface-2: #FBFAF7;
  --border: #E3DED4;
  --text: #1E2226;
  --text-muted: #676C73;
  --accent: #1F6F5C;      /* links, primary buttons, focus rings */
  --accent-hover: #175848;
  --accent-soft: #E3F0EB;
  --highlight: #C4552D;   /* unread markers, mentions; never large areas */

  /* type */
  --font-display: "Fraunces", Georgia, serif;
  --font-mono: "IBM Plex Mono", ui-monospace, monospace;
}
```

Body text uses IBM Plex Sans. Dark mode sets the same properties with dark values. The exact list of tokens is
being finalised with the new default theme; the full design direction is in
[`DESIGN.md`](https://github.com/Syntax-XXX/moothold/blob/master/DESIGN.md).

## Guidelines

- **Contrast**: text must reach WCAG AA (4.5:1, large text 3:1) in light and dark mode.
- **Self-hosted fonts and images**: ship fonts as `woff2` inside the theme, with their license. No Google Fonts or CDNs.
- **Quiet surfaces**: borders instead of heavy shadows, radius at most 12 px, no gradients on content.
- **Mobile first**: no horizontal scrolling at 360 px width, tap targets at least 40 px.

## A theme package today

A theme is a package with `"type": "theme"` (see the [Extension SDK](extensions.md) for the manifest). Its bootstrap
class adds a stylesheet that overrides the tokens:

```php
public function register(Api $api): void
{
    $api->addAssets('css', '/assets/css/theme.css', 100); // load after the core styles
}
```

```css
/* assets/css/theme.css */
:root {
  --bg: #FFFDF8;
  --accent: #8A4B2A;
  --accent-hover: #6F3B20;
  --accent-soft: #F4E7DE;
}
```

## Planned: theme SDK

- `theme.json` with `extends`, token values, images (logo, favicon, banner, background), settings and template
  overrides
- A customizer in the admin area with live preview, contrast warnings, and import/export of customisations
- `php bin/moothold make:theme`, `theme:validate` and `theme:pack`
