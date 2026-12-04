# PRMS Wix blog migration report

The isolated WordPress installation at `http://prms-local.invalid` contains 12 PRMS drafts. The previously approved trial draft was reused and the remaining 11 articles were imported. All use the local WordPress account mapped to Prashanth. The original Wix source URLs and IDs are stored on the drafts.

| Check | Result |
| --- | --- |
| Draft status, source ID, title, slug, excerpt, author and publication date | Matched all 12 RSS entries. Dates preserved in UTC and converted to WordPress local time. |
| Complete article text and formatting | Full normalized visible text matched the Wix article bodies. Preserved 364 paragraphs, 27 lists, 65 bold elements and 13 italic elements. Wix used bold paragraphs for visual subheads. The source bodies contained no semantic heading tags. |
| Featured and inline images | All 12 original images exist as readable WordPress attachments. Each draft reused its featured attachment inline and references its local upload URL. The inspected source images supplied empty alt attributes, which were preserved. |
| Hyperlinks | The inspected article bodies contained no hyperlinks. No internal cross-links required rewriting. All 12 article destination candidates are in the CSV. |
| SEO and taxonomy | All 12 original SEO titles and descriptions are stored as migration metadata and recorded in the CSV. No Wix categories or tags were available to import. WordPress can apply its ordinary default category. |
| Wix-specific markup | No Wix image URLs, Ricos wrappers, or embedded scripts were found in stored draft content. |
| Duplicate prevention | A full repeat run reused all 12 drafts and left the 12 attachment records unchanged. |

The [redirect CSV](local-redirect-map.csv) uses the isolated site's URLs as permalink candidates. Generate a fresh mapping on staging after approval, then confirm published URLs on the intended host before configuring any redirects. SEO plugin field mapping remains a separate step if the target site requires it.

The [Hostinger runbook](README.md#hostinger-staging-runbook) covers the separate script transfer, database backup, dry run, draft import and verification. Staging and production were untouched.
