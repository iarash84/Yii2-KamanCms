# Stage 05 — isolated Yii3 content slice and decision gate

Date: 2026-12-14. Branch: migration/yii3. Inspected HEAD: 2fa44f9340272a1f115bf3c3014ec5f27013ba36.

## Scope and preservation

The working tree initially had no tracked changes and a pre-existing, untracked [Yii3 application](../apps/yii3/). That work was inspected, preserved, and corrected rather than replaced. An original copy excluding dependencies/runtime was saved in the system temporary directory named stage05-original-20261214-013502. This temporary backup is not a permanent version-control substitute.

No existing Yii2 application source, root dependency lock, deployment entry point, migration, production configuration, or real data was changed. No commit, push, deployment, dependency installation, or schema migration was performed. Composer's advisory lookup was the only intentional external request in this stage.

The local MySQL process was identified before mutation: MySQL 8.4.3, loopback port 13362, dedicated stage05-db data directory. The [contract harness](../apps/yii3/tests/contract.php) creates a synthetic source schema and seed, then clones its ten relevant tables into two independent randomly named stage05 databases. This is copied **synthetic subset data**, not a production dump or proof against every historical installation. Each app receives a separate restricted database user, sessions and runtime. Generated databases/users/runtime directories were removed after every run, including failed runs. The existing MySQL process was left running.

Existing public CSS and the font were copied into [isolated public assets](../apps/yii3/public/assets/copied/); CSS hashes were checked against the originals. No live uploads or private files were mounted. Mail uses the Yii2 test file transport; this slice sends no mail and starts no workers.

## Implemented architecture A03

- Independent [manifest](../apps/yii3/composer.json), [lock](../apps/yii3/composer.lock), [HTTP entry point](../apps/yii3/public/index.php), [DI configuration](../apps/yii3/config/di-web.php), and installed autoload tree. The lock contains 69 packages, versus the earlier 87-package evaluation superset.
- Native Yii3 HTTP runner, router, session, CSRF, identity/current user, validation/form hydration, database commands/transaction, translator, view renderer and file logging. No Yii2 model/runtime import into the Yii3 application.
- [Explicit input form](../apps/yii3/src/Content/PageEditForm.php), [page handler](../apps/yii3/src/Content/PageAction.php), and [query/write service](../apps/yii3/src/Content/PageRepository.php), not ORM/CQRS/generic repositories. Requests retain the existing base Page scope, snake-case date fields, separate English translations scope, and literal Page translation entity type. Writes are allowlisted; creator/updater come from the authenticated identity.
- Existing integer-type RBAC tables are converted to native Yii3 roles/permissions in a bounded compatibility snapshot. The [bridge](../apps/yii3/src/Rbac/Yii2RbacBridge.php) delegates permission evaluation to the installed Yii3 manager. Unsupported legacy rules fail closed without deserialization. [Item storage](../apps/yii3/src/Rbac/ReadOnlyItemsStorage.php) and [assignment storage](../apps/yii3/src/Rbac/ReadOnlyAssignmentsStorage.php) explicitly throw on all 15 mutation APIs.
- Public Persian/English page URLs, fallback content, publication visibility, test administrator login, guest redirect, accessAdmin plus managePages authorization, editing, validation, transactional translation writes, real CSRF and audit records.

## Executed evidence

Final [HTTP contract run](../apps/yii3/tests/contract.php): **32 Yii2 checks, 34 Yii3 checks, zero failed checks, equal selected persisted page/translation state**. Both real applications ran simultaneously on separate loopback ports (8137/8138), not mocked handlers. The two extra Yii3 checks concern its document language/direction/navigation and copied asset serving; the Yii2 comparison intentionally renders controller views without production layouts.

Coverage: Persian and English public display, hidden draft and missing content, guest GET/POST denial, real login CSRF missing/invalid rejection, wrong password and unknown user, successful editor/member login, native inherited editor permissions, member GET/POST forbidden, expected form field names, edit CSRF missing/invalid with no page or audit write, visible reserved-slug validation, required title, duplicate slug, invalid publication status, scheduled page without date, successful bilingual persistence and public readback, preserved creator/authenticated updater, missing edit target, and invalid translated slug leaving base content/translations unchanged. Measured editor audit rows: eight in each application. Equality covers the selected domain state, not every database column or response byte.

Additional results:

| Check | Result |
| --- | --- |
| [RBAC focused test](../apps/yii3/tests/rbac.php) | Passed: inheritance/denial, 15 mutation exceptions, unchanged snapshot |
| [Return URL test](../apps/yii3/tests/security.php) | Eight cases passed, including external/scheme-relative/backslash/CRLF rejection |
| Application-owned PHP syntax | 33 files passed, excluding dependencies/runtime |
| Composer platform requirements | All installed requirements passed on PHP 8.3.37 |
| Composer locked advisory audit | No known security vulnerability advisories found on execution date |
| Composer strict validation | Manifest valid; exit 1 from exact-version-constraint warnings; retained intentionally reproducible prototype pins |
| [Stage 03 package/API probe](../tests/bin/stage03-evaluate.php) | 104 checks passed against its existing isolated evaluation directory |
| [Stage 02 historical characterization](../tests/bin/stage02-characterize.php) | Not passed: historical disposable app lock differs; safety hash guard retained |

### Failures found and corrected

1. Yii2 test login initially failed while resolving its asset directory. The [isolated baseline bootstrap](../apps/yii3/tests/yii2-app.php) now explicitly sets repository vendor and asset aliases. CSRF and actual controllers were not disabled.
2. Original tests sent two different form payloads together, masking a field-contract mismatch. The alternate payload was removed and the Yii3 form/handler now consume the actual Yii2 protocol.
3. Missing public/edit rows caused Yii3 errors because the installed DB API returns null, not false. Both page and identity lookups were corrected; missing page HTTP checks pass.
4. Nominally read-only RBAC subclasses originally inherited mutations. Constructor snapshots and explicit mutation exceptions now enforce the boundary, with focused tests.
5. The first member POST test tried to fetch a token from an authenticated-login redirect. The harness now reuses the member session's valid token.
6. Language links originally pointed at unimplemented home routes. They now target the current translated page; language/direction/navigation are checked over HTTP.
7. Language validation was moved before saving; local return URL validation rejects browser backslash and encoded control-character ambiguities.

## Contract gaps and experienced replacement cost

| Area | Observed gap / remaining work |
| --- | --- |
| CSRF rejection | Yii2 returns 400, native Yii3 returns 422; both reject before domain/audit writes. No exact status parity claim. |
| Guest redirect | Yii2 uses an absolute login URL with session return target; prototype uses a relative login URL and validated explicit return target. |
| Login attempt tracking | Four Yii2 attempt records versus zero Yii3. Full throttling, lockout, remember-me, logout, reset flow, identity events and production security remain outside this prototype. |
| UI and rich text | Copied CSS/font and localized routes work. Minimal templates are not the full existing DOM/dashboard; rich text is escaped rather than processed by the existing purifier. SEO/media fields remain preserved in storage but are not all editable/rendered. Exact UI/HTML/SEO parity is **not achieved**. |
| Save destination | Existing successful redirect to the page index is retained, but the prototype does not implement that listing. It is an intentionally bounded edit-slice destination, not a fully navigable admin product. |
| RBAC boundary | Only rule-free existing-table snapshots tested; production-scale loading, cycles/custom rules/default roles and concurrent permission changes require later work. No new RBAC schema was installed. |
| Validation/data | Tested subset only; full media/SEO/date-format behavior, all translation attributes, uniqueness races and injected DB failures remain to characterize. |

Measured application-owned replacement surface, physical lines including comments/blanks (excluding vendor, copied assets, manifests/lock and this report): source 1,195; DI configuration 237; views 136; messages 28; public entry/router/local prototype stylesheet 156. **Total 1,752 lines across 29 files.** Test support adds 1,210 lines across five files. These totals include the pre-existing prototype; they are not all newly authored in this session and are not an estimate of the full migration.

Experience-based conclusion: the data/query/form and inherited RBAC boundary are feasible without Yii2 runtime imports, but this is not a rename-only migration. Form/view/helper compatibility and security lifecycle require explicit replacement and contract work. The currently missing UI, rich-text/SEO/media and authentication lifecycle work must be budgeted separately. A defensible whole-CMS time estimate cannot be inferred from this one slice; do not multiply this count into a completion percentage.

## Acceptance and decision

| Stage-05 criterion | Evidence / status |
| --- | --- |
| Separate minimal Yii3 application | Met for isolated prototype; independent runner, dependencies and configuration |
| Real localized display and edit, success/error | Met for the defined title/slug/summary/content/publication/English translation subset; real HTTP and persisted state checked |
| Test admin, permissions, guest/unprivileged checks | Met for rule-free inherited editor permissions and member/guest denial |
| Validation and real CSRF | Met for enumerated cases, including no-write checks |
| Copied database/files, no production mutation | Met using independently cloned synthetic subset and copied public assets; not a production-data rehearsal |
| Yii2 remains runnable | Met: current actual Yii2 controllers passed all 32 comparison checks; execution path/source unchanged |
| Investigate preserving appearance/data/URL/permission model | Met as feasibility assessment with explicit gaps; exact appearance and complete behavioral parity are not claimed |
| Failures, replacement size and continuation gate | Recorded here. **Stage 05 prototype decision gate reached; no stage 06 work authorized or started.** |

This completes the scoped prototype/evaluation, not the full content module, full security migration, or a deployable replacement. Any continuation requires user approval.

## Reproduction and rollback

Use the existing dedicated loopback MySQL instance only after verifying its executable/data directory and port. The harness refuses other DSNs, requires an explicit isolation flag, and generates its own scoped database users. In a Windows command prompt set the isolation flag to 1, administrator DSN to mysql:host=127.0.0.1;port=13362;charset=utf8mb4, and administrator user to root; provide the dedicated test instance password through its environment setting if configured. Never substitute production credentials. Then execute PHP with [the contract harness](../apps/yii3/tests/contract.php), [RBAC test](../apps/yii3/tests/rbac.php), and [security test](../apps/yii3/tests/security.php). Ports 8137 and 8138 must be free. The harness cleans only its generated fixture names and dedicated temporary runtimes, including on failure. Temporary loopback serving is not a production server configuration.

Rollback needs no data conversion: stop only prototype-owned HTTP processes and stop using the isolated Yii3 entry point. Yii2 entry points, migrations and data remain unchanged. Preserve the pre-existing untracked application; do not delete the whole apps directory. Session changes can be restored from the original temporary backup after comparison. Documentation changes can be reversed independently. No production routing switch occurred.

Unchecked: full PHPUnit/CI, real-browser responsive/keyboard/screen-reader acceptance, complete production layouts, real uploads/private storage, production data, full authentication/rate limiting, injected database faults, performance/load and production TLS cookie behavior. Main risk: treating a passing narrow fixture comparison as full security, visual, or data compatibility approval.
