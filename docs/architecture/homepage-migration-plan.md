# Safe homepage migration plan

Phase 1 provides the schema and parallel renderer. The homepage still uses the legacy path. The migration command can save and verify builder rows. Changing the renderer is a separate step.

## Goal and invariants

Move the current homepage into the proposed `page_sections` field while preserving what editors saved and what visitors see. The seven legacy ACF groups and their postmeta remain intact during rollout. Keep Header and Footer Theme Settings, menus, Reading options, original article data, assets/media library and deployment settings outside the migration. Run only on the existing static front-page ID resolved from `show_on_front` and `page_on_front`; confirm the page exists and satisfies the site's publish policy. Never assume a slug, post ID or host from a developer machine.

## Source to destination

Rows are in render order. **Absent**, **saved empty**, **invalid/dangling reference**, and **saved value** are separate source states. Capture raw source shape and the legacy renderer's effective behavior. Resolve a legacy fallback only when the current renderer would show it in the target environment. Report invalid references and existing visible fallbacks separately. Do not turn intentionally hidden rows into visible default content.

| # | Legacy source | Destination | Preservation rule |
| --- | --- | --- | --- |
| 1 | `hero_eyebrow`, `hero_heading`, `hero_heading_highlight`, `hero_description`, `hero_tagline`, `hero_image`, `hero_video`, `hero_primary_cta`, `hero_secondary_cta` | Hero `home_video` | Preserve poster and MP4 IDs, fallback rules, highlight, links and order. Keep asset fallback as original symbolic ID when applicable. Retain eager poster, crop, accessible play/pause and reduced motion. |
| 2 | `trust_items`, `_prms_trust_strip_initialized` | Trust Strip | Copy each icon/label, preserving order and clearing. Unset or hidden stays non-rendering. |
| 3 | `about_eyebrow`, `about_heading`, `about_description`, `about_image`, `about_cta` | Split Content `about_home` | Copy raw WYSIWYG, ID, and link. Preserve legacy image fallback/omit conditions and existing decorative circle. |
| 4 | `services_eyebrow`, `services_heading`, `services_cta_label`, `services_items`, `_prms_services_initialized` | Feature Grid `service_modal` | Copy icon, title, description and raw `popup_content` into `modal_content` byte-for-byte at the data layer. Preserve default vs cleared behavior, dialog/inline fallback and canonical `#services`. |
| 5 | `employers`, `jobseekers` and their stored prefixed child meta | Audience Panels | Preserve both groups, role order, individual links and configured-but-empty panel state. Include unchanged effective defaults only for missing groups. |
| 6 | Static Why PRMS template data | Feature Grid `editorial_features` | Copy exact names/descriptions and six original icon keys, gutter/styling variant and `#why-prms`. |
| 7 | Static Industries template data | Feature Grid `industry_tiles` | Copy exact mapping and order. Preserve Retail full-row flag and canonical `#industries`. |
| 8 | Static Recruitment Process template data | Process Steps | Copy heading, eyebrow and four steps. Derive numbering and preserve connector rules and `#recruitment-process`. |
| 9 | Static Statistics template data | Statistics | Copy numeric values, suffixes, labels and animation setting. Keep browser fallback and `#stats`. |
| 10 | Static Testimonials template data and original assets | Client Testimonials | Copy logo order, symbolic references, quote and attribution; preserve `#testimonials`. |
| 11 | `careers_eyebrow`, `careers_heading`, `careers_description`, `careers_image`, `careers_primary_cta`, `careers_secondary_cta` | Split Content `careers_resume` | Copy existing image ID and both complete links. Keep absent-media layout, crop and `#careers-cta`. |
| 12 | Native Insights query + section labels | Post Collection `latest` | Preserve count 3, publication and password filters, secondary ID order, sticky handling and `#insights`. Keep the row even when no cards currently render. |
| 13 | `final_cta_heading`, `final_cta_description`, `final_cta_features`, `final_cta_primary`, `final_cta_secondary`, `_prms_final_cta_features_initialized` | CTA `dark_cards` | Copy feature order, links and cleared fields. Keep hidden when empty and retain `#final-cta` when visible. |

Apply the canonical public anchor to the corresponding designated instance, retaining the navigation script's Home versus Services behavior. Inspect production hash usage before renaming any section fragments or moving required targets. Generated internal ARIA IDs may change, but public anchors must resolve exactly once, even when modules repeat.

## Migration command and persistence

Run the preflight with the PRMS theme and ACF Pro active on the intended WordPress installation:

```bash
wp prms migrate-homepage --dry-run
```

The command checks the static homepage and registered layout fields, lists all 13 proposed rows, and compares legacy and candidate section output in memory. It reports visibility, public anchors, link and media reference counts, attachment IDs, bundled asset keys, and fingerprints without printing section copy or link destinations. A difference or existing Page Builder metadata, including a previously cleared field, returns a nonzero dry-run exit code. The comparison checks rendered text and references, so verify formatting, media delivery and interactive behavior in a browser before cutover.

For apply, pause edits to Home, supply the two approved dry-run fingerprints and use a private backup directory with permissions `0700`. On an installation where the command is available, run:

```bash
wp prms migrate-homepage --apply \
  --source-sha="$source_sha" \
  --candidate-sha="$candidate_sha" \
  --backup-dir=/home/u105158520/prms-backups
```

The command creates and verifies a private JSON snapshot of legacy and existing builder metadata for Home before saving. It serializes apply runs with a database lock and records a pending checkpoint before writing. It then reads the saved rows through ACF, compares their values and rendered output, confirms the legacy data is unchanged, and marks the migration verified. An exact repeat of a verified apply exits without saving. If verification fails or the process stops after saving starts, retain the backup and review the pending checkpoint before attempting recovery. The legacy renderer stays active throughout.

After the cutover code is deployed to staging and approval is recorded, run from the staging WordPress directory:

```bash
wp prms homepage-renderer builder
```

This checks all 13 saved rows against the verified migration checkpoint and updates only the staging homepage renderer selection. After switching, verify the homepage as a logged-out visitor, including all sections, hero video and poster, image assets, Services popup content and keyboard controls, and the Services and Industries anchor links. Clear the homepage page cache if it still serves the legacy output.

To roll back the renderer, run `wp prms homepage-renderer legacy` and verify the logged-out homepage again. This preserves both copies of the homepage data.

1. **Baseline and backup.** Export the database and a scoped, access-restricted manifest of applicable Home postmeta, legacy attachment IDs, links, nested repeater rows, hashes and plugin/schema versions. Capture HTML and desktop/tablet/mobile screenshots with and without published Insights posts; use fixtures or an isolated clone to test configurations without editing live posts. Capture effective output while ACF Pro is active. Back up the builder-owned keys and cutover flags separately before any write.
2. **Preflight and dry run.** Implement `wp prms migrate-homepage --dry-run`. Require ACF Pro, registered source/destination keys, expected site/front-page context, and valid legacy source references. For dry run perform no writes, lock creation, migration markers, attachment imports or cache flushes. Print a sanitized manifest of proposed rows, visibility, counts, missing assets, anchors, destination state and blockers. Fingerprint normalized source and proposed destination values, including IDs and cleared states. Do not log unrestricted HTML or private URLs in shared logs.
3. **Convert through ACF.** Reuse source accessors where safe, read raw postmeta and ACF state deliberately, and write via `update_field( field_prms_page_sections, ... )` using layout names and actual registered subfield keys, including nested Group/Repeater entries. Use deterministic IDs for the original row sequence, stable across retries. Use existing media references or original bundle keys, with no new uploads. Keep a value format/cleared-state contract for legacy snapshots. Never recreate deleted service or Final CTA rows from setup defaults unless the legacy renderer itself would still show those defaults.
4. **Protect existing builder edits and recover from interruption.** Refuse a nonempty or explicitly empty existing builder value unless it is a recognized prior migration. Compare a stored source/version hash and current normalized builder snapshot before any repeat action. If exact, exit without writes. If the source or target drifted, report differences and stop; never auto-merge or replace editor rows. For apply, serialize using a per-site/front-page lock and coordinate an editor pause. Re-read hashes immediately before writing. Record a pending checkpoint and destination snapshot, verify round-trip equality, then mark completed. A partial write remains on legacy rendering. Recovery from a known pending run can resume only after verified generated-state match or restore the scoped pre-write snapshot. Treat a zero/false update result as ambiguous until read back; ACF writes multiple metadata keys, so a single API call is not proof of atomicity.
5. **Cut over separately.** Keep a site/front-page opt-in switch separate from row count and migration completion. Until verified, Home uses its legacy renderer. On cutover use only the builder, including if editors later intentionally clear all rows. Do not reattach legacy content to a configured empty page. Preserve legacy asset enqueue behavior on the fallback path. Leave legacy groups read-only or hidden only after editorial acceptance and confirmed rollback procedures.
6. **Rollback and retirement.** First switch Home back to legacy rendering; retain builder edits for diagnosis/reconciliation. If needed, restore only this migration’s destination metadata from the scoped snapshot after reviewing editor changes. Full backup restore is disaster recovery and could overwrite unrelated writes. Retire legacy setup branches/data only in a separate approved change after parity, rollback rehearsal and a retention window.

## Implementation and validation sequence

1. Approve the 16-layout inventory, variant choices and open design questions. Agree on blog/Jobs routes and form owners.
2. Establish shared layout registry, asset registration, native page fallback, data adapters, anchors, repeat-safe JS and template partials. Create Local JSON. Keep current homepage unchanged while establishing parity.
3. Implement the Home adapters and dry-run converter. Validate schema round-trips using an isolated WordPress with the target ACF Pro version. Test first migration, no-op reruns, changed source, edited/cleared destination, concurrent/refused runs, missing ACF, invalid/dangling IDs and interrupted-run recovery.
4. On an approved staging clone, compare legacy and builder HTML, links and screenshots. Test section order and theme shell, row reorder/duplicate, IDs and ARIA, keyboard, phone/tablet layouts, Services modal text and focus, hero crop/play/pause, reduced motion, counters, image loading and zero/three-Insights scenarios. Verify native posts and legacy meta hashes remain unchanged.
5. Apply to the intended site only with explicit approval. Dry-run, back up, migrate with the legacy renderer active, verify, enable builder rendering in a controlled step, and rehearse switching back. Resume editing after acceptance.
6. Deliver inner Pages in groups: editorial (About/Digital), then FAQ/Contact, then the native Blog index/article templates and Jobs integration. Sequence form providers, personal-data handling, taxonomy/filter policy and content approvals before enabling those features.
