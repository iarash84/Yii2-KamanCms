# Stage 08 — Public, multilingual site and SEO

Date: 2026-12-16  
Status: **Complete against the isolated synthetic acceptance scope.** No commit, push, release, or production change.

## Scope and implementation

The public Yii3 surface was exercised against the Yii2 baseline using independent disposable databases and synthetic fixtures. Public paths, translation and fallback, blog/category/tag filters, search, pagination, menus, SEO metadata, publication boundaries, dates, number formatting, HTML sanitization, stylesheet delivery, and rendered desktop/mobile appearance were covered. Forms remain in stage 09.

Implementation and test changes in this stage:

- [PublicSiteAction](../apps/yii3/src/Content/PublicSiteAction.php) and [PublicSiteRepository](../apps/yii3/src/Content/PublicSiteRepository.php): public rendering and repository behavior; correct the SQL string quoting, retain the legacy category/tag behavior, preserve Yii2's displayed MySQL `TIMESTAMP` wall time, return the full tag list and pagination totals used by the legacy blog sidebar/pager.
- [PublicIcon](../apps/yii3/src/Content/PublicIcon.php) and [PublicPagination](../apps/yii3/src/Content/PublicPagination.php): limited replacements for the legacy inline SVG icon widget and `LinkPager` markup (`ul.pagination`, prev/next, `data-page`), matching `frontend/widgets/Icon.php` paths and the Yii2 pager DOM.
- [PublicHtml](../apps/yii3/src/Content/PublicHtml.php): isolated writable HTMLPurifier cache.
- [Web DI](../apps/yii3/config/di-web.php), [public router](../apps/yii3/public/router.php), [security headers middleware](../apps/yii3/src/Config/SecurityHeadersMiddleware.php), [layout](../apps/yii3/views/layout.php), and [PublicMediaAction](../apps/yii3/src/Content/PublicMediaAction.php): public routes, layout, static root assets (`/js/app.js`, `/img/...`, `/robots.txt`) behind an extension allowlist and path containment, and a CSP hash for the inline theme script (`'sha256-+Y28bn3k4XxT3f5JS41q2RZiFt0LNY4vv2U+ETjXXf4='`; no `'unsafe-inline'`).
- Public views `views/site/home.php`, `views/site/faqs.php`, `views/site/portfolio.php`, `views/blog/index.php`, `views/blog/view.php`, `views/search/index.php`, plus `messages/en-US/app.php` and `messages/fa-IR/app.php`, aligned to the legacy markup (icons, summary line, breadcrumbs, portfolio header, footer "Job opportunity" link).
- [Public contract test](../apps/yii3/tests/public-contract.php), [Yii2 baseline app](../apps/yii3/tests/yii2-app.php), [Yii2 test router](../apps/yii3/tests/yii2-router.php), and [shared HTTP test helper](../apps/yii3/tests/contract.php): isolated live HTTP comparison, controlled static-file serving, complete stylesheet checks, and an optional longer startup wait for the Stage 08 fixture. The Yii2 test harness now sets `@webroot` to `frontend/web` and serves the same static extensions as a real deployment; the Yii2 application itself was not changed.
- [Migration plan](yii3-migration-plan.md): status and acceptance evidence.

New Stage 08 view/helper files:

- `apps/yii3/src/Content/PublicIcon.php`
- `apps/yii3/src/Content/PublicPagination.php`
- `apps/yii3/views/site/about.php`
- `apps/yii3/views/site/faqs.php`
- `apps/yii3/views/site/home.php`
- `apps/yii3/views/site/not-found.php`
- `apps/yii3/views/site/portfolio.php`
- `apps/yii3/views/blog/index.php`
- `apps/yii3/views/blog/view.php`
- `apps/yii3/views/search/index.php`

Public image/JS copies:

- `apps/yii3/public/assets/copied/img/portfolio/{analytics-platform,commerce-experience,hero-studio,mobile-banking}.webp`
- `apps/yii3/public/assets/copied/js/app.js`
- `apps/yii3/public/img/portfolio/{analytics-platform,commerce-experience,hero-studio,mobile-banking}.webp`
- `apps/yii3/public/js/app.js`
- `apps/yii3/public/robots.txt`

The existing `fonts.css`, `app.css`, and `design-system.css` were not changed; they were fetched from both live targets and compared byte-for-byte.

Temporary capture tooling and diagnostics were removed after use. The pre-existing Stage 07 working-tree changes were preserved; shared files were not wholesale reverted.

## Verification

| Check | Result |
| --- | --- |
| Isolated Yii2/Yii3 public HTTP contract | **Passed:** 69 Yii2 checks + 71 Yii3 checks; all assertions passed on the final run. |
| Security slice | **Passed:** 10 checks. |
| Stylesheet parity | **Passed:** `fonts.css`, `app.css`, and `design-system.css` each returned HTTP 200 from both targets and matched byte-for-byte by SHA-256. |
| Route/content contracts | **Passed for the enumerated synthetic scenarios:** legacy/localized paths, fallback, blog/category/query filters, pagination, search limits, menus, SEO fields, and expected 404s. |
| Publication/privacy fixtures | **Passed:** draft, scheduled, future-published, and expired pages returned 404; private markers were absent from the checked public output. No real content was loaded. |
| Date compatibility | **Passed:** Yii2 and Yii3 both rendered `1403/01/01 12:33`, with matching HTML `datetime="2024-03-20 12:33:00"`. |
| Rendered visual comparison (RTL/LTR, desktop/mobile) | **Passed:** headless Chrome (CDP) full-page screenshots of 9 pages × 2 viewports for both targets: `home-fa`, `home-en`, `about-fa`, `faqs-fa`, `portfolio-fa`, `blog-fa`, `blog-en`, `post-fa`, `search-en` at 1280×900 and 390×844. All 18 pairs have equal image size, equal content height, and **0% pixels changed** (threshold >8). No horizontal overflow; no difference in fonts, colors, landmarks, or loaded images. |
| Interactive comparison | **Passed and identical on both targets:** mobile nav toggles open, closes on Escape with focus returned, closes on toggle; theme light/dark/system switches update `data-theme`, `localStorage` and body background; theme icon is present as SVG; FAQ item starts closed, opens by click with visible answer, and has the SVG toggle. |
| Console/network comparison | No runtime errors on either target for any captured page. The only failed request is `favicon.ico` 404 on `home-fa` desktop, identical on both targets (the fixture has no favicon). |
| PHP syntax and whitespace | **Passed** for the PHP files checked; `git diff --check` passed. |
| Fixture cleanup | **Passed:** the HTTP harness reported removal of disposable schemas, application users, runtimes, sessions, logs, and media fixtures. |

Final HTTP command, from the repository root:

```powershell
$env:STAGE05_ISOLATED_TARGET='1'
$env:STAGE05_ADMIN_DSN='mysql:host=127.0.0.1;port=13362;charset=utf8mb4'
$env:STAGE05_ADMIN_USER='root'
$env:STAGE05_ADMIN_PASSWORD=''
php apps\yii3\tests\public-contract.php
```

The test ran only against the guarded loopback MySQL datadir and synthetic fixtures. No dependencies were installed and no external network, real user data, email delivery, or production service was used.

### Known non-visual differences

- Stylesheet link paths are `/css/...` on Yii2 and `/assets/copied/css/...` on Yii3; served bytes are identical.
- Some `href` values differ while resolving to the same page: Yii2 `/fa?language=fa` / `/fa?language=en` versus Yii3 `/fa` / `/en` for language/site links, and Yii2 `/fa/blog/index?...` versus Yii3 `/fa/blog?...` for filters and pager. Rendered output and behavior are identical.
- These were observed in the metrics capture and are intentional routing-cleanup differences, not appearance changes; redirect/URL details are covered by the HTTP contract.

## Acceptance status

| Acceptance item | Status | Evidence / limitation |
| --- | --- | --- |
| Public paths, legacy aliases, language prefixes, query routes, pagination, and 404 behavior | **Confirmed for the enumerated contract cases** | 140 HTTP assertions passed across Yii2 (69) and Yii3 (71). Not a claim about unlisted routes or untested redirect destinations. |
| Search, blog, category/tag filters, menus, translation and fallback | **Confirmed for the enumerated fixtures** | Actual Yii2 and Yii3 HTTP responses; category page exposes the same tag set and tag filtering is exercised. |
| Publication boundaries and private-data non-disclosure | **Confirmed for synthetic fixtures** | Draft/scheduled/future/expired 404 checks and marker checks passed. Production/unpublished records were not inspected. |
| Date, number, SEO metadata, and static stylesheet delivery | **Confirmed for tested cases** | Matching localized date and datetime attribute; SEO assertions and CSS delivery/hash comparison passed. |
| Preserve appearance and compare RTL/LTR on desktop and mobile | **Confirmed for the 9 sampled pages at 1280×900 and 390×844** | Full-page screenshots pixel-identical (0% diff) and interactive checks identical on both targets. Not a claim about every page or viewport. |
| Operational rollback | **Not exercised; no rollback required** | No production routing, schema, data, or asset change was made. Yii2 and its existing URLs remain untouched; returning traffic to Yii2 remains the rollback method. No cutover rehearsal was authorized or attempted. |

### Not reviewed

- Exact `Location` headers and redirect destinations, and route combinations not enumerated by the HTTP harness.
- Real screen-reader output, high-contrast/forced-colors modes, browser zoom, and physical touch devices.
- Viewports and pages outside the 9 sampled pages × 2 viewports above (for example category page, content pages, 404 page, intermediate tablet sizes).
- Real or production content, deployed schema variants, full root PHPUnit suite, and static analysis.

## Failures and resolution

- The initial stylesheet assertion looked for a design-system selector in `app.css`; it was replaced with checks for all three actual stylesheet resources and cross-target byte equality.
- The first date comparison exposed the legacy/new database-session timezone difference. Public blog rows now include a `CONVERT_TZ(..., '+00:00', 'SYSTEM')` value for display, and conversion failure for a non-null timestamp is surfaced rather than silently ignored. The live comparison now passes.
- Initial visual runs showed differences from missing root static assets (`/js/app.js`, `/img/portfolio/*.webp`), a CSP violation for the inline theme script, placeholder icon glyphs, missing pager/summary markup, and favicon. Fixed by the public router static allowlist, an exact CSP hash, the `PublicIcon`/`PublicPagination` helpers, view alignment, and setting `@webroot` correctly in the Yii2 test harness. Final comparison is 0% diff on all sampled pages.
- Early held runs were inconsistent under resource limits; the final held run served both targets within the readiness window and completed all captures.

## Rollback and change safety

There was no production deployment or real-data mutation. Test-only databases, users, runtimes, and uploaded fixtures were disposable and cleaned by the harness. If reverting this work is later requested, revert only Stage 08-owned hunks/files; retain unrelated pre-existing Stage 07 changes in shared files. The shared Yii2 application, schema, and content were not changed.
