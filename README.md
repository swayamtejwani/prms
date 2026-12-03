# PRMS WordPress theme

## Initial site setup

With PRMS active, run these commands from the WordPress installation directory. On multisite, pass the intended site with WP-CLI's `--url=<site-url>` option.

```sh
wp prms setup --dry-run
wp prms setup
```

Review the dry run before applying it, especially the current Reading settings and any existing menu assignment. Run one setup process at a time. If a run stops after some changes have been applied, review another dry run before retrying.

Setup creates the seven missing published pages and matches existing pages by their top-level slugs. An unpublished page occupying a required slug stops setup for editorial review. Existing page content stays intact. Home becomes the static front page and Blog becomes the posts page. Permalink settings stay as configured.

The command creates or reuses **Primary Menu** and assigns it to the **Primary** location. It reuses matching items and orders the managed links as Home, About, Services, Jobseekers, Digitalmarketing, Blog, FAQ, and Contact. Managed links are placed at the top level. Unrelated items retain their relative order and hierarchy. The previous menu is retained if the Primary location is reassigned.

Services uses the full homepage URL with the `#services` fragment. Setup retargets an existing matching Services item in place when available. The link reaches the intended section from any page once the homepage template contains `id="services"`.

Footer setup creates or reuses the Services, Company and Resources menus. The Services items share the provisional homepage anchor, and Industries uses the homepage `#industries` anchor. Setup reports Resources destinations it cannot verify and skips those items. The WordPress privacy policy setting takes precedence over the matching page slug.

With ACF Pro active, setup fills empty header links and footer copy. It preserves existing values, including a disabled scam alert. In **Theme Settings → Footer Settings**, editors can override the footer logo, configure social profiles, or supply the developer credit link. The default developer credit appears as plain text until a URL is configured. The copyright field accepts `{year}`, which displays the current year in the WordPress site's timezone. Setup can be rerun after activating ACF Pro.

### Homepage hero

Edit **Homepage — Hero Section** on the static front page. Setup fills fields that have no saved value and retains saved empty fields. The default buttons point to Contact and Jobseekers.

The original MP4 and its WebP poster are bundled with the theme. Setup imports both into the Media Library when their ACF fields are unset and reuses the marked attachments. To replace them, edit **Hero Video** or **Hero Video Poster / Fallback Image** on Home. The bundled files also serve as fallbacks. The decorative video plays muted and inline, with a play/pause control. Visitors who prefer reduced motion can start it manually.
