# PRMS — Page Builder field specification

Phase 1 implements this schema as one Local JSON group, `group_prms_page_builder`, titled **PRMS — Page Builder**, using the location `post_type == page`. Its top-level field is **Page Sections** (`page_sections`, Flexible Content, key `field_prms_page_sections`). All 16 layouts are available to Pages. Use version-controlled globally unique layout and field keys, with layout-qualified prefixes for all nested fields. A field name such as `heading` may repeat across layouts because it is local to a layout. Keep Header Settings and Footer Settings separate and unchanged. See the [module library](module-library.md) for renderer coverage and deferred integrations.

## Common conventions

- **Required** refers to a newly authored row and its selected variant. Legacy adapters must preserve incomplete/cleared data and hide absent markup. Fields below are optional unless stated required. Variant selections are required on all layouts that list variants; use the internal value `variant` for the **Design Variant** select. Defaults below apply when creating a new row or inserting an explicit preset. An empty saved value is never replaced at render time.
- Every row gets **Section Anchor** (`anchor`, optional text, unique on the page, empty default) and **Instance ID** (`instance_id`, text managed by the application and readonly to editors, generated once). Use an allowlisted anchor format and a stable internal ID. IDs are plumbing rather than styling controls. Where legacy Hero or Split Content uses a bundled fallback, carry a renderer-managed symbolic asset key alongside the optional attachment field (hidden Text, allowlisted values, default empty). Clear the key when the editor explicitly removes that media.
- Where used below: **Eyebrow** `eyebrow` (Text), **Heading** `heading` (Text unless stated), **Description** `description` (Textarea unless stated), **Image** `image` (Image returning attachment ID), **Primary CTA** `primary_cta` and **Secondary CTA** `secondary_cta` (Link returning array), and **Icon** `icon` (Select of registered original asset keys). Preserve link title, URL and target. WYSIWYG stores raw editor HTML and renders via context-appropriate filtering. Image metadata and alt text come from WordPress. Keep CSS values, typography, arbitrary class names, scripts and inline styling out of ACF.
- Defaults provisioned from the live legacy source take precedence over theme seeds. Bundle presets are deliberate imports into new rows, with translated text resolved once according to the site policy. Original design media should be verified and stored as attachments or symbolic bundled-asset keys. Never put an environment-specific attachment ID in JSON or retain a temporary Figma URL.
- Define field-key-based ACF conditional logic for conditional fields below, and enforce equivalent server-side constraints. Gate functionality on active supported variants and ignore irrelevant fields. A list or result query with no renderable content may omit its region.

## 1. Hero · `hero`

- Variants `home_video`, `split_editorial`, `job_search`, `centered_intro`. Default `split_editorial`.
- Heading `heading` (Textarea, required), Eyebrow, Description, **Heading Highlight** `heading_highlight` (Text, Home only), **Tagline** `tagline` (Text, Home and split editorial). Image `image` shown for split editorial, job search and Home; Home uses it as poster/fallback. **Video** `video` (File return ID, MP4, Home only). Primary CTA and Secondary CTA shown for eligible split/Home variants. **Search Destination** `search_destination` (Post Object, single Page ID, required for job search), **Resume Link** `resume_cta` (Link, job search only). Job keyword and approved location terms come from directory data/configuration.
- Home preset comes from `inc/hero.php`, legacy ACF and bundled fallback paths. Other variants start with blank copy and media. Do not infer required inner-page CTA destinations.

## 2. Trust Strip · `trust_strip`

- **Items** `items` (Repeater, at least one row for a new module). Each row has Icon (required; existing calendar-check, building, users, map-pin keys) and **Label** `label` (Text, required).
- Home preset uses Trust Strip setup defaults in current order. Preserve current configured rows or absence. Compact styling and hidden decorative icons are renderer defaults.

## 3. Split Content · `split_content`

- Variants `about_home`, `editorial`, `careers_resume`, `service_detail`. Default `editorial`.
- Eyebrow, Heading (required), Description (WYSIWYG to preserve About HTML and longer copy), Image, **Media Side** `media_side` (Select image left/right, default right, only editorial/service detail; Home About and Careers use their established sides). Primary CTA and Secondary CTA when relevant. **Highlights** `highlights` (Repeater, editorial/service detail only; Label Text required, Description Textarea optional, Icon optional). **Callout** `callout` (Group, editorial only; Heading Text, Description Textarea; optional and omitted when empty).
- Home defaults and assets from `inc/about.php` and `inc/careers.php`. Maintain any plain-text legacy description with safe line breaks when mapped to rich text. Careers uses the existing Jobseekers destination when that is how the legacy CTA resolves. New editorial variants have empty content by default.

## 4. Feature Grid · `feature_grid`

- Variants `service_modal`, `service_links`, `editorial_features`, `numbered_values`, `industry_tiles`, `guidance_cards`, `contact_options`. Default `editorial_features`.
- Eyebrow, Heading, Description. **Action Label** `action_label` (Text, modal only, default Learn More for new modal presets).
- **Cards** `cards` (Repeater, at least one for new rows). **Title** `title` (Text, required), Eyebrow (contact options), Description, Icon (required for new modal and industry rows, available for editorial and linked services), **Illustration** `image` (Image ID, guidance variant), **Action** `link` (Link, linked services/guidance/contact options), **Dialog Content** `modal_content` (WYSIWYG, modal only, optional to retain existing cards without modal content), **Full Row** `full_row` (True/False, industry tiles only, default false). Generate numbering in presentation where already used. Keep card length flexible.
- Home Services uses current defaults and icon allowlist from `inc/services.php`. Home Why and Industries use their exact template data and original asset keys; seed Retail using the full-row flag. Other variants start empty. Add verified original icon sets through the asset registry.

## 5. Audience Panels · `audience_panels`

- **Employer Panel** `employers` and **Jobseeker Panel** `jobseekers` (Group). Each contains Eyebrow, Heading, Description, **CTA** `cta` (Link). Require useful content in at least one group for a new layout. Identical repeatable group names across rows remain scoped.
- Use existing role ordering, panel style and defaults from `inc/employer-jobseeker.php`. Resolve Contact and Jobseekers from existing Pages when explicitly seeding an unconfigured preset. Omit empty panels.

## 6. Process Steps · `process_steps`

- Eyebrow, Heading (required), optional Description. **Steps** `steps` (Repeater, at least one). Each row has **Title** `title` (Text, required), Description (required for new rows). Generate step number and connector eligibility from row order and responsive rules.
- Home preset copies the four existing Recruitment Process template steps. About/Digital presets are separate content and start blank pending approved copy.

## 7. Statistics · `stats`

- **Accessible Label** `accessible_label` (Text, default PRMS statistics), **Animate Counters** `animate` (True/False, default true for the Home preset), **Statistics** `items` (Repeater, minimum one). Each row has **Value** `value` (Number, integer ≥ 0, required), **Suffix** `suffix` (Text), and Label (Text, required).
- Home preset uses 12+, 1500+, 50+, 30+ and their existing labels. Preserve final values as server-rendered text with reduced-motion and no-script fallback. No layout-height fields.

## 8. Client Testimonials · `client_testimonials`

- Eyebrow, Heading, **Client Logos** `logos` (Repeater; Logo `image` Image ID or approved original key, mutually exclusive, at least one required per logo; **Original Asset** `asset_key` Select; **Client Name** `label` Text required for meaningful alt text). **Testimonial** `testimonial` (Group; **Quote** `quote` Textarea, **Role** `role` Text, **Organization** `organization` Text). Require a logo or quote for new rows. Keep quote ornament in the renderer.
- Home preset uses the four bundled logos in order with intrinsic dimensions and existing quote/attribution. Verify media reuse before representing the originals as IDs. No carousel or new quotes by default.

## 9. Post Collection · `post_collection`

- Variants `latest`, `archive`, `related`; default `latest`. Eyebrow, Heading, Description. **Post Limit** `limit` (Number, integer, required for latest/related, default 3, bounded by server policy). **Category Filter** `categories` (Taxonomy, native category term IDs, optional, multiple, latest only, save/load terms disabled). **Featured Post** `featured_post` (Post Object, native post ID, optional, archive only). **Show Category Filters** `show_categories` (True/False, archive only, proposed default on). Archive uses native pagination and related uses current article context. No per-card copy fields.
- Home preset copies Insights eyebrow/title and latest count. Preserve date DESC/ID DESC, ignore sticky precedence, publish-only/public/password-free filter and no empty state wrapper. News/featured/related policy requires editorial review. Existing cards derive media/title/excerpt/terms/permalink from posts.

## 10. Call to Action · `call_to_action`

- Variants `dark_cards`, `simple_dark`, `simple_light`, `support`, `statement`, `photo_statement`. Default `simple_dark`. Eyebrow (where variant shows it), Heading, Description, Primary CTA and Secondary CTA (hidden for statement variants); require visible copy or a link for new ordinary CTA rows. **Background Image** `background_image` (Image ID, required for new photo statements, hidden elsewhere). **Feature Cards** `features` (Repeater, dark_cards only; Title Text and Description Textarea both required per new row).
- Home preset uses existing Final CTA defaults and Contact links only if unset during explicit setup. About Vision/Mission and the verified photo statements can use the statement variants. Use exact approved media and art direction for photo statements, with no assumed source asset.

## 11. Job Directory · `job_directory`

- Variants `openings`, `similar`; default `openings`. Eyebrow, Heading (required), Description. **Show Category Browser** `show_categories` (True/False, openings only, default true), **Category Eyebrow** `category_eyebrow` (Text) and **Category Heading** `category_heading` (Text) when browser is shown. **Industry Filter** `industries` (Taxonomy IDs, future job industry only, openings, optional and no save/load terms), **Page Size** `page_size` (Number, integer and bounded, required), **More Jobs Link** `more_jobs` (Link, openings optional). Similar uses the current job and excludes it. Proposed defaults six openings and three similar jobs, subject to requirements review.
- Titles, dates, location, application destinations and company data come from job records. Decide URL/pagination and filter rules before applying them to live routes.

## 12. Job Preview · `job_preview`

- Eyebrow, Heading (required), **Featured Job** `job` (Post Object, future job ID). Require a job when using fixed selection. Default no selected job. Render only a publicly available job. A results-driven mode is deferred until the panel interaction is verified. Reuse role-summary/data markup; no duplicate text/requirements fields in the module.

## 13. FAQ Explorer · `faq_explorer`

- **Search Placeholder** `search_placeholder` (Text, optional; preset from approved copy). **Categories** `categories` (Repeater; **Key** `key` Text and **Label** `label` Text, both required and unique keys). **Questions** `questions` (Repeater, one or more; **Question** `question` Text, **Answer** `answer` WYSIWYG, **Category Key** `category_key` Select from configured categories, required only if categorized; validate cross-reference). **Show Search** `show_search` (True/False, default true). Category tabs shown with configured categories; generate All in renderer.
- Proposed empty questions/categories by default. Approve copy before import and define accessible no-results and no-JS states.

## 14. Form Section · `form_section`

- Variants `consultation`, `newsletter`, `enquiry`, `application`. Eyebrow, Heading, Description, optional Primary CTA (consultation only), **Form Configuration** `form_key` (required Select from approved handler IDs, constrained to variant), **Submit Label** `submit_label` (Text, optional override), **Privacy Link** `privacy_link` (Link optional). **Form Heading** `form_heading` (Text, consultation only, for a second heading inside the form panel).
- Proposed handler schemas follow the verified form slots. Consultation has name, email, phone, company, and message. Enquiry adds interest. Newsletter has email. Application uses server-resolved job, name, email, CV URL and cover letter cap. Confirm requiredness, validation, processing destination, retention, anti-spam, HTTP/error states and consent with the owner before enabling forms. No handlers, recipients, arbitrary embed HTML or credentials are stored in builder content. Default no active form.

## 15. Office Information · `office_information`

- Eyebrow, Heading (required), Description (WYSIWYG). **Address** `address` (Textarea), **Telephone** `telephone` (Text, normalize safe tel link), **Email** `email` (Email), **Business Hours** `hours` (Repeater; Label Text and **Hours** `time_range` Text, both required). Display only populated channels. No assumed address, map coordinate or office hours by default.

## 16. Location Map · `location_map`

- **Map Title** `heading` (Text optional), **Directions Link** `directions` (Link, required), **Static Map** `image` (Image ID optional). Use neutral absence of the map image with a functional directions link if approved. A third-party provider is a separate implementation decision. Default no destination or map.

## Separate record models

- **WordPress posts** retain existing title, content, excerpt, publication date, authors, terms, attachments, permalinks, and migration/SEO metadata. Derive reading time only after confirming the display rule. Define related selection and canonical archive behavior before implementation. Existing drafts stay drafts.
- **Jobs** propose a separate `prms_job` post type in a site plugin or existing job integration, with native title, editor content, excerpt and status. Proposed reusable fields include job reference, company/display label, location, employment type, experience range, requirements/responsibilities where independently queried, availability/closing date and approved application destination. Use controlled industry/employment/location terms where filter and admin workflows require them. Lock in canonical URL format, publication and vacancy expiry policy, authoritative data source, application controls and privacy requirements before registering any schema. Applications are operational data; the presentation builder does not store applicant details.
