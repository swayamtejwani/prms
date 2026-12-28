# Wix Jobs migration

The PRMS theme registers the `jobs` post type, `prms_job_category` taxonomy and **PRMS — Job Details** ACF field group. Public URLs use the `/jobs/` archive and `/jobs/{slug}/` job routes with pretty permalinks. The archive and single-job designs are separate work.

## Preview

Run these examples from the intended WordPress installation with the PRMS theme and ACF active. Keep the Wix export, mapping, logs and redirect CSV outside the website document root and Git.

```sh
wp prms import-jobs /private/Jobs.csv --dry-run
wp prms import-jobs /private/Jobs.csv --dry-run --format=csv > /private/jobs-import-preview.csv
```

The command performs a read-only preview. Shell redirection in the second example saves the output locally. The CSV records the source path, proposed destination, redirect requirement, import status and warnings. Check site routing for an existing `/jobs/` page or endpoint before rollout. Test the archive and singles in staging before activating redirects. If the Jobs routes are already deployed but fail to resolve, flush rewrite rules once with `wp rewrite flush` after approval. The importer never changes rewrite settings.

## Wix references

Use `--map=/private/job-references.json` with either mode once the exported Category and Company collections are available. Use this structure with the actual Wix IDs and verified labels.

```json
{
  "categories": {},
  "companies": {}
}
```

Each group maps a Wix UUID to a readable name. The command retains the raw references whether or not a mapping is supplied. It appends mapped category terms while preserving editorial terms, so a corrected category mapping may require reviewing and removing an earlier assignment. It preserves a saved Company when the source is blank or the reference remains unmapped. A supplied mapped company name updates the field.

## Apply after approval

Take a verified database backup and pause edits to imported Jobs while running the migration. Review a dry run with the same file and mapping immediately before applying.

```sh
wp prms import-jobs /private/Jobs.csv --apply
wp prms import-jobs /private/Jobs.csv --dry-run
```

Supply the same `--map` on both commands if using mappings. First-time records are drafts. Matching uses the Wix record ID rather than the editor-facing Job ID. Reruns can update imported values and preserve the status of matching posts. Published and scheduled jobs also retain their existing slug and editorial dates. Use ascending menu order with the WordPress post ID as a tie-breaker for repeated order values.

Blank records are skipped. Malformed records, duplicate Wix IDs, or ambiguous matches are reported as failures and left untouched. An apply can save other valid rows before reporting failures. Review any failed rows and rerun after resolving the issue. If the process was forcibly terminated, confirm it has stopped before clearing its lock with `wp option delete prms_jobs_import_lock`.

The preview compares job paths with and without their ending slash as equivalent. Redirects marked `301` are proposals. Confirm the final canonical URLs and test literal and encoded legacy URLs before redirecting traffic, especially the path containing an encoded slash. The importer does not install redirects or publish jobs.
