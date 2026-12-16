# Stage07 CAPTCHA and private-resume HTTP security slice

Status: implemented and verified on 2026-12-15 in the isolated native prototype. Together with the completed [account/email acceptance](yii3-stage-07-http-auth.md) and [RBAC evidence](yii3-stage-07-rbac.md), this completes current-repository isolated stage07 acceptance, not production readiness or permission to cut over traffic.

## Scope and implementation

- Native session challenge and validation: [TextCaptcha](../apps/yii3/src/Security/TextCaptcha.php:11).
- Standalone bilingual JSON challenge/validation endpoint: [CaptchaAction](../apps/yii3/src/Security/CaptchaAction.php:15), registered in [web DI](../apps/yii3/config/di-web.php:203). GET at `/en/site/text-captcha` or `/fa/site/text-captcha` returns the question and native synchronizer CSRF token, never the answer. POST accepts the existing public-form field name `verifyCode`: success is 200 with a validity boolean; failure is 422 with the localized validation message. Both responses are no-store. This endpoint is a native integration seam, not an existing Yii2 route claimed as URL parity.
- Private read-only download at `/admin/opportunity/download?id=…`: [ResumeAction](../apps/yii3/src/Security/ResumeAction.php:15), using the existing [route authorization](../apps/yii3/src/Rbac/RouteAuthorization.php:60), current identity and shared opportunity data. Guest redirects to local login; authenticated callers require both accessAdmin and downloadResumes. viewSubmissions does not imply download. Checks precede record lookup; denial is 403, not a global 404. Authorized access streams the actual synthetic PDF as an attachment named for the record ID, with private/no-store caching.
- [Security header middleware](../apps/yii3/src/Config/SecurityHeadersMiddleware.php:13) and [maintenance middleware](../apps/yii3/src/Web/MaintenanceMiddleware.php:18) were compared with the root implementations.
- Added Persian challenge/error translations. No manifests, dependencies, root Yii2 files, existing Auth service logic, RBAC implementation or login/reset policy were changed by this slice. Pre-existing uncommitted native work was retained. No commit was created.

## Exact parity and deliberate safety decisions

### CAPTCHA

The actual [Yii2 component](../frontend/components/TextCaptcha.php:7) stores one challenge under the session key `publicForm.textCaptcha`. The native component preserves this key and shape, operands 2–9 plus 1–9, exact string comparison after trimming, repeat-read reuse, failure retention, success consumption and replay failure. A subsequent question read generates another challenge; random generation may produce the same arithmetic question, so tests do not require different text. The question is stored already translated, so a locale switch does not translate an outstanding challenge again. There is no challenge timestamp, TTL, attempt cap or refresh-on-read in Yii2; none was invented here. A legacy challenge without a timestamp remains valid.

The native runtime deliberately has **no testme bypass**. Root Yii2 only uses that constant when its test environment flag is enabled; real HTTP coverage uses production arithmetic and solves only the synthetic response. Nested/non-scalar answers fail without a server error. The native endpoint requires CSRF before consuming state. Unsupported PUT without CSRF fails 400; the installed router automatically answers OPTIONS with 204 and GET/POST Allow metadata without running the action.

Root login/reset forms do not use this CAPTCHA. They remain unchanged. Contact/order/opportunity forms and their full submission side effects remain stage09, not migrated by this security slice. The existing [Yii2 validator](../common/validators/TextCaptchaValidator.php:9) delegates to the same validation policy; native callers can use the native component's validation method when those forms migrate.

### Private resume

The existing [Yii2 action](../frontend/modules/admin/controllers/OpportunityController.php:98) uses a stored basename and serves a PDF attachment; [SecureUpload](../common/components/SecureUpload.php:47) generates a 40-character random PDF basename in private storage. Native downloads accept ASCII alphanumeric/underscore/hyphen PDF basenames, including generated names, but reject separators in either direction, dot entries, drive/stream names, other extensions, missing files and malformed IDs. Values are bound in the SQL query, not interpolated.

Canonical resolution must produce a readable regular file whose parent is exactly the resolved private root; file symlinks are rejected. This deliberately tightens Yii2's basename-only check and will not serve unusual historical non-PDF or punctuated filenames. No real filenames were inspected or changed. The default root is the existing repository storage/resumes directory, outside the public directory; the HTTP harness explicitly overrides it with a temporary synthetic directory using STAGE07_RESUME_PATH. Deployment must keep this directory and its parents trusted: this is not protection against a local privileged process racing filesystem replacement. Range/conditional-download behavior is not claimed equivalent to Yii2 sendFile.

The existing RBAC bridge/registry was reused without modification. The current Yii2 seed has no custom auth_rule. The completed [RBAC evidence](yii3-stage-07-rbac.md:1) and comparator exercise current roles/permissions plus explicit synthetic trusted-rule cases; no arbitrary serialized code was introduced.

### Headers and maintenance

Native responses now remove X-Powered-By, send nosniff, SAMEORIGIN, strict-origin-when-cross-origin, disabled camera/microphone/geolocation, enforcing CSP plus matching report-only CSP, and HSTS only when the effective request URI is HTTPS. Forwarded scheme headers are not trusted. Header wrapping remains outside error handling, covering redirects, validation, authorization, maintenance and generic errors.

Framing changed from the earlier native frame-ancestors none to self, matching Yii2's SAMEORIGIN/self policy. The native CSP otherwise intentionally retains the earlier prototype's tighter local-only assets rather than copying Yii2's HTTPS sources and unsafe-inline allowances. This is not a claim that the unmigrated legacy UI already works under this CSP; asset/browser parity must be revisited as those views migrate. HSTS matches Yii2's one-year/includeSubDomains value; HTTPS is covered by a middleware request test, not a real TLS/proxy deployment.

Maintenance policy is unchanged: boolean setting, guest-only gate, admin-prefix and terminal login/error exemptions, 503 with Retry-After 3600, authenticated-user exemption, and fail-open if settings storage is unavailable. CAPTCHA and reset request are not new exemptions. Maintenance HTML/visual error rendering is not claimed equivalent; native text remains safe.

## Isolation and verification

[The full HTTP harness](../apps/yii3/tests/auth-http.php:47) still calls the existing exact-target guard before DDL. It requires root on MySQL 127.0.0.1:13362 and exact normalized datadir:

`c:/users/admin/.copilot/session-state/da900383-237d-448e-b4ba-c60ebe7476f3/stage05-db`

Only random disposable schemas and DML-only application users are created. Servers bind loopback ports 8137/8138. Resume bytes, outside-root canary, session files, cache, outbox, logs and cookies are synthetic temporary fixtures. Cleanup ran after successful and failed test attempts. No real records/files/email were used or sent.

| Check | Result |
| --- | --- |
| Full real HTTP auth/security/account suite | **197 passed**, preceding 144 checks retained; **one explicit symlink-fixture skip** |
| Focused [security slice](../apps/yii3/tests/security-slice.php:1) | 10 passed: HTTPS HSTS, forwarded-scheme distrust, powered-by removal, CSP, legacy no-expiry CAPTCHA state, exact answers, consumption/replay, malformed state |
| Existing return URL checks | 8 passed |
| Error redaction | Passed; injected exception/request details excluded from response/log |
| Existing native RBAC | 17 passed |
| Existing guarded RBAC DB comparator | 2,108 passed; 1,152 actual Yii2 DbManager decisions, 656 route/identity decisions, 82 actions, 22 migrations, 14 current permissions |
| Original real HTTP contract | 32 Yii2 + 34 Yii3 passed; equal final database state |
| Cache/lock concurrency | 244 passed |
| PHP syntax | 66 native source/config/public/test/view/message files passed |
| Whitespace | Git diff check passed |

HTTP coverage includes arithmetic range, locale persistence and fresh localized challenge, no answer disclosure/no-store, absent challenge, malformed/wrong/testme/padded-numeric answers, session isolation, CSRF-before-consumption, trimmed success/replay, real authorized attachment bytes, guest denial, admin-only denial, submissions-only denial, download-only/non-admin denial, permission revocation, invalid/missing/array IDs, both path separators, drive/stream/extension rejection, missing files, POST rejection, direct private-path denial, security headers across response categories, maintenance gating/exemptions, missing-settings fail-open and safe 500. Windows denied creation of the disposable symlink; the suite prints the skip explicitly rather than counting it as a pass. Canonical and symlink rejection are implemented, but actual symlink HTTP behavior is not verified on this host.

## Acceptance closure and non-claims

The subsequent account/email completion closes listing/search/pagination, bilingual forms and validation, full profile fields, avatar lifecycle with database-failure rollback, login-attempt log, secret-free module-compatible account auditing and functional native-interface MIME capture. Its 51 additional account checks and two MIME/private-capture checks pass within the same guarded harness. All earlier checks remain intact. The identity/concurrency suite was rerun: 79 passed, now with the shared exact-datadir guard inline before DDL. Page audit contracts still pass unchanged.

Remaining deployment and later-stage work is not deferred stage07 account functionality:

- Production TLS, Secure-cookie/proxy integration, SMTP credentials/transport, capture retention and shared multi-host limiter storage require stage11 deployment validation. Capture intentionally cannot externally send mail.
- Actual 900-second waiting, IP-separated clients and HTTP limiter contention remain unverified; separate cache/lock concurrency passes. HSTS has direct middleware evidence.
- The symlink HTTP fixture requires host privilege and remains an explicit skip. Real-data private-name compatibility and range/conditional-download semantics were not rehearsed.
- Full stage06 data/settings suites, root PHPUnit, browser/visual tests and static analysis were not rerun.
- Public submission CAPTCHA wiring and submission side effects belong to stage09; broader handler migration remains in its assigned stages.

No login/session/remember/reset policy or forced reauthentication requirement was introduced. Isolated stage07 acceptance is complete; production cutover still requires deployment validation.
