# OTP Implementation and Testing Report

## 1. Executive Summary

This report documents the root causes, architectural changes, security hardening, and automated test verification implemented to resolve two critical OTP and student registration defects in the Wartil Laravel backend:

1. **Problem 1 — OTP Resend Bypass, Weak Cooldown Tracking, Plaintext OTPs, and Concurrency Races**:
   - Previously, `StudentAuthController` enforced the 60-second resend cooldown by checking `otp_codes.updated_at >= now()->subMinute()`, did not return `remaining_seconds`, did not normalize email addresses consistently, held open database transactions during synchronous `Mail::send()` SMTP calls, stored plaintext 4-digit OTPs in `otp_codes.otp`, lacked cross-process concurrency locking, and did not protect `forgot-password/send-otp` or `DependentController` with matching hourly limits and cooldowns.
   - **Resolution**: Extracted a centralized `App\Services\OtpService` backed by a new `config/otp.php` configuration and extended `otp_codes` schema (`purpose`, `otp_hash`, `last_sent_at`, `verification_attempts`, `verified_at`, `registration_token_hash`, `registration_expires_at`, `registration_completed_at`, unique `(email, purpose)` constraint). All OTP sends now normalize email casing/whitespace, acquire an atomic per-email/purpose `Cache::lock` and row lock (`lockForUpdate`), enforce a dedicated `last_sent_at` 60-second cooldown returning exact `remaining_seconds` on HTTP `429`, enforce 10-minute expiration independently of resend timing, hash OTPs with Bcrypt (`Hash::make`), commit short DB transactions *before* email delivery, and cleanly restore prior OTP state if mail delivery throws.

2. **Problem 2 — Losing Email Verification on Incomplete Registration (Registration Resume)**:
   - Previously, `checkOtp` only flipped `is_verified = true` with no token or session lifetime, and re-entering the email on restart either required requesting a fresh OTP or left `is_verified` indefinitely without binding completion to proof held by the verified client.
   - **Resolution**: Successful registration OTP verification (`POST /api/student/register/check-otp`) now mints a 64-character cryptographically random `registration_token` (`bin2hex(random_bytes(32))`), stores only its SHA-256 digest (`registration_token_hash`) with a configurable session expiry (`OTP_REGISTRATION_SESSION_TTL_MINUTES`, default 45 minutes), and returns the token once to the client for secure storage. Added `POST /api/student/register/resume` and updated `POST /api/student/register/send-otp` so returning users with an active verified session do not trigger another OTP email and are directed cleanly (or guided to login if registration already finished). Completing registration (`POST /api/student/register/complete`) now validates the `registration_token` against `registration_token_hash` for that email inside a cache-locked transaction, marks `registration_completed_at`, and clears `registration_token_hash` so the token cannot be reused.

---

## 2. Existing Implementation Analysis

Before modification, the following behaviors and flaws were identified across `StudentAuthController`, `DependentController`, `OtpCode`, FormRequests, and `routes/api.php`:

1. **`updated_at` Used as Cooldown Timestamp**: Updating `otp_codes` during `checkOtp` (`is_verified = true`) or other updates shifted `updated_at`, conflating verification mutations with send timestamps.
2. **Missing `remaining_seconds` in `429` Responses**: Clients could not display an accurate server-backed countdown after an app restart or screen navigation.
3. **Database Transaction Held Open During Mail I/O**: `sendOtp()` and `forgotPasswordSendOtp()` called `DB::beginTransaction()`, wrote to `otp_codes`, called `Mail::to(...)->send(...)`, and only then called `DB::commit()`. Slow or stalled SMTP connections held database locks.
4. **Plaintext OTP Storage**: 4-digit OTPs were saved unhashed in `otp_codes.otp`.
5. **Single Shared Row Across Purposes**: Registration, password reset, and dependent addition shared `OtpCode::updateOrCreate(['email' => ...])` without a `purpose` discriminator, and both `/register/check-otp` and `/forgot-password/check-otp` pointed to the exact same `StudentAuthController::checkOtp()` handler.
6. **Unnormalized Email Keys and Queries**: Raw `$request->email` (with mixed casing or whitespace) was passed to `RateLimiter` keys (`md5($request->email)`) and SQL queries.
7. **Concurrent Request Bypass & Deadlock Risk**: Simultaneous requests could race past cooldown checks before the first commit, send multiple OTP emails, or—as directly observed when testing concurrent completion on MariaDB 10.4.27 InnoDB—trigger `SQLSTATE[40001]: Serialization failure: 1213 Deadlock` when locking absent `users` rows via `FOR UPDATE` gap locks alongside `otp_codes`.
8. **Transaction Leak on Early `403`/`400` Returns**: `completeRegistration()` and `resetPassword()` opened manual `DB::beginTransaction()` before validating verification state and returned `403`/`400` without `DB::rollBack()`.
9. **No Resumable Registration Token or Verification Expiry**: Neither `completeRegistration()` nor `resetPassword()` checked verification expiration, and registration accepted only `{ email }` after verification without binding to a cryptographic session token.
10. **Soft-Deleted User Reset Edge Case**: `ResetPasswordRequest` used `exists:users,email` without excluding `deleted_at`, causing a `500` null-pointer error in `resetPassword()` if a soft-deleted account still held the email.

---

## 3. Modified Files

### Newly Created Files
| File | Purpose |
|---|---|
| `config/otp.php` | Centralizes configurable OTP cooldown (`60s`), expiry (`10m`), hourly caps (`5` email / `30` IP), max verify/complete attempts, registration TTL (`45m`), password reset TTL (`30m`), lock TTL (`15s`), and optional `OTP_QUEUE_MAIL` flag. |
| `database/migrations/2026_12_14_000001_update_otp_codes_for_security_and_resume.php` | Extends `otp_codes` with `purpose`, `otp_hash`, `last_sent_at`, `verification_attempts`, `verified_at`, `registration_token_hash`, `registration_expires_at`, `registration_completed_at`; deduplicates/normalizes existing emails; adds unique `(email, purpose)` constraint and token hash index. |
| `app/Services/OtpService.php` | Unified OTP issuance (`issueOtp`), verification (`verifyOtp`), registration resume (`resumeRegistration`), and transactional session consumption (`consumeRegistrationSession`) with locks, hashing, rate limiters, and mail failure compensation. |
| `app/Http/Requests/Student/ResumeRegistrationRequest.php` | Validates and normalizes `{ email, registration_token }` (exact 64 chars) for `/api/student/register/resume`. |
| `tests/Feature/StudentOtpSecurityAndResumeTest.php` | Automated feature suite covering all Problem 1 and Problem 2 OTP security, timing, failure recovery, resume, and dependent scenarios. |
| `tests/Feature/StudentOtpRealConcurrencyTest.php` | Real multi-process OS concurrency suite executing parallel HTTP requests against MariaDB InnoDB + `database` `cache_locks`. |
| `tests/Support/otp_concurrency_worker.php` | Synchronized child PHP worker used by `StudentOtpRealConcurrencyTest` to hit MariaDB concurrently at a shared barrier timestamp. |
| `OTP_IMPLEMENTATION_AND_TEST_REPORT.md` | Complete implementation and testing documentation. |

### Modified Existing Files
| File | Summary of Changes |
|---|---|
| `app/Models/OtpCode.php` | Added purpose constants, casts, hidden sensitive columns (`otp`, `otp_hash`, `registration_token_hash`), email normalization mutator, and timing/session helper methods (`remainingCooldownSeconds`, `isOtpExpired`, `hasActiveRegistrationSession`, `matchesRegistrationToken`). |
| `app/Http/Controllers/Api/Student/StudentAuthController.php` | Integrated `OtpService` across `sendOtp`, `checkOtp`, `resumeRegistration`, `completeRegistration`, `forgotPasswordSendOtp`, `forgotPasswordCheckOtp`, `resetPassword`; prevented open transactions on early returns; added cache lock + safe lock ordering on `completeRegistration`. |
| `app/Http/Controllers/Api/Student/DependentController.php` | Integrated `OtpService` (`PURPOSE_DEPENDENT_REGISTRATION`) into `sendOtp`, `checkOtp`, and transactional `store` so dependent OTPs share hashing, 60s cooldowns, and rate limiting. |
| `app/Http/Requests/Student/SendOtpRequest.php` | Added `prepareForValidation` email normalization; accepted optional `registration_token` and `force_resend`; delegated existing-user detection so login action guidance is returned consistently. |
| `app/Http/Requests/Student/CheckOtpRequest.php` | Added `prepareForValidation` email normalization and OTP trimming. |
| `app/Http/Requests/Student/CompleteRegistrationRequest.php` | Added email normalization and required `registration_token` (`string|size:64`) rule and messages. |
| `app/Http/Requests/Student/ForgotPasswordSendOtpRequest.php` | Added `prepareForValidation` email normalization. |
| `app/Http/Requests/Student/ResetPasswordRequest.php` | Added email normalization and `Rule::exists('users', 'email')->whereNull('deleted_at')`. |
| `app/Http/Requests/Student/LoginRequest.php` | Added `prepareForValidation` email normalization for case-consistent logins. |
| `routes/api.php` | Added `POST /api/student/register/resume` (`resumeRegistration`) and routed `POST /api/student/forgot-password/check-otp` to `forgotPasswordCheckOtp`. |
| `tests/Feature/StudentAuthTest.php` | Updated schema and test assertions to use hashed OTPs, `registration_token` on registration completion, normalized email assertions, and verified clean `422` handling on soft-deleted password reset. |

---

## 4. Database Changes

Migration: `database/migrations/2026_12_14_000001_update_otp_codes_for_security_and_resume.php` on existing table `otp_codes`:

### New Columns
| Column | Type | Nullable / Default | Purpose |
|---|---|---|---|
| `purpose` | `varchar(32)` | NOT NULL, default `'registration'` | Isolates `'registration'`, `'password_reset'`, and `'dependent_registration'`. |
| `otp_hash` | `varchar(255)` | Nullable | Stores `Hash::make($otp)`; plaintext `otp` column is kept nullable and always written as `null`. |
| `last_sent_at` | `timestamp` | Nullable | Authoritative timestamp of the last successful OTP send (decoupled from `updated_at`). |
| `verification_attempts` | `smallint unsigned` | Default `0` | Persistent DB counter of failed verification attempts per issued OTP. |
| `verified_at` | `timestamp` | Nullable | Timestamp when OTP was verified. |
| `registration_token_hash` | `varchar(64)` | Nullable | SHA-256 hex digest of the 64-character random registration token. |
| `registration_expires_at` | `timestamp` | Nullable | Expiration timestamp for temporary verification/reset sessions. |
| `registration_completed_at` | `timestamp` | Nullable | Audit timestamp marking when the verification session was consumed. |

### Indexes and Constraints
- **`otp_codes_email_purpose_unique`**: `UNIQUE (email, purpose)` — guarantees at the storage engine level that concurrent processes cannot insert duplicate OTP records for the same `(email, purpose)`. Pre-existing rows in `otp_codes` are normalized and deduplicated cleanly inside `up()` prior to adding the unique key.
- **`otp_codes_registration_token_hash_index`**: `INDEX (registration_token_hash)`.

---

## 5. API Changes

All routes below reside under the `/api/student` prefix (`throttle:60,1` middleware).

### A. Send Registration OTP
- **Method & URL**: `POST /api/student/register/send-otp`
- **Parameters**:
  - `email` (`required|email|min:5|max:255`)
  - `registration_token` (`nullable|string|max:128`) — optional token from mobile secure storage when checking/resuming
  - `force_resend` (`nullable|boolean`) — explicit opt-in to replace an active verification session with a new OTP (still obeys 60s cooldown & 5/hr rate limit)
- **Success — OTP Sent (`200`)**:
```json
{
  "status": true,
  "message": "تم إرسال رمز التحقق بنجاح.",
  "data": {
    "otp_sent": true,
    "already_verified": false,
    "expires_at": "2026-12-14T10:10:00+00:00",
    "cooldown_seconds": 60,
    "expiry_minutes": 10
  }
}
```
- **Success — Existing Valid Verification Session / Resume Without New OTP (`200`)**:
```json
{
  "status": true,
  "message": "تم التحقق من البريد الإلكتروني مسبقاً. يمكنك متابعة التسجيل دون طلب رمز جديد.",
  "data": {
    "otp_sent": false,
    "already_verified": true,
    "can_resume": true,
    "requires_registration_token": false,
    "registration_expires_at": "2026-12-14T10:46:00+00:00",
    "remaining_seconds": 2650
  }
}
```
  *(Note: When `registration_token` was omitted in the request body, `requires_registration_token` is `true` and no server secret is returned or leaked.)*
- **Error — Cooldown or Hourly Limit (`429`)**:
```json
{
  "status": false,
  "message": "يرجى الانتظار لمدة 30 ثانية قبل طلب رمز جديد.",
  "remaining_seconds": 30,
  "data": {
    "remaining_seconds": 30
  }
}
```
- **Error — Account Already Registered (`422`)**:
```json
{
  "status": false,
  "message": "هذا البريد الإلكتروني مسجل بالفعل. يرجى تسجيل الدخول.",
  "already_registered": true,
  "action": "login",
  "errors": {
    "email": [
      "هذا البريد الإلكتروني مسجل بالفعل. يرجى تسجيل الدخول."
    ]
  }
}
```
- **Error — Mismatched `registration_token` Supplied (`403`)**:
```json
{
  "status": false,
  "message": "رمز استكمال التسجيل غير صالح أو لا يطابق هذا البريد الإلكتروني.",
  "requires_otp": true
}
```
- **Error — SMTP Delivery Failure (`500`)**:
```json
{
  "status": false,
  "message": "فشل في إرسال رمز التحقق. حاول مرة أخرى لاحقاً."
}
```

### B. Verify Registration OTP
- **Method & URL**: `POST /api/student/register/check-otp`
- **Parameters**: `email` (`required|email`), `otp` (`required|digits:4`)
- **Success (`200`)**:
```json
{
  "status": true,
  "message": "تم التحقق من رمز التأكيد بنجاح.",
  "data": {
    "email": "student@example.com",
    "is_verified": true,
    "can_resume": true,
    "registration_token": "<64-hex-character-random-token>",
    "registration_expires_at": "2026-12-14T10:45:00+00:00",
    "registration_expires_in_seconds": 2700
  }
}
```
- **Error — Invalid or Expired OTP (`400`)**: `{"status": false, "message": "رمز التحقق غير صحيح أو منتهي الصلاحية."}`
- **Error — Too Many Failed Attempts (`429`)**: `{"status": false, "message": "...", "remaining_seconds": 600}`

### C. Resume Registration
- **Method & URL**: `POST /api/student/register/resume`
- **Parameters**: `email` (`required|email|min:5|max:255`), `registration_token` (`required|string|size:64`)
- **Success (`200`)**:
```json
{
  "status": true,
  "message": "تم تأكيد البريد الإلكتروني مسبقاً. يمكنك متابعة التسجيل.",
  "data": {
    "email": "student@example.com",
    "can_resume": true,
    "already_verified": true,
    "registration_expires_at": "2026-12-14T10:45:00+00:00",
    "remaining_seconds": 2100
  }
}
```
- **Error — Invalid / Expired / Consumed / Other Email Token (`403`)**:
```json
{
  "status": false,
  "message": "جلسة التحقق غير صالحة أو منتهية الصلاحية. يرجى إعادة التحقق بالرمز.",
  "requires_otp": true
}
```
- **Error — Account Already Exists (`409`)**:
```json
{
  "status": false,
  "message": "هذا البريد الإلكتروني مسجل بالفعل. يرجى تسجيل الدخول.",
  "already_registered": true,
  "action": "login"
}
```
- **Error — Validation (`422`) / Brute-force Limit (`429`)**

### D. Complete Registration
- **Method & URL**: `POST /api/student/register/complete`
- **Parameters**: `name`, `email`, `registration_token` (`required|string|size:64`), `password`, `password_confirmation`, `privacy_agree`, `phone`, `address`, `gender`, `birth_date`, optional `country_id`, `qualification`, `professional_status`, `profile_photo_path`.
- **Success (`201`)**: Existing payload unchanged (`status: true`, `message`, `data: { user, profile, token }`).
- **Error (`403` invalid/expired/missing session, `409` concurrent duplicate / lock contention, `422` validation failure, `429` attempt limit)**: Token is never accepted without matching email + unexpired unconsumed DB digest.

### E. Forgot Password & Dependents OTP Endpoints
- `POST /api/student/forgot-password/send-otp` — Now enforces normalized email, 60-second `last_sent_at` cooldown with `remaining_seconds`, hourly caps (`5`/hr), cache locks, hashed OTP storage (`purpose = 'password_reset'`), and post-commit mail delivery.
- `POST /api/student/forgot-password/check-otp` — Uses `StudentAuthController::forgotPasswordCheckOtp` isolated to `purpose = 'password_reset'` (does not emit a registration token).
- `POST /api/student/forgot-password/reset` — Enforces verification expiration (`30m` default), excludes soft-deleted users (`422`), and consumes the session transactionally without leaking open DB transactions.
- `POST /api/student/dependents/send-otp`, `POST /api/student/dependents/check-otp`, `POST /api/student/dependents` — Shared `OtpService` with `purpose = 'dependent_registration'`.

---

## 6. OTP Timing Verification

All timestamps inside `OtpService` are captured once per operation and normalized with `->startOfSecond()` so PHP in-memory timing matches MySQL/SQLite `TIMESTAMP` second resolution:

1. **60-Second Resend Cooldown**:
   - Stored exclusively in `otp_codes.last_sent_at`.
   - Checked by `OtpCode::remainingCooldownSeconds($now, 60)`: computes `$now->diffInMilliseconds($lastSentAt->copy()->addSeconds(60), false)`. Whenever `> 0`, the request is rejected with HTTP `429` and `remaining_seconds = max(1, (int) ceil($remainingMs / 1000))`.
   - Database updates such as verification or `updated_at` changes cannot reset or corrupt `last_sent_at`.
2. **10-Minute OTP Expiration**:
   - Each newly issued OTP writes `expires_at = $now->copy()->addMinutes(10)`.
   - `OtpCode::isOtpExpired($now)` rejects when `$this->expires_at->lessThanOrEqualTo($now)`, ensuring strict expiration at 10 minutes and independent 10-minute lifetimes across resends (`10:00:00 -> 10:10:00`, resend at `10:01:00 -> 10:11:00`).
3. **Immediate Invalidation of Previous OTP on Resend**:
   - A successful resend overwrites the single `(email, purpose)` row's `otp_hash` with the hash of the newly generated OTP and resets `verification_attempts = 0` inside a locked transaction. Because `otp_hash` is overwritten, the prior OTP stops matching immediately even before its original 10-minute deadline.
4. **Maximum 5 OTP Requests per Hour**:
   - Tracked in `RateLimiter` using normalized email (`otp_hourly_email`), `(ip + normalized_email)` (`otp_hourly_ip_email`), and IP-wide ceiling (`otp_hourly_ip`, default 30/hr). Cooldown `429` rejections do not silently drain the 5/hr send budget; successful dispatches and SMTP failures (to prevent abuse) do count against the hourly limit.

---

## 7. Registration Resume Flow

```text
1. Client POST /register/send-otp { email }
     -> Server validates email not registered (422 + action=login if registered)
     -> Server checks if valid unconsumed verified session exists:
          - No  -> Enforce lock + 60s cooldown + 5/hr rate limit -> Issue hashed OTP -> Send email (200)
          - Yes -> Return 200 { already_verified: true, can_resume: true, otp_sent: false } (no OTP sent)

2. Client POST /register/check-otp { email, otp }
     -> Server verifies otp_hash, 10m expiry, attempt counter (<= 5)
     -> Clears otp_hash; sets is_verified=true, verified_at, registration_expires_at (+45m)
     -> Generates 64-char random registration_token; stores ONLY sha256(token) in registration_token_hash
     -> Returns 200 with registration_token (client saves in secure storage)

3. User closes app mid-registration and reopens within TTL (45m default):
     -> Client calls POST /register/resume { email, registration_token } (and/or sends token on /send-otp)
     -> Server verifies account not yet created, session unexpired/unconsumed, and hash_equals(sha256(token))
     -> Returns 200 { can_resume: true, already_verified: true } -> App routes directly to registration screen

4. Client POST /register/complete { ...fields, registration_token }
     -> Acquires Cache::lock per email -> Inside DB::transaction:
          - Locks otp_codes row, validates token digest + expiry + email match
          - Consumes session (registration_token_hash = null, registration_completed_at = now)
          - Creates User & Student -> Commits -> Returns 201 + Sanctum auth token
```

If `registration_expires_at` passes before completion, `/register/resume` and `/register/complete` return HTTP `403` with `requires_otp: true`, and calling `/register/send-otp` initiates a fresh OTP verification cycle cleanly.

---

## 8. Security Improvements

### Implemented Protections
- **Hashed OTPs & Session Tokens**: OTPs stored via Bcrypt (`Hash::make`); 256-bit registration tokens stored exclusively as `sha256` digests (`registration_token_hash`) and compared with constant-time `hash_equals()`.
- **No Sensitive Leakage in Logs or Responses**: Plain OTPs and registration tokens are excluded from `Log::error` payloads and `$hidden` on `OtpCode`. Only `checkOtp` returns the newly minted `registration_token` over HTTPS once; subsequent `/register/send-otp` or `/register/resume` calls never re-expose stored token material.
- **Persistent + IP-Independent Verification Attempt Lockout**: Both `otp_codes.verification_attempts` in DB and IP `RateLimiter` cap wrong OTP guesses at 5 (`429` beyond limit), preventing 4-digit brute force even across IP rotation.
- **Email Normalization**: All requests, cache locks, rate limiter keys, and DB lookups normalize email via `mb_strtolower(trim($email), 'UTF-8')`.
- **Token Scoping & Replay Prevention**: Tokens are bound uniquely to `(email, purpose = 'registration')`, invalidated on completion (`registration_completed_at` set, `registration_token_hash = null`), and protected by brute-force rate limiters (`max_complete_attempts = 10` / 15 min) on `/resume` and `/complete`.
- **Multi-Process Lock & Deadlock-Safe Transactions**: `Cache::lock` prevents concurrent `send-otp` and `complete` races, and removing gap-locking `SELECT ... FOR UPDATE` on absent `users` rows eliminated MariaDB InnoDB `1213 Deadlock` failures under concurrent load.

### Remaining Limitations & Trade-Offs
- If a user wipes app storage or switches devices mid-registration after verifying their email, they cannot retrieve the original `registration_token` from the backend (because only a one-way SHA-256 hash is persisted); in that recovery scenario, the client must request a new OTP by passing `force_resend: true` (after any active 60s cooldown).
- Because `routes/api.php` uses `throttle:60,1` globally on the `student` group, aggressive abusive clients remain rate-limited even across different endpoints, though legitimate automated QA suites exceeding 60 requests/minute from a single IP must respect that route throttle.
- In default shared-hosting deployments (`OTP_QUEUE_MAIL=false`), SMTP delivery executes synchronously *after* committing the short DB transaction; if `OTP_QUEUE_MAIL=true` is enabled for background dispatch, a running `php artisan queue:work` worker is required to deliver queued emails.

---

## 9. Automated Testing Report

### Requirement Verification Matrix (Problem 1 & Problem 2)

| Test Name | Expected Result | Actual Result | Status |
|---|---|---|---|
| First OTP request | Success | `POST /api/student/register/send-otp` returned HTTP `200`, created hashed OTP row with `last_sent_at` and `+10m` `expires_at`, and sent `OtpMail` (`StudentOtpSecurityAndResumeTest`) | PASS |
| Resend before 60 seconds | HTTP 429 | Resend at `10:00:30` and `10:00:59` (including with changed casing/spaces and simulated restart) returned HTTP `429` with no extra mail sent (`StudentOtpSecurityAndResumeTest`) | PASS |
| Remaining seconds returned & resend after 60 seconds | `remaining_seconds` accurate; resend at 60s succeeds | Returned exact `remaining_seconds: 30` at `+30s` and `remaining_seconds: 1` at `+59s`; request at exactly `+60s` (`10:01:00`) returned HTTP `200` and sent new OTP (`StudentOtpSecurityAndResumeTest`) | PASS |
| OTP expiration after 10 minutes | Rejected | Verification at exactly `10:10:00` rejected with HTTP `400` (`StudentOtpSecurityAndResumeTest`) | PASS |
| Previous OTP after resend | Rejected immediately | Resend at `10:01:00` immediately invalidated OTP #1 when checked at `10:01:05` (`400`), while OTP #2 remained valid up to its own `10:11:00` boundary (`10:10:30` -> `200`) (`StudentOtpSecurityAndResumeTest`) | PASS |
| Hourly rate limit | HTTP 429 after 5 sends/hr | 5 spaced requests succeeded; 6th request even from rotated IP (`198.51.100.25`) rejected with HTTP `429` + `remaining_seconds` (`StudentOtpSecurityAndResumeTest`) | PASS |
| Failed email delivery handling | Safe 500 & consistent DB | Simulated `TransportException` in Laravel Mail pipeline returned HTTP `500`, left DB transaction level unchanged (`0` leaks) and `otp_codes` clean, and subsequent send succeeded (`200`) (`StudentOtpSecurityAndResumeTest`) | PASS |
| Concurrent OTP requests | No cooldown bypass | Real multi-process test against MariaDB `10.4.27` + `database` `cache_locks`: **8 parallel OS PHP processes** returned strictly `1x HTTP 200`, `7x HTTP 429`, `1` mail sent, `1` `otp_codes` row; **5 parallel `/register/complete` processes** returned `1x HTTP 201`, `0x HTTP 500`, `1` user row created (`StudentOtpRealConcurrencyTest`) + cache-lock contention test (`StudentOtpSecurityAndResumeTest`) | PASS |
| Valid registration token | Resume registration without new OTP | `check-otp` returned 64-char `registration_token` (stored hashed); `/register/resume` and `/register/send-otp` returned HTTP `200` with `can_resume: true`, `otp_sent: false`; `/register/complete` created account (`201`) across simulated app restart (`StudentOtpSecurityAndResumeTest`) | PASS |
| Expired registration token | Rejected | After advancing past 45-minute TTL (`+46m`), `/register/resume` and `/register/complete` returned HTTP `403` (`requires_otp: true`), and `/register/send-otp` issued a fresh OTP (`StudentOtpSecurityAndResumeTest`) | PASS |
| Invalid registration token & cross-email token | Rejected | Invalid token (`bbb...`) and token belonging to another verified email rejected with HTTP `403` on `/resume`, `/send-otp`, and `/complete` (`StudentOtpSecurityAndResumeTest`) | PASS |
| Registration token reuse | Rejected | Completing registration cleared `registration_token_hash` and set `registration_completed_at`; reuse rejected with HTTP `409` (`/resume`) and `422` (`/complete`) (`StudentOtpSecurityAndResumeTest`) | PASS |
| Duplicate registration & email-only bypass | Prevented | Existing account rejected with HTTP `422` (`already_registered: true, action: 'login'`) on `/send-otp` and `409` on `/resume`; `/register/complete` without `registration_token` rejected with HTTP `422`; email-only `/send-otp` never returns/leaks token (`StudentOtpSecurityAndResumeTest`) | PASS |

### Executed Test Commands and Totals

All commands below were executed **after the final code edit**:

1. Code formatting verification (`Laravel Pint`):
   - `php vendor/bin/pint --test <17 changed/created files>` -> **PASS (17 files)**
2. Targeted & full regression PHPUnit runs (executed via `run_phpunit.php`):
   - `tests/Feature/StudentOtpSecurityAndResumeTest.php` -> **OK (8 tests, 128 assertions)** (`SQLite :memory:`)
   - `tests/Feature/StudentOtpRealConcurrencyTest.php` -> **OK (1 test, 50 assertions)** (`MariaDB 10.4.27 wrtl_otp_test`, `CACHE_STORE=database`, parallel `proc_open` OS processes)
   - `tests/Feature/StudentAuthTest.php` -> **OK (10 tests, 128 assertions)**
   - `tests/Feature/StudentWalletAndPackagesTest.php` -> **OK (3 tests, 52 assertions)**
   - `tests/Feature/PrivateCallLifecycleTest.php` -> **OK (9 tests, 55 assertions)**
   - `tests/Feature/StudentBuyPackageTest.php` -> **OK (7 tests, 27 assertions)**
   - `tests/Feature/StudentTeachersListTest.php` -> **OK (2 tests, 21 assertions)**
   - `tests/Feature/TeacherVoipPushTest.php` -> **OK (5 tests, 40 assertions)**
   - `tests/Unit/ExampleTest.php` -> **OK (1 test, 1 assertion)**

### Aggregate Execution Summary
- **Total tests executed**: `46`
- **Passed tests**: `46`
- **Failed tests**: `0`
- **Skipped tests**: `0`
- **Total assertions**: `502`
- **Test file not executed**: `tests/Feature/ExampleTest.php` (default Laravel `GET /` homepage view test, excluded because `/` queries unrelated web database tables against the default `.env` connection rather than an isolated schema and is outside OTP scope).

### Test Failure Encountered & Resolved During Testing
- During initial multi-process concurrency execution against MariaDB InnoDB, 4 of 5 concurrent `/api/student/register/complete` workers returned `HTTP 500` with `SQLSTATE[40001]: Serialization failure: 1213 Deadlock found when trying to get lock` because `User::where('email', $email)->lockForUpdate()->exists()` created InnoDB gap locks on an absent row prior to locking `otp_codes`. Resolving lock ordering by acquiring a per-email `Cache::lock` first and locking only `otp_codes` cleanly inside the transaction resolved the deadlock completely (`1x HTTP 201`, `0x HTTP 500` across 5 simultaneous processes).

---

## 10. Production Deployment Notes

1. **Run Database Migration**:
   ```bash
   php artisan migrate --force
   ```
   Ensure the `cache` and `cache_locks` tables already exist if `CACHE_STORE=database` is used in production (they are created by `0001_01_01_000001_create_cache_table.php`).
2. **Environment Configuration (`.env`)**:
   - Recommended cache driver for distributed multi-server locking: `CACHE_STORE=redis` (with Redis enabled), or `CACHE_STORE=database` on single-DB multi-worker PHP-FPM deployments (verified against MariaDB `cache_locks`).
   - Configurable OTP environment variables (optional overrides in `.env`):
     - `OTP_RESEND_COOLDOWN_SECONDS=60`
     - `OTP_EXPIRY_MINUTES=10`
     - `OTP_MAX_HOURLY_REQUESTS=5`
     - `OTP_MAX_HOURLY_IP_REQUESTS=30`
     - `OTP_MAX_VERIFY_ATTEMPTS=5`
     - `OTP_MAX_COMPLETE_ATTEMPTS=10`
     - `OTP_REGISTRATION_SESSION_TTL_MINUTES=45` (configurable 30–60 min)
     - `OTP_PASSWORD_RESET_SESSION_TTL_MINUTES=30`
     - `OTP_LOCK_SECONDS=15`
     - `OTP_QUEUE_MAIL=false` (set to `true` **only** if `php artisan queue:work` daemon is actively running on the server; otherwise keep `false` for synchronous post-commit SMTP delivery).
3. **Clear Cached Config / Routes**:
   ```bash
   php artisan optimize:clear
   ```
4. **Mobile Application Coordination**:
   - Store `data.registration_token` returned from `POST /api/student/register/check-otp` in `flutter_secure_storage` alongside the normalized `email`.
   - When the user returns to registration, call `POST /api/student/register/resume` (or pass `registration_token` to `POST /api/student/register/send-otp`).
   - Always submit `registration_token` in `POST /api/student/register/complete`.

---

## 11. Final Status

- **Implemented**:
  - Hashed OTP storage, normalized email handling, `last_sent_at` 60-second cooldown with `remaining_seconds`, strict 10-minute expiration, immediate invalidation of previous OTPs on resend, hourly per-email and IP rate limits, atomic `Cache::lock` + deadlock-safe DB transactions, post-commit mail delivery with DB restoration on failure, purpose isolation (`registration`, `password_reset`, `dependent_registration`), and secure SHA-256-hashed temporary registration tokens + `/api/student/register/resume`.
- **Tested**:
  - All 46 executed PHPUnit tests (502 assertions) across 9 suites passed after the final code edit, including real multi-process OS concurrency tests on MariaDB 10.4.27 InnoDB + `database` `cache_locks`, plus `Laravel Pint` style verification across all 17 touched/added files.
- **Incomplete / Out of Scope**:
  - Mobile Flutter app changes (persisting `registration_token` in secure storage and calling `/register/resume` / sending `registration_token` to `/register/complete`) must be shipped alongside or prior to enforcing `registration_token` in production, as `/register/complete` now strictly requires `registration_token`.
  - Default `/` homepage test `tests/Feature/ExampleTest.php` was not executed.
- **Production Readiness**:
  - **Backend implementation is ready for production** once the mobile build sending `registration_token` is coordinated and `php artisan migrate --force && php artisan optimize:clear` is executed on the server.
