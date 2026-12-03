# PRMS theme instructions

- Use Figma as the source of truth for visual design. Finalized website frames take priority over generic component styles when they differ.
- Use original design assets. Implement layouts in code and keep screenshots for reference and review.
- Keep homepage hero content in the front page's ACF fields. Preserve the hero video's Figma crop, keep its poster eager-loaded, and respect reduced-motion preferences.
- Record missing Figma specifications for follow-up before treating any provisional value as finalized.
- Build custom PHP templates with ACF Pro and reuse template parts and components.
- Keep editor-managed content configurable in WordPress. Version ACF field configurations with ACF Local JSON in `acf-json/`.
- Use global CSS variables for design tokens, native CSS and vanilla JavaScript.
- Follow WordPress coding standards. Sanitize input and escape output for its context.
- Use accessible, semantic HTML.
- Give the homepage Services section `id="services"` so the Primary Menu link works from the homepage and inner pages. Use smooth scrolling for the anchor, respect reduced-motion preferences, and add an appropriate scroll offset if fixed UI obscures the destination.
- Give the homepage Industries section `id="industries"` so the Company footer link works from the homepage and inner pages.
- Get explicit approval before introducing dependencies.
- Keep credentials, database dumps, WordPress core and premium plugin files out of Git.
- Get explicit approval before committing or pushing.
- Test every change before merging or deploying.
