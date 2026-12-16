# Stage07 RBAC bridge, route policy and isolated evidence

Status: assigned RBAC slice verified on 2026-12-15. This is not full Stage07 acceptance or permission to cut over traffic.

## Implementation and parent integration

- [Yii2RbacBridge](../apps/yii3/src/Rbac/Yii2RbacBridge.php:16) retains the existing database-only constructor and access-checker interface. Existing current-user, page-guard and account-service callers require no changes.
- [RouteAuthorization](../apps/yii3/src/Rbac/RouteAuthorization.php:11) accepts the same access checker. Its [allows method](../apps/yii3/src/Rbac/RouteAuthorization.php:62) takes user ID, controller ID, action ID, optional resolved target-user ID and rule parameters. Pass controller/action IDs without the admin prefix. A null user, unknown controller or unknown action always denies. Profile/password-change targets must be the current identity; omitting the target means the action itself binds the current identity. Query-string IDs must not select a different profile.
- The parent HTTP slice must wire this route policy into migrated handlers/middleware. No changes were made to [web DI](../apps/yii3/config/di-web.php), [HTTP tests](../apps/yii3/tests/auth-http.php), Auth services, root Yii2 files, manifests or dependencies. The policy does not create handlers for routes that are not migrated yet. Callers still enforce HTTP verbs, CSRF, resource existence and safe target resolution.
- Both native read-only storages remain unchanged; their existing 15 mutation-denial checks still pass.

The bridge now checks role names as well as permissions, directly assigned permissions, inherited roles/permissions, all configured default roles (default guest, including for authenticated identities), permission and ancestor rules, and OR hierarchy branches. It follows Yii2's requested-item-first rule evaluation rather than the installed native manager's ancestor-first order. Path-local cycle detection prevents recursive hangs. No authorization result is cached: the same instance observes assignment revocation/grant and changed item rules.

Every check reads the four RBAC tables and constructs a native read-only snapshot. This intentionally favors correct revocation over persistent-worker caching; it is not a large-installation performance claim. Concurrent multi-table changes are not read under one transaction snapshot. Production concurrency/latency and transactional policy publication need separate validation.

## Actual stored rules, not role-name substitutes

Repository migrations and application source define **no concrete Yii2 rule implementations** and seed no rule rows. No real database was inspected to invent a production rule inventory.

The bridge reads actual serialized rule rows from the rule table. Objects are decoded with class instantiation disabled: database content cannot trigger constructors, wakeup hooks or class autoloading. Native handlers are explicitly registered by the exact stored Yii2 class name, not merely by role or permission name. A handler receives user ID, Yii2-shaped item attributes (including decoded item data), request parameters, and stored rule properties. It must port that known class's business logic. Missing, malformed, mismatched-name or unregistered rule classes fail closed by exception; they are never ignored or treated as unconditional grants. Existing generic error handling may return 500 for an unsupported rule, not 403.

The test worker creates real Yii2 rule subclasses, stores them through actual Yii2 DbManager, and independently executes them through Yii2. Native callbacks port their owner and ancestor-gate behavior, including stored custom property, item description/data and request parameters. Tests exercise owner/non-owner, missing parameters, direct assignment, ancestor denial, repeated calls with different parameters, invalid serialization and an unregistered class with a wakeup hook that must never execute. These are synthetic migration-schema rules, not a claim that arbitrary legacy PHP business logic can be automatically translated. Any deployed custom rule must be inventoried and explicitly ported before cutover. Object-valued item data is not instantiated and needs a deliberate port if used by a future rule.

## Current permission and role coverage

All 14 permissions created by the actual historical migrations are asserted exactly:

| Role grant | Permissions added at this level |
| --- | --- |
| editor | accessAdmin, manageContent, manageMenus, managePages, manageMedia |
| admin, inheriting editor | manageSettings, viewSubmissions, viewAudit, exportData, manageSystem, viewAnalytics, downloadResumes |
| superAdmin, inheriting admin | manageUsers, manageBackup |

The fixture additionally includes the configured guest default role, a synthetic unprivileged user role, a direct-permission-only identity, a gated role and owner-only identity. Null guest, assigned guest, unassigned identity, empty/zero IDs, inherited role-name checks and unknown items are compared against actual Yii2 DbManager. Default guest applies to both anonymous and authenticated identities; it does not bypass the admin authentication gate.

## Comprehensive current admin action matrix

All rows additionally require an authenticated identity and accessAdmin. The action inventory is checked against every current admin controller's declared action methods. Permission selection is independently compared with Yii2's existing module policy by reflection, without executing action bodies or touching real files/email. Unknown actions are denied explicitly, even on an otherwise recognized controller and even for superAdmin; this is stricter than Yii2's current controller-wide policy for future/unimplemented actions.

| Controller | Explicit actions | Additional permission |
| --- | --- | --- |
| about | index | accessAdmin |
| dashboard | index, layout | accessAdmin |
| user | profile, change | accessAdmin; own identity only |
| user | index, update, log, delete | manageUsers |
| audit | index | viewAudit |
| backup | index, create, restore | manageBackup |
| blog | index, view, category, create, update, delete | manageContent |
| carousel | index, create, update, reorder, delete | manageContent |
| category | index, update, delete | manageContent |
| faqs | index, create, update, delete, reorder | manageContent |
| home-section | index, create, update, delete, organize | manageContent |
| sample | index, create, update, delete | manageContent |
| contact | index, view, detail, create, delete | viewSubmissions |
| order | index, view, detail, create, delete | viewSubmissions |
| opportunity | index, view, detail, create, delete | viewSubmissions |
| opportunity | download | downloadResumes |
| notification | index, mark-all-read | viewSubmissions |
| export | index, download | exportData |
| media | index, delete-selected, delete | manageMedia |
| menu | index, create, update, delete | manageMenus |
| page | index, create, update, delete | managePages |
| setting | index, about, home, social | manageSettings |
| setting | system, email, maintenance, date-format, flush, clear | manageSystem |

There is no current analytics HTTP controller; viewAnalytics is nevertheless covered as a current migrated permission. No content-owner restriction was invented for editor CRUD: current Yii2 policy grants those actions by permission, not by content author. Ownership coverage is the existing self-profile/password boundary plus actual stored-rule owner checks.

## Guarded real database evidence

Run [storage checks](../apps/yii3/tests/rbac.php) with PHP, then [database checks](../apps/yii3/tests/rbac-db.php) with PHP. The database test uses [the exact existing target guard](../apps/yii3/tests/contract.php) also used by [HTTP auth tests](../apps/yii3/tests/auth-http.php:47), before DDL. It requires root on loopback MySQL port 13362 and exact normalized datadir:

c:/users/admin/.copilot/session-state/da900383-237d-448e-b4ba-c60ebe7476f3/stage05-db

A random disposable schema is created, all 22 root historical migrations are run unchanged in a separate Yii2 process, then only synthetic users, role assignments and rule fixtures are added. Assignment/user foreign keys remain enabled. The native process uses the installed Yii3 database driver; the comparator uses actual installed Yii2 DbManager and separate autoloading. Authorization queries preserve all four RBAC tables byte-for-byte; only subsequent explicit synthetic mutation tests change fixture state. Schema and temporary runtime cleanup run in a finally block, including on failed assertions. No network service other than this loopback DB, no real data, real application files, actual mail or HTTP server is used.

Verified output:

- 17 storage checks: inheritance, denial, 15 rejected mutations, unchanged snapshot.
- 2,108 DB checks passed.
- 1,152 actual Yii2 DbManager decisions compared exactly.
- 656 route/identity decisions across 82 current actions; all current controller action inventories and permission mappings covered.
- All 22 historical migrations and all 14 current permissions asserted.
- Same-instance revoke/grant and changed-rule tests; cyclic unassigned path denied; malformed/unregistered serialized rule denied without wakeup execution.
- All seven RBAC implementation/test PHP files passed syntax checking; workspace whitespace-error checking passed.

## Explicit gaps

The route-policy class is now wired into native account handlers and private resume download. [Account/email acceptance](yii3-stage-07-http-auth.md) reran the comparator (2,108 passed), storage checks (17 passed), original page HTTP contracts (32 Yii2 + 34 Yii3, equal database state), identity/concurrency (79 passed) and expanded auth/security/account HTTP suite (197 passed, previous 144 retained). Account index/update/log/delete require manageUsers in addition to accessAdmin; profile/change target the authenticated identity. This closes current-repository isolated stage07 acceptance together with the security slice.

Broad end-to-end HTTP coverage of all 82 content/admin handlers is not claimed; those handlers migrate in their assigned later stages. No custom production rule inventory was read; deployed custom rules still require explicit native ports. Root PHPUnit, full Stage06 suites, static analysis, browser tests, load testing and concurrent RBAC publication were not rerun. Production deployment validation remains a stage11 gate. No commit was created; unrelated working-tree changes were preserved.
