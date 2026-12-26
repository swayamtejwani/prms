# PRMS theme instructions

- Use Figma as the source of truth for visual design. Finalized website frames take priority over generic component styles when they differ.
- Use original design assets. Implement layouts in code and keep screenshots for reference and review.
- Keep homepage hero content in the front page's ACF fields. Preserve the hero video's Figma crop, keep its poster eager-loaded, and respect reduced-motion preferences.
- Record missing Figma specifications for follow-up before treating any provisional value as finalized.
- Build custom PHP templates with ACF Pro and reuse template parts and components.
- Keep editor-managed content configurable in WordPress. Version ACF field configurations with ACF Local JSON in `acf-json/`.
- Use global CSS variables for design tokens, native CSS and vanilla JavaScript.
- Prefer Flexbox for CSS layouts throughout the PRMS theme. Use CSS Grid only when the layout requires alignment across both rows and columns.
- Use the standard responsive breakpoints for all future homepage sections and inner pages. Desktop starts at 1025px, tablet spans 768px–1024px, and mobile ends at 767px. Apply `@media (max-width: 1024px)` for tablet and smaller and `@media (max-width: 767px)` for mobile. Add component-specific breakpoints only when needed to solve a layout issue.
- Follow WordPress coding standards. Sanitize input and escape output for its context.
- Use accessible, semantic HTML.
- Give the homepage Services section `id="services"` so the Primary Menu link works from the homepage and inner pages. Use smooth scrolling for the anchor, respect reduced-motion preferences, and add an appropriate scroll offset if fixed UI obscures the destination.
- Give the homepage Industries section `id="industries"` so the Company footer link works from the homepage and inner pages.
- Get explicit approval before introducing dependencies.
- Keep credentials, database dumps, WordPress core and premium plugin files out of Git.
- Get explicit approval before committing or pushing.
- Test every change before merging or deploying.

## Reusable Page Builder

- Build future editable page sections as variants of the approved `page_sections` Flexible Content layouts wherever possible. Add a layout only when the module library cannot express the verified structure.
- Register each layout and supported variant in the shared renderer allowlist. Keep retrieval and normalization separate from view templates. Use the existing asset handles, components and design tokens.
- Scope IDs, ARIA references and JavaScript to each module instance. Preserve public anchors and test multiple instances on the same page.
- Version field changes in ACF Local JSON and update the architecture documentation. Keep global Theme Settings, native posts and structured job records separate. Do not switch the homepage off its legacy adapters until migration and cutover are explicitly approved.

## Figma workflow

- Minimize Figma MCP requests because the project uses a free Figma Starter account.
- Retrieve design context once per page wherever possible.
- Store retrieved design specifications, screenshots and original assets locally for subsequent implementation and validation.
- Reuse previously retrieved design context instead of requesting the same information repeatedly.
- Do not invoke Figma MCP for routine CSS corrections, responsive adjustments, ACF changes or functionality fixes when sufficient local references exist.
- If Figma authentication expires, continue using available local specifications wherever possible.
- Never repeatedly retry failed Figma requests.
- Report any design details that could not be verified.

## Staging deployment

- Deploy `main` through **Actions → Deploy PRMS theme**. For a manual deployment, start a fresh run on `main`. Keep Hostinger Git auto-deployment disabled for this site.
- Use the repository secrets `SSH_HOST`, `SSH_USERNAME`, `SSH_PORT`, `SSH_PRIVATE_KEY`, `SSH_KNOWN_HOSTS` and `DEPLOY_PATH`. Keep strict host verification and the canonical PRMS theme path checks in place.
- Keep deployment scoped to theme files. Changes to database setup, WordPress configuration or Rsync deletion require separate approval.
- Troubleshoot using the workflow logs and the steps in `README.md`. Verify the deployed SHA and staging page after a manual run.
