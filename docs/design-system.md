# PRMS design system

Use the finalized website frames for page styling and the brand component library for explicitly requested brand variants. This foundation uses the supplied Figma measurements and prepares components for future templates.

## Color and typography

`assets/css/variables.css` defines the exact red, navy, neutral and status palettes. Use semantic properties such as `--color-primary`, `--color-heading`, `--color-text` and `--color-border` in component styles.

Manrope is the heading family. Inter is the default website body and UI family. The local Latin upright variable WOFF2 files come from Google Fonts and carry their respective SIL Open Font License notices in `assets/fonts/`. Characters outside their coverage use the browser's font fallback.

| Scale | Size / line height | Weight | Tracking |
| --- | --- | --- | --- |
| Display XL | 72px / 80px | 800 | -2px |
| Display L | 56px / 64px | 700 | -1.5px |
| H1 | 48px / 56px | 700 | -1px |
| H2 | 36px / 44px | 700 | -0.5px |
| H3 | 28px / 36px | 600 | -0.3px |
| H4 | 22px / 30px | 600 | -0.2px |
| Body Large | 18px / 28px | 400 | normal |
| Body Medium | 16px / 24px | 400 | normal |
| Body Small | 14px / 20px | 400 | normal |
| Caption | 12px / 16px | 500 | 0.2px |
| Overline | 12px / 16px | 700 | 1.5px |
| Button | 16px / 24px | 600 | 0.3px |

Each scale entry exposes size, line height, weight and tracking properties under `--type-*`, and has a `.prms-type-*` utility. Choose heading tags by document hierarchy and apply a utility when the frame calls for a different visual size.

Use `.prms-hero-heading`, `.prms-hero-description` and `.prms-hero-eyebrow` for website hero typography. Apply `.prms-nav-link` and `aria-current="page"` to current-page navigation links.

## Layout

Use `.prms-container` inside full-width sections. Its content box reaches 1200px at a 1440px viewport with 120px on each side. At narrower widths the container contracts to retain the minimum gutter.

Prefer Flexbox for layouts. Use CSS Grid when alignment across both rows and columns is essential.

| Range | Viewport | Media query |
| --- | --- | --- |
| Desktop | 1025px and above | Base styles |
| Tablet | 768px–1024px | `@media (max-width: 1024px)` |
| Mobile | 767px and below | `@media (max-width: 767px)` |

Use these breakpoints for future homepage sections and inner pages. Add a component-specific breakpoint only when the standard ranges leave a layout issue.

The existing shared container retains its provisional 32px minimum gutter, reduced to 24px at 1024px, 20px at 768px, and 16px at 480px. These gutter thresholds are separate from the standard layout breakpoints.

Spacing tokens under `--space-*` cover 4, 8, 12, 16, 20, 24, 32, 40, 48, 64, 80, 96 and 120px. Radius tokens under `--radius-*` cover 4, 8 and 10px. The layout tokens also capture the 80px header, 140 × 50px logo, 24px navigation gap, 12px header CTA gap and 64px hero gap.

## Buttons

Combine `.prms-btn` with one of `--primary`, `--secondary`, `--outline` or `--text` using the full `prms-btn` prefix. Use `.prms-btn__icon` on 16px icons and hide decorative icons from assistive technology. The website outline is transparent by default. Set its `--button-background` to `var(--color-background)` when a section calls for a white fill.

Add `.prms-btn--large` for the Manrope library variant. The 100px library height is implemented as a minimum to let enlarged or wrapped text fit. Website buttons use intrinsic height. The verified neutral border alias supplies the gray for the large outline, since the brief gives no specific gray swatch.

Use a native `button` with `disabled` for unavailable actions. For unavailable navigation, omit `href` and render an anchor with `role="link"` and `aria-disabled="true"`. An unavailable link also omits `tabindex` and click handlers. `aria-disabled` communicates the state to assistive technology. Omitting the navigation target and handlers makes the link inert without JavaScript.

```html
<button type="button" class="prms-btn prms-btn--primary" disabled>Submit</button>
<a class="prms-btn prms-btn--outline" role="link" aria-disabled="true">View details</a>
```

Keyboard focus rings and disabled appearance supplement the supplied Figma styles.

## WordPress integration

Styles enqueue on the front end in this order: variables, reset, typography, layout, components, responsive, header, footer. The vanilla JavaScript entry point and navigation script load in the footer. Asset versions use file modification times when available.

The root `acf-json/` directory is ACF's default Local JSON location in the active theme. Header Settings defines two Link fields on Theme Settings. Assign a WordPress menu to the Primary location and fill in the links to display the calls to action. WordPress Custom Logo overrides the original logo exported from Figma.

The provisional header switches to its compact layout at 1200px and below. The menu disclosure supports Escape and returns focus to the controlling button. Submenu disclosures keep the parent page link independently accessible. The navigation and links remain available if JavaScript is disabled.

## Footer

The desktop footer uses the 1200px container with a 320px brand column and three 200px navigation columns. A 56px gap separates the columns, scam alert, and bottom row. The original logo and five Figma icons are bundled locally.

The provisional layout uses two columns at 1024px and below and a single column at 600px and below. The warning wraps and the bottom row stacks at the smaller breakpoint. Footer Settings belongs to the existing Theme Settings options page. Menu destinations are managed through the Footer Services, Footer Company and Footer Resources locations.
