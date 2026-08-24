# 06 — Authentication, Email OTP Verification, Password & Session Security

## 1. Account lifecycle

```text
register
  -> account pending_email_verification
  -> OTP sent
  -> OTP verified
  -> account active
  -> member dashboard / package flow
```

Additional states:

- suspended;
- disabled;
- deleted/anonymized according to retention policy.

## 2. Registration fields

Minimum:

- full_name;
- email;
- password;
- password_confirmation;
- terms consent;
- privacy consent.

Optional business fields:

- username;
- WhatsApp/phone;
- education profile.

Do not collect fields that are not actually needed.

## 3. Registration transaction

Within DB transaction:

1. normalize email;
2. ensure email unique;
3. create user with `email_verified_at = null`;
4. create profile;
5. save accepted legal document version IDs;
6. commit.

After commit:

1. create verification challenge;
2. queue critical verification email.

## 4. OTP format

Default registration OTP:

- numeric 6 digits;
- generated with CSPRNG, e.g. `random_int(0, 999999)` and left-padded;
- TTL 10 minutes;
- one active current challenge per user+purpose, old challenge invalidated on resend;
- maximum 5 verification attempts per challenge;
- resend cooldown 60 seconds;
- total resend threshold configurable, e.g. 5/hour per account/IP.

## 5. OTP storage

Never store or log plaintext OTP.

Recommended Redis record:

```text
key: otp:email_verify:{user_public_id}:{challenge_id}
TTL: 600s
value/hash fields:
  digest
  attempts
  created_at
  resend_sequence
```

Digest can be HMAC using server secret/application key-derived secret so six-digit values are not trivially reversible from a stolen cache dump.

Database records only audit metadata if needed:

```text
verification_events:
  user_id
  purpose
  challenge_public_id
  sent_at
  verified_at nullable
  status
  ip/security metadata minimized
```

## 6. OTP verify endpoint

Pseudo flow:

```text
POST /api/v1/auth/email/otp/verify
  authenticate temporary registration context/user session
  rate limit
  load current challenge
  if missing -> AUTH_OTP_EXPIRED
  if attempts >= max -> AUTH_OTP_ATTEMPTS_EXCEEDED
  compare digest constant-time
  if invalid -> increment attempts atomically, AUTH_OTP_INVALID
  if valid:
      DB transaction mark email_verified_at
      invalidate challenge
      security audit
      return AUTH_EMAIL_VERIFIED
```

## 7. OTP resend endpoint

Must check:

- account still unverified;
- cooldown;
- per-hour quota;
- anti-automation/rate limit;
- generic safe response where account existence might leak.

Generating new OTP invalidates previous OTP.

## 8. Email transport

### Local/staging

Mailtrap Email Sandbox.

Goals:

- capture emails;
- test templates;
- verify links/OTP without delivering to real users.

### Production

Mailtrap Transactional SMTP with verified sending domain.

Environment example shape only:

```dotenv
MAIL_MAILER=smtp
MAIL_HOST=live.smtp.mailtrap.io
MAIL_PORT=587
MAIL_USERNAME=...
MAIL_PASSWORD=...
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=no-reply@example.com
MAIL_FROM_NAME="${APP_NAME}"
```

Never commit real credentials.

## 9. Email queue

Queue verification/password/security mail on `critical-mail`.

Retry behavior:

- limited exponential backoff;
- failed job visible in Horizon;
- UI allows resend after cooldown;
- duplicate email job must not create multiple valid OTP values accidentally.

## 10. Email templates

Required:

- registration verification OTP;
- OTP resend same template;
- password reset;
- password changed security alert;
- email changed security alert;
- new suspicious login/session alert optional;
- purchase/payment receipt/status;
- subscription activated/expiring;
- live class reminder optional.

Email should contain support link and never include secrets beyond the intended one-time credential.

## 11. Login

Input:

- email or username if username is supported;
- password;
- remember me optional.

Rules:

- rate limit based on identifier + IP;
- generic invalid credential message;
- suspended status checked after credential verification without excessive information leak;
- unverified email cannot access protected dashboard; redirect to OTP/resend flow;
- rotate session ID after login;
- security event captured.

## 12. Password policy

Minimum recommended:

- >= 8 characters, prefer 10–12 for privileged roles;
- Laravel secure password hashing defaults;
- block known compromised password if feasible using privacy-preserving check;
- no arbitrary forced periodic rotation for normal members unless policy requires;
- privileged accounts stronger policy + 2FA.

## 13. Forgot password

`POST /forgot-password` always gives generic message similar to:

> Jika email terdaftar, instruksi reset akan dikirim.

Avoid account enumeration.

Use Laravel password reset token mechanism or equivalent secure signed workflow.

## 14. Password reset

On success:

- change hash;
- invalidate reset token;
- rotate current session;
- revoke other sessions by default;
- send security email;
- audit event.

## 15. Session storage

Use Redis in production so all app nodes share sessions.

Session cookie:

- HttpOnly;
- Secure;
- SameSite Lax/Strict as compatible;
- appropriate domain/path;
- no sensitive data readable client-side.

## 16. Device/session model

Optional durable table:

```text
user_sessions
  public_id
  user_id
  session_fingerprint_hash
  device_label
  user_agent_summary
  first_seen_at
  last_seen_at
  revoked_at
```

Do not expose raw session ID.

## 17. Account sharing policy

Configurable options:

### Mode A — one active login session

New login revokes old session.

### Mode B — limited devices

Allow e.g. 2 devices but only one active exam attempt.

Recommended product default: limited devices for normal learning + strictly one active exam session. This is less frustrating while still protecting exam integrity.

Never identify users only by IP because NAT/mobile networks change.

## 18. Concurrent exam session

At exam start:

- distributed lock `exam:start:{user}:{exam}`;
- check existing active attempt;
- issue attempt-bound random client token/nonce if needed;
- bind heartbeat to user+attempt session context;
- reject second simultaneous attempt start unless resume.

## 19. Privileged 2FA

Production recommended:

- Superadmin: required;
- Admin: required or strongly enforced policy;
- Staff/CS/Mentor: configurable based on risk.

Prefer TOTP/WebAuthn for privileged 2FA over email OTP as the only second factor. Email OTP remains registration verification/recovery aid.

## 20. Security events

Capture:

- registration;
- verification sent/success/failure threshold;
- login success/failure summary;
- password reset request/success;
- email/password change;
- session revoked;
- privileged role changed;
- suspicious concurrent exam/login event.

Never capture plaintext secrets.

## V3 — Active device decision UX

If policy detects another active session/device, login may present a decision modal:

- safe device/browser summary;
- `Batal`;
- `Gunakan Perangkat Ini`.

Takeover must revoke/rotate conflicting session server-side. Browser label is informational, not trusted identity proof.

Security requirements:

- login rate limiting;
- generic credential error;
- session fixation protection;
- session rotation after auth;
- audit event for takeover/revoke;
- no raw session ID shown to browser;
- CS support can see safe device summary only when permission allows.

## V4 — Login UX and demo security states

### Login loading indicator

After submit:

- button enters loading/disabled state immediately;
- duplicate login submissions prevented;
- if credentials accepted and no device conflict, short transition may show `Berhasil Login` while redirect occurs;
- **do not add artificial multi-second delay**; navigation happens as soon as server state is ready;
- error restores form state and focus to actionable field/message.

### Active-device takeover

Reference behavior remains modal-based:

```text
Perangkat Lain Aktif
[device/browser safe label]
Batal | Gunakan Perangkat Ini
```

`Gunakan Perangkat Ini` must:

1. re-check authenticated login challenge;
2. revoke/mark old competing session according account-sharing mode;
3. rotate current session ID;
4. audit old/new safe device metadata;
5. continue redirect.

Do not show precise IP/location beyond support-safe policy.

### Demo personas

Spec 26 defines unverified, incomplete, and active-device demo accounts. Demo credentials are local/testing only and seeder must refuse production.
