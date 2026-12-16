# Stage07 HTTP authentication integration evidence

Status: **stage07 isolated acceptance completed and verified on 2026-12-15** for the current repository identity/account/security contracts. This is not production readiness or authorization to cut over traffic. Production transport, TLS/proxy configuration and deployment validation remain stage11 gates, not deferred account functionality.

## Implementation

- Native Yii3 current-user authentication, identity repository, session and CSRF middleware, with a small Yii2 session/remember-cookie protocol adapter in [HttpAuth](../apps/yii3/src/Web/HttpAuth.php).
- Login and POST-only logout, default-enabled 30-day remember-me, password change, reset request and atomic reset consume wired through existing account/password services. No edits to the preceding subtask's Auth service/repository/identity files were made for this HTTP integration.
- Five failures per normalized username plus actual peer IP, sliding 900-second cache window, success clearing, and attempt logging. Reset requests retain the separate three-per-IP/900-second policy. Forwarded-IP headers are not trusted.
- Account profile/change require accessAdmin; management requires manageUsers. Profile always targets the authenticated identity and filters credential/role/status fields through the existing service. Account creation, update, deletion and last-super-admin denials exercised over HTTP.
- Native synchronizer CSRF rejects missing/invalid tokens with Yii2-compatible 400 responses before actions/limiter logging.
- Maintenance guest gating, safe generic errors with security headers, explicit unmatched-route 404, and canonical static-asset containment with an extension allowlist.
- Reset messages use the installed Symfony MailerInterface and MIME Email through [CaptureMailer](../apps/yii3/src/Web/CaptureMailer.php:13). Private runtime mail captures contain usable MIME messages and the existing JSON inspection metadata; there is no SMTP transport or external send capability. The native loader retains precedence while reusing the root-installed mail/MIME dependency, without bootstrapping Yii2 or editing manifests.
- [AccountAction](../apps/yii3/src/Web/AccountAction.php:20), [AccountService](../apps/yii3/src/Auth/AccountService.php:14) and the [account view](../apps/yii3/views/account/form.php) provide bilingual profile/password forms, management listing/search/pagination, create/update/delete, supported role/status preselection, validation redisplay and a permission-gated read-only login-attempt log. Existing field scopes and login policy are preserved; secrets are neither searchable nor rendered.
- [AvatarStorage](../apps/yii3/src/Web/AvatarStorage.php:10) validates real PNG/JPEG/WebP content and matching extensions up to 2 MiB. Profile/role/avatar references commit in one transaction. Failure removes staged files and retains the original row/photo; replacement/removal/deletion clean old bytes only after commit. STAGE07_AVATAR_PATH can select an isolated directory; default is native public/upload/avatar.
- [AccountAudit](../apps/yii3/src/Web/AccountAudit.php) records completed authorized account actions with the Yii2 route/action/actor/method/query envelope, actual peer IP and bounded user agent. Query capture is allowlisted; request bodies, passwords and reset tokens are excluded. Audit storage failure remains fail-open with a generic safe warning, matching the module behavior.

## Actual compatibility findings

The installed Yii2 implementation was read, rather than assuming a JWT or JSON-only cookie format. The cookie is an HMAC-SHA256 hex prefix followed by PHP serialization of the cookie name and JSON identity tuple. The tuple holds identity ID, auth key and duration. Signature validation precedes restricted unserialization; objects are not instantiated.

Actual HTTP Yii2 accepts Yii3-generated remember cookies and session files; actual HTTP Yii3 accepts Yii2-generated remember cookies and session files. Tests share only synthetic accounts, a random signing key, session name and isolated session directory.

Preserved policies:

- Session keys are Yii2-compatible; present auth keys are validated against the active identity every request. Legacy sessions with absent auth keys remain accepted, as in Yii2.
- No new authentication/absolute timeout is introduced.
- Remember cookies renew browser expiry on requests; the Yii2 wire protocol has no embedded server expiry timestamp. Key rotation or account deactivation invalidates credentials.
- Password change rotates the key without refreshing the current session's saved key: the next request invalidates that session, matching Yii2.
- Remember defaults true; unchecked remember removes the browser identity cookie. Login rotates and deletes the old SID. Logout destroys the session and expires browser cookies.
- Session and identity cookies remain host-only, HttpOnly, SameSite=Lax. A response adapter removes the installed Yii3 middleware's otherwise implicit Domain attribute.
- Bcrypt cost 13 and the prior service's password validation are unchanged.

No incompatible login/session policy requiring a user decision was encountered in these tested configurations. Sharing sessions across deployments still requires the same signing key, session name, backend/save path, serializer and compatible cookie scope. Cross-framework CSRF-token continuity is not promised; clients must load the target application's form.

## Configuration and isolation

[Web DI](../apps/yii3/config/di-web.php) requires an explicit signing key (minimum 32 bytes). It accepts a session-name override and a secure-cookie flag for HTTPS. These are isolated prototype settings, not production deployment defaults. HTTPS termination/trusted proxy behavior must be validated before deployment.

[HTTP tests](../apps/yii3/tests/auth-http.php) reuse the existing isolated contract helpers. Before DDL, the harness requires loopback MySQL port 13362 and exact normalized datadir:

`c:/users/admin/.copilot/session-state/da900383-237d-448e-b4ba-c60ebe7476f3/stage05-db`

Random disposable schemas, DML-only application users, temporary sessions, logs, limiter state and outbox files are removed in cleanup. Real HTTP servers bind only loopback ports 8137 and 8138. The new fixture corrects the older harness's text role-assignment user ID to the approved unsigned-integer schema; the schema guard was not bypassed.

## Verification on 2026-12-15

| Check | Result |
| --- | --- |
| Real HTTP auth/security/account suite | 197 passed, retaining the preceding 144 checks; 51 account checks plus 2 MIME/private-capture checks added |
| Original Yii2/Yii3 contract suite | 32 Yii2 + 34 Yii3 passed; equal final database state |
| Identity service suite, preceded by exact-datadir guard | 79 passed, including concurrency cases |
| Return URL validation | 8 passed |
| Error redaction | Passed; no exception/request secrets in response or log |
| Cache and lock suite | 244 passed, including real concurrent PHP processes |
| Native RBAC suite | 17 passed |
| Security slice | 10 passed |
| RBAC database comparison | 2,108 passed; 1,152 actual Yii2 decisions, 82 actions, 14 permissions |
| PHP syntax | 71 native application/config/public/test/view/message files passed |
| Whitespace errors | Git diff check passed |

HTTP coverage includes fixation and old-SID replay, actual bidirectional Yii2 interoperability, tampered remember cookies, renewal, inactive accounts, password key rotation, logout CSRF/cookie removal, reset non-enumeration/outbox/reuse/consume/replay/expiry, malformed form input, limiter count/window/normalization/success clear, profile IDOR/mass assignment, account CRUD/authorization/last-super-admin guards, maintenance, private paths and safe 500 headers.

## Acceptance closure and remaining deployment gates

[Account HTTP coverage](../apps/yii3/tests/account-http.php) runs only within the guarded authentication harness. It exercises localized forms and errors, literal bound search and pagination, login-log permission/method denial, escaped redisplay with no secrets, actual multipart uploads and byte-for-byte serving, spoofed/mismatched/oversize uploads, duplicate email/create rollback, injected avatar-write and role-assignment failures, replacement/removal/delete cleanup, last-admin rollback, audit envelopes and secret exclusion, audit outage, inactive/unknown reset neutrality and capture I/O failure neutrality. The identity harness now invokes the same exact-datadir guard before DDL; all 79 checks including real concurrency pass. Original page contracts remain 32 Yii2 + 34 Yii3 with equal final database state.

The [security slice](stage07-security.md) and [RBAC slice](yii3-stage-07-rbac.md) complete the other stage07 requirements. CAPTCHA is not added to login/reset because Yii2 does not require it. Public submission wiring belongs to stage09. Broader content/admin handlers belong to their migration stages; the 82-action matrix is authorization evidence, not a claim that those handlers are migrated.

Remaining gates and risks are explicit:

- Capture is functional, private and inspectable, not delivered email. Open the captured MIME message and use its relative reset path on the trusted isolated site. Production sender/domain, delivery transport, credentials, TLS and retention configuration remain stage11. Mail files contain bearer reset tokens and require trusted filesystem access; never expose runtime over HTTP. Root vendor mail/MIME must remain installed until native deployment packaging is approved.
- Production HTTPS Secure cookies, proxy handling, deployment/session storage, multiple-host limiter operation and staging validation have not been tested. No new login policy or reauthentication decision is needed for the tested interoperable configurations. Cross-framework CSRF continuity is not promised.
- A post-commit filesystem deletion failure can leave an orphan old avatar; it logs a generic warning and never deletes the newly committed image or loses account data. Avatar/runtime directories and parents must remain trusted. Real symlink escape HTTP coverage is explicitly skipped on this Windows host because symlink creation privilege is unavailable; canonical containment remains enforced.
- Deployed custom RBAC classes still require native rule ports; none are seeded by this repository. No production rule inventory or real data was accessed.
- The full stage06 data/settings suite, root PHPUnit, browser visual tests, static analysis, production load and actual 900-second waiting were not rerun. No dependencies were installed, manifests/root Yii2 files changed, or commits created.

No known account/email acceptance item remains deferred within this isolated stage07 scope. Do not treat isolated acceptance as permission to cut over traffic.
