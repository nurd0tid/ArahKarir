# 29 — End-to-End Demo & Acceptance Scenarios

Dokumen ini memberi AI urutan demo yang harus bisa dijalankan setelah implementasi. Ini mencegah kondisi “fitur ada sendiri-sendiri tetapi flow nyata tidak bekerja”.

## Scenario A — Register sampai Soal Contoh Free

1. buka `/register`;
2. register Member;
3. email OTP dikirim Mailtrap Sandbox;
4. masukkan OTP;
5. email verified;
6. login;
7. loading indicator sukses;
8. bila device lain aktif, modal takeover muncul;
9. profile incomplete -> gate/notice;
10. klik menu gated -> toast `Lengkapi data diri terlebih dahulu`;
11. isi profile + pilih avatar;
12. save;
13. dashboard penuh terbuka;
14. Season aktif terlihat;
15. Tahap 1/2/3 dapat dibuka sebagai katalog;
16. premium item locked;
17. free tryout executable.

Pass hanya jika state persist setelah refresh.

## Scenario B — Season selector

1. Member complete buka selector;
2. lihat PCPM 40 historical + PCPM 41 active;
3. pilih season yang berhak -> context dashboard berubah;
4. user tanpa entitlement historical -> redirect package page;
5. direct URL tidak bypass entitlement.

## Scenario C — Free tryout sequential

1. Free Member buka Stage 1;
2. free tryout card executable;
3. subtest picker;
4. general instruction;
5. subtest instruction;
6. start;
7. skeleton muncul saat bootstrap;
8. question 1 muncul dengan timer server-sync;
9. klik Next tanpa answer -> ditolak + toast/message;
10. answer -> saving -> saved;
11. Next enabled;
12. refresh -> attempt restored, timer tidak reset;
13. report question -> modal reason;
14. submit report -> success toast; timer terus berjalan;
15. finish early -> modal answered count;
16. confirm -> attempt final;
17. cannot resume finalized attempt as active.

## Scenario D — Numerical direct input

1. start numerical;
2. input hanya bentuk valid;
3. Enter -> save;
4. hanya setelah `EXAM_ANSWER_SAVED` pindah next;
5. double Enter/double click tidak membuat duplicate corruption;
6. stale `client_seq` rejected;
7. network retry idempotent.

## Scenario E — Subtest completion

1. complete Verbal;
2. completion page menandai Verbal complete;
3. memilih Numeric;
4. result akhir belum dibuka jika all-subtest policy mewajibkan seluruh subtest;
5. setelah mandatory subtests complete, result route mengikuti review policy.

## Scenario F — Locked premium content

1. Free Member membuka Stage 2;
2. list Tryout/Booster terlihat;
3. body soal tidak pernah dikirim;
4. klik locked CTA -> package page/modal;
5. direct attempt-start API -> 403 `SUBSCRIPTION_REQUIRED`;
6. setelah subscription active -> start berhasil.

## Scenario G — Purchase activation

1. Member pilih package;
2. order pending dibuat;
3. payment initiated;
4. browser redirect success **tidak** langsung mengaktifkan subscription;
5. verified provider webhook masuk;
6. webhook idempotent;
7. transaction mengaktifkan subscription + entitlements;
8. member refresh -> premium unlocked;
9. duplicate webhook tidak menggandakan periode.

## Scenario H — Live class

### Upcoming

- entitled sees upcoming schedule;
- non-entitled gets purchase CTA;
- raw Zoom URL absent.

### Live

- entitled Join Now -> Laravel authorization -> 302 Zoom;
- join audit saved.

### Ended

- Join Now not available;
- if recording published + entitled -> player available;
- non-entitled recording -> package CTA.

## Scenario I — Recording

1. open recording list;
2. YouTube demo embed loads only allowlisted iframe;
3. progress tracking works if enabled;
4. unauthorized direct route blocked.

## Scenario J — Ranking

1. submit valid ranked tryout first attempt;
2. score finalized in PostgreSQL;
3. leaderboard rebuild/update job runs;
4. global + tryout ranking show member;
5. second attempt can exist but does not replace ranking when policy is `first_valid_attempt`;
6. tie-break deterministic;
7. Redis flush -> leaderboard can rebuild from PostgreSQL.

## Scenario K — Question report operations

1. member reports exact question;
2. admin queue receives report;
3. Staff opens safe context + version;
4. report assigned;
5. staff creates corrected v2 instead of overwriting v1;
6. future attempt uses v2;
7. old attempt remains v1;
8. report resolved with note;
9. if scoring affected, privileged regrade job requires explicit action/audit.

## Scenario L — Role isolation

Try direct route/API for each forbidden action:

- Member -> admin question bank: deny;
- CS -> answer key: deny;
- Mentor -> payment list: deny;
- Staff -> role management: deny by default;
- Admin -> system secret page: deny unless permission;
- Superadmin -> allowed according policy.

Hidden menu alone is not pass; endpoint authorization must be tested.

## Scenario M — Mobile responsive

Run Scenario C and H at 390x844:

- sidebar drawer;
- sticky timer;
- modal fits viewport;
- keyboard does not cover answer CTA;
- no global horizontal scroll;
- touch targets usable.

## Scenario N — Failure recovery

- Redis unavailable: answer durability remains PostgreSQL; graceful degraded features;
- queue delayed: payment webhook state durable, job retry safe;
- Reverb unavailable: ranking page still loads from HTTP; realtime degrades;
- Cloudinary/YouTube fails: explicit media error, page remains usable;
- database unavailable: 503/500 safe page with request ID, no secret.

## Demo completion gate

A release candidate cannot be labelled demo-ready until all applicable scenarios have:

```text
PASS / FAIL
command or browser test reference
request IDs for investigated failures
screenshots/artifacts where useful
```
