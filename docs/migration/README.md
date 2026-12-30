# PRMS Wix blog migration

Run these commands from the target WordPress installation. Supply the real absolute paths and the login or ID of the existing WordPress user who should represent Prashanth. The script accepts only the 12-post PRMS feed. This directory is excluded by the theme deployment workflow.

```sh
wp --require=/absolute/path/migrate-wix-blog.php prms-migrate wix /absolute/path/blog-feed.xml --dry-run
wp --require=/absolute/path/migrate-wix-blog.php prms-migrate wix /absolute/path/blog-feed.xml --post=the-campus-to-corporate-transition-tips-for-new-graduates-entering-the-workforce --author=PRASHANTH_USER --map=/absolute/path/wix-trial-redirects.csv
```

The dry run fetches and validates article content and reports what would be created. The trial creates one draft and prints the candidate permalink. Use a new path for each CSV. Review the draft and verify the final published permalink before creating a redirect.

After approval, use `--all-drafts` in place of `--post` to import the remaining posts as drafts. Keep runs sequential. Existing migrated posts and attachments are reused, and existing post content is preserved. If a run stops after importing media, the next run can reuse those marked attachments.

Original Wix IDs, URLs and SEO metadata are stored in protected `_prms_wix_*` post fields. Map the SEO metadata to the target site's SEO plugin separately if needed. The script reports any failed thumbnail or taxonomy assignment for manual review.

## Hostinger staging runbook

Run this only after separate approval for staging. The local trial and full local import use an isolated database. The GitHub Actions workflow continues excluding `docs/`, so transfer the standalone script and RSS file separately. Run the transfer commands in Bash with your existing, verified Hostinger SSH configuration. The source RSS file is one directory above the theme checkout.

```sh
# From the PRMS theme checkout. Set this to your trusted Hostinger SSH alias.
staging_ssh=hostinger-prms
remote_dir=$(ssh "$staging_ssh" 'umask 077; mktemp -d "$HOME/prms-wix.XXXXXX"') || exit 1
scp docs/migration/migrate-wix-blog.php ../blog-feed.xml "$staging_ssh:$remote_dir/" || exit 1
printf 'Private migration directory: %s\n' "$remote_dir"
ssh "$staging_ssh"
```

In the remote shell, paste the printed private directory and verify the target before taking a backup or importing. Choose the existing WordPress account that represents Prashanth.

```sh
set -e
umask 077
site='/home/u105158520/domains/swayamtejwani.com/public_html/prms'
work='/home/u105158520/prms-wix.REPLACE_WITH_PRINTED_SUFFIX'
author='REPLACE_WITH_WORDPRESS_USER_ID_OR_LOGIN'

wp --path="$site" core is-installed
test "$(wp --path="$site" option get home)" = 'https://prms.swayamtejwani.com'
wp --path="$site" user get "$author" --fields=ID,user_login,display_name,roles
php -l "$work/migrate-wix-blog.php"

backup="$work/prms-before-wix-$(date +%Y%m%d-%H%M%S).sql"
wp --path="$site" db export "$backup" --add-drop-table
test -s "$backup"

wp --path="$site" --require="$work/migrate-wix-blog.php" prms-migrate wix "$work/blog-feed.xml" --dry-run --author="$author"
```

Review the dry-run output before applying it. Keep the SQL backup in the private directory outside the web root. Once approved for staging, run the following in the same remote shell. Keep the import sequential.

```sh
wp --path="$site" --require="$work/migrate-wix-blog.php" prms-migrate wix "$work/blog-feed.xml" --all-drafts --author="$author" --map="$work/staging-redirect-map.csv"
wp --path="$site" --require="$work/migrate-wix-blog.php" prms-migrate wix "$work/blog-feed.xml" --verify --author="$author"
wp --path="$site" post list --post_type=post --post_status=draft --meta_key=_prms_wix_post_id --fields=ID,post_title,post_name,post_date_gmt,post_status
wp --path="$site" post list --post_type=attachment --post_status=inherit --meta_key=_prms_wix_media_source --fields=ID,post_title,post_mime_type
```

Expect 12 migrated drafts and 12 source attachments for this feed. Open the drafts in WordPress admin and verify the post previews, featured images and final permalink structure before publication. The CSV records the Wix SEO values and proposed 301 destinations. Review those destinations after publishing and configure redirects in a separate approved step.
## PRMS cutover plugin

`prms-cutover.php` runs as a WordPress must-use plugin. It is installed in staging under `wp-content/mu-plugins/prms-cutover.php`. The theme deployment excludes this directory and the source in `docs/`. Include the plugin separately when preparing production and verify the resulting redirects and page metadata on the production hostname before cutover.

The plugin maps the two legacy job slugs containing encoded punctuation and the Wix category URLs with matching WordPress categories. The retired Energy, Law and Science category URLs have no matching WordPress category and still return 404. The plugin also exposes the imported blog SEO titles and descriptions and supplies descriptions for the main pages and public jobs.
