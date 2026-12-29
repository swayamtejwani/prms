# Page-module mapping

The [inventory](figma-section-inventory.md) records the observed source frames. The mapping below is the approved destination architecture. Phase 1 ships the [shared foundation and verified Home variants](module-library.md#phase-1-implementation). Repeated slugs on the same page are intentional. Nested regions mapped to one module are rendered in Figma order within that module.

## Home — `2058:1570`

| Node | Region | Proposed owner |
| --- | --- | --- |
| `2058:1571` | header | Shell |
| `2058:1596` | hero | hero |
| `2058:1618` | trust-strip | trust_strip |
| `2058:1639` | about | split_content |
| `2058:1655` | services | feature_grid |
| `2058:1782` | employer-vs-seeker | audience_panels |
| `2058:1799` | why-prms | feature_grid |
| `2058:1856` | industries | feature_grid |
| `2058:1917` | how-we-work | process_steps |
| `2058:1951` | dark-stats | stats |
| `2058:1968` | testimonials | client_testimonials |
| `2058:1994` | jobs-cta | split_content |
| `2058:2012` | blog-section | post_collection |
| `2058:2052` | final-cta | call_to_action |
| `2058:2073` | footer | Shell |

## About — `197:4`

| Node | Region | Proposed owner |
| --- | --- | --- |
| `197:5` | header | Shell |
| `197:30` | hero | hero / split_editorial |
| `197:47` | who-we-are | split_content / editorial |
| `197:62` | our-approach | process_steps / editorial |
| `197:89` | our-vision | call_to_action / photo_statement (subtle photo) |
| `197:96` | why-prms | feature_grid / icon_features |
| `197:147` | mission | call_to_action / statement |
| `197:154` | our-values | feature_grid / numbered_values |
| `197:176` | our-philosophy | call_to_action (photo_statement) |
| `197:183` | industries | feature_grid / sector_cards |
| `197:254` | final-cta | call_to_action / simple_dark |
| `197:265` | footer | Shell |

## Digital Marketing — `215:4`

| Node | Region | Proposed owner |
| --- | --- | --- |
| `215:5` | header | Shell |
| `215:30` | hero | hero / split_editorial |
| `215:47` | introduction | split_content / text_columns |
| `215:57` | services | feature_grid / photo_modal |
| `215:92` | pr-brand-management | split_content / service_detail |
| `215:117` | social-media-marketing | split_content / service_detail |
| `215:142` | publications-campaign | call_to_action (photo_statement) |
| `215:149` | why-choose-us | feature_grid / numbered_rows |
| `215:171` | our-approach | process_steps / connected |
| `215:216` | final-cta | form_section / consultation |
| `215:254` | footer | Shell |

## Jobseekers — `2036:2`

| Node | Region | Proposed owner |
| --- | --- | --- |
| `2036:3` | header | Shell |
| `2036:28` | hero | `hero / job_search`, with keyword search |
| `2036:57` | job-categories | `job_directory / openings`, with in-place category filtering and an All Categories reset |
| `2036:90` | job-results | Same directory row, scoped View All interaction and native job permalinks |
| `2036:205` | job-detail-panel | Omitted per the approved Jobseekers scope |
| `2036:269` | why-prms | `feature_grid / job_benefits` |
| `2036:306` | resume-cta | `split_content / resume_dark` |
| `2036:320` | career-guidance | `feature_grid / guidance_cards`, seeded with placeholder links |
| `2036:357` | final-cta | `call_to_action / simple_light`, one resume CTA |
| `2036:366` | footer | Shell |

## Job Details — `2036:412`

| Node | Region | Proposed owner |
| --- | --- | --- |
| `2036:413` | header | Shell |
| `2036:438` | breadcrumb-bar | Job template |
| `2036:445` | job-header-section | Job template |
| `2036:466` | job-content-container | Job template + form_section partial |
| `2036:600` | similar-jobs-section | job_directory partial |
| `2036:670` | resume-cta | split_content partial |
| `2036:684` | footer | Shell |

## Blog Listing — `2037:730`

| Node | Region | Proposed owner |
| --- | --- | --- |
| `2037:731` | header | Shell |
| `2037:754` | hero | hero |
| `2037:766` | categories-section | post_collection |
| `2037:780` | featured-section | post_collection |
| `2037:800` | blog-section | post_collection |
| `2037:929` | newsletter | form_section |
| `2037:938` | final-cta | call_to_action |
| `2037:945` | footer | Shell |

## Blog Details — `2038:1005`

| Node | Region | Proposed owner |
| --- | --- | --- |
| `2038:1006` | header | Shell |
| `2038:1029` | reading-progress-track | No visible track in the retrieved desktop frame |
| `2038:1031` | back-link-container | Article template |
| `2038:1036` | article-hero | Article template |
| `2038:1044` | article-body-layout | Article template |
| `2038:1080` | author-container | Omitted per the approved Blog Details scope |
| `2038:1087` | related-articles-section | post_collection partial |
| `2038:1123` | career-cta-section | call_to_action partial |
| `2038:1129` | footer | Shell |

## FAQ — `2040:1205`

| Node | Region | Proposed owner |
| --- | --- | --- |
| `2040:1206` | header | Shell |
| `2040:1231` | faq-hero | hero |
| `2040:1237` | search-and-tabs | faq_explorer |
| `2040:1249` | faq-content-section | faq_explorer |
| `2040:1281` | need-more-help | call_to_action |
| `2040:1292` | final-cta | call_to_action |
| `2040:1301` | footer | Shell |

The editable FAQ preset uses `hero/centered_intro`, `faq_explorer`, `call_to_action/support` and `call_to_action/tinted_simple`. The desktop source is verified. Tablet and mobile keep the same order with responsive gutters, wrapping category controls and compact vertical spacing. Figma only exposes the first answer and does not show category membership. The preset adapts the other answers from the existing PRMS FAQ and groups candidate assessment and cultural-fit questions under Jobseekers.

## Contact — `2042:1351`

| Node | Region | Proposed owner |
| --- | --- | --- |
| `2042:1352` | header | Shell |
| `2042:1377` | hero | hero |
| `2042:1392` | contact-options | feature_grid |
| `2042:1426` | contact-form-section | form_section |
| `2042:1465` | office-info-section | office_information |
| `2042:1498` | location-section | location_map |
| `2042:1506` | trust-message | call_to_action |
| `2042:1511` | final-cta | call_to_action |
| `2042:1520` | footer | Shell |

The Contact preset uses `hero/contact_split`, `feature_grid/contact_options`, `form_section/enquiry`, `office_information`, `location_map`, `call_to_action/contact_trust` and `call_to_action/tinted_simple`. The office street address and directions are editable. The map asset is illustrative and the directions open an address search. The form requires a name, email, interest and message. Phone and company are optional. Enquiries are stored privately and their notification recipient is configured in Contact Enquiries settings.

## Routing and ownership

- **Home** retains `front-page.php` as the route entry point. The Flex list preserves all 13 positions, including the published-post-dependent Insights slot. Read and render sections independently so zero Insights results do not suppress Final CTA or the footer.
- **About, Digital Marketing, Jobseekers, FAQ and Contact** use the normal Page context and a shared Flexible Content renderer. Preserve ordinary editor content for pages with no builder configured. Existing Jobseekers links and the existing `digitalmarketing` slug stay valid.
- **Blog Listing** uses `home.php` for the configured WordPress posts page. Its banner is a static PHP template. The newest published post becomes the featured article for the selected category. The main query excludes that post and supplies nine articles per page for the shared homepage card component. Category links and Load More work in place, with same-page links as a fallback. Newsletter signup lives in `newsletter/` and records addresses privately under **Posts → Newsletter**.
- **Blog Details** uses native `single-post.php`, the native post body and attachments, and a heading-based table of contents. The article shows the publish date, reading time, and a modified date when it differs from the publish date. It includes share controls, related cards, and the careers CTA. Author details, views, comments, and likes are omitted from the article page.
- **Job Details** uses a future `single-jobs.php` template. The breadcrumb and header/body derive from the job record. The application form uses trusted server-side job context. Similar jobs and resume CTA reuse the module renderers without creating synthetic WordPress Pages for individual jobs.
- **Jobseekers search** can submit a validated GET query to the directory instance. Keep category and result regions in one module so selected filters and pagination share query state. The expanded preview is separate and uses the same job data source. Multiple directories on one page need independent query state and only one canonical default result target.
- The two photo-backed statements are mapped from targeted screenshots. Confirm original background assets, crop, overlay and responsive behavior before implementation.
