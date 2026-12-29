# PRMS WordPress theme

## Deploy the theme to staging

GitHub Actions deploys the latest `main` commit to [PRMS staging](https://prms.swayamtejwani.com/) over SSH and Rsync. Disable the legacy Hostinger Git auto-deployment for this site before enabling the workflow so only one system writes the theme files.

In the GitHub repository, open **Settings → Secrets and variables → Actions → Repository secrets** and confirm these six secrets.

| Secret | Value |
| --- | --- |
| `SSH_HOST` | Hostinger SSH hostname or IP address, without a URL scheme |
| `SSH_USERNAME` | SSH account that can write to the theme directory |
| `SSH_PORT` | Hostinger SSH port |
| `SSH_PRIVATE_KEY` | Full dedicated Ed25519 private key for non-interactive authentication |
| `SSH_KNOWN_HOSTS` | Host key entries verified through a trusted channel. For a non-default port, use the `[host]:port` entry format. |
| `DEPLOY_PATH` | `/home/u105158520/domains/swayamtejwani.com/public_html/prms/wp-content/themes/prms/` |

Pushes to `main` trigger deployment automatically. To deploy manually, open **Actions → Deploy PRMS theme → Run workflow**, select **main**, and start a fresh run. After it completes, compare the logged verified SHA with the intended commit and check the staging page. The workflow rejects stale runs, so use **Run workflow** to deploy the current tip if an older run is rejected.

The workflow lints PHP before opening SSH, then checks the remote WordPress installation and the canonical theme path. It transfers the committed theme files, including the ACF JSON and media assets. Files removed from Git remain on the server during this initial rollout. Theme deployment and database setup are separate operations.

### Troubleshooting deployment

- For a PHP lint failure, fix the reported file and run the workflow on the corrected `main` commit.
- For an SSH host key failure, verify the current Hostinger host key independently and update `SSH_KNOWN_HOSTS`. For authentication failures, check the host, port, username and matching authorized public key.
- For a remote path failure, verify that the exact theme directory already exists, is writable by the SSH account, and resolves to the expected location. Check for symlinks in the theme and confirm Rsync is on the remote SSH shell's path.
- If a verified deployment still looks stale, confirm that Hostinger Git auto-deploy is disabled and check any hosting, WordPress or CDN cache.

## Initial site setup

### Digital Marketing page

After deploying the theme with ACF Pro active, run `wp prms seed-digital-marketing --dry-run` and then `wp prms seed-digital-marketing --apply` from the WordPress root. The command targets the existing published Digital Marketing page and stops if the page has existing editor content or Page Builder data. It installs nine sections from Figma `215:4`, imports the original photos, and resolves both CTA links to the published Contact page. Edit the result under **Pages → Digital Marketing → PRMS — Page Builder**.

### FAQ

Run `wp prms seed-faq --dry-run` and then `wp prms seed-faq --apply` from the WordPress root with ACF Pro active. The command targets an existing empty page with the slug `faq`, requires published Contact and Jobseekers pages for the buttons, and preserves the FAQ page's publication status. It refuses to overwrite existing editor content or Page Builder data.

In **Pages → FAQ → PRMS — Page Builder**, open **FAQ Explorer** to edit the questions, rich-text answers, category labels, and search placeholder. To categorize a question, copy the matching key from the Categories repeater. Leave it blank for a question that should appear under All only. The desktop layout follows Figma `2040:1205`. The starter answer shown in Figma is carried over, and the other six are adapted from the [existing PRMS FAQ](https://www.prms.co.in/faq).

### Contact

From the WordPress root, run `wp prms seed-contact --dry-run` and then `wp prms seed-contact --apply`. The existing `contact` page must be empty and the Jobseekers page must be published. The command keeps the page's publication status and imports the original design assets. Update the office address, phone, email, business hours and directions in **Pages → Contact → PRMS — Page Builder**. Review the address and directions together before publication. The design contains conflicting city labels and uses an illustrative map, so the preset links to a Maps search for the displayed street address.

Under **Contact Enquiries → Settings**, enter one notification email or a comma-separated list (initially `swayam.tejwani@gmail.com`). WordPress sends each enquiry notification to all configured addresses. Under **Contact Enquiries → Submissions**, search by name or email, filter by interest, click the Submitted header to sort, and use the native Trash and bulk actions. The submission detail includes the message and mail status. A submission is saved before WordPress attempts email delivery.

To verify on an authorized test site, submit the form with a missing required value and an invalid phone, then submit a valid test enquiry. Confirm its fields and notification status in Submissions, check the configured inbox and the admin link in the email, then trash and permanently delete the test entry.

The consultation form uses the site's WordPress administration email as its recipient and WordPress mail delivery. Confirm mail delivery on staging before relying on the form for enquiries. The finalized source frame is desktop-only, so tablet and mobile follow the theme breakpoints.

### About page

The existing About page uses the shared Page Builder. To populate an empty About page once, run these commands from the WordPress root after deploying the theme with ACF Pro active:

```bash
wp prms seed-about --dry-run
wp prms seed-about --apply
```

The preset uses the ten sections from Figma frame `197:4`. It imports the four original photographs as editable Media Library fields and refuses to overwrite existing About page content or Page Builder rows. Work With Us and Hire Talent point to Contact, and Join Our Network points to Jobseekers. Edit the seeded sections from **Pages → About → PRMS — Page Builder**. About's tablet and mobile styling follows the theme breakpoints. The source frame is desktop-only.

For Home and About pages seeded before rich Hero headings and uploadable feature icons were introduced, run `wp prms update-builder-fields --dry-run` followed by `wp prms update-builder-fields --apply` after deploying the updated theme. The command adds inline highlight markup and assigns Media Library copies of the original icons without replacing existing icon uploads. It leaves the legacy homepage fields available for rollback.

The same command corrects six About Industry Expertise icons if they still use their original imported attachments. It preserves editor-selected replacements and reuses the matching original assets where Figma uses the same icon on multiple cards.

In a Hero heading, select the words and choose **Styles → Highlight** in the Visual editor, or use `<span class="prms-hero__highlight">…</span>` in the Text editor. Leave **Anchor** empty unless the section needs a link such as `#about-intro`.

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
