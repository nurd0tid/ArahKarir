# 31 — Visual Reference & Product Preference Map

Dokumen ini merangkum **seluruh pola yang owner tunjukkan melalui screenshot dalam percakapan ini**. Screenshot adalah reference untuk hierarchy, flow, density, interaction, dan information architecture. Final product harus lebih clean/modern, responsive, memakai base color hijau, copy/branding/aset milik project sendiri, dan tidak pixel-copy.

## 1. Global preference

Owner menyukai:

- layout rapi, banyak whitespace;
- card rounded dengan shadow ringan;
- sidebar member jelas dan selalu menunjukkan active menu;
- topbar sederhana;
- breadcrumb di content page;
- status badge kecil (`Baru`, `Upcoming`, lock, stage/category);
- CTA yang eksplisit;
- modal centered dengan overlay;
- toast untuk feedback ringan;
- skeleton saat data utama belum siap;
- dashboard padat tetapi tetap terstruktur;
- right-side performance/avatar/flashcard rail pada desktop;
- green base palette pada implementasi final sebagai pembeda dari reference blue.

## 2. Public website references 01–26

### Homepage

Refs 01–11 menunjukkan:

- sticky/simple header;
- hero copy + image;
- metric strip;
- Keunggulan card grid;
- Paket Belajar cards;
- mentor section;
- CTA banner;
- FAQ accordion;
- footer.

Behavior owner:

```text
Beranda -> /
Keunggulan -> /#keunggulan
Paket Belajar -> /#paket-belajar
FAQ -> /#faq
Blog -> /blog
```

### Blog

Refs 12–14:

- list page terpisah;
- category/sidebar/reference popular content;
- article detail;
- implementasi baru **wajib lebih rapi + numbered pagination + search + category + SEO**.

### Auth/accessibility/about/legal

Refs 15–26:

- centered auth card;
- register form;
- forgot password;
- text-size control;
- About / values / founders;
- package detail;
- consumer service;
- terms;
- privacy.

## 3. Login and onboarding references 27–33

### Active device

Ref 27:

- after credential success, detect existing session/device;
- modal shows safe device label;
- `Batal` / `Gunakan Perangkat Ini`;
- takeover requires backend session revocation/rotation.

### Login success loading

Ref 28:

- clear success/loading transition;
- final version should be brief and not add artificial delay.

### Profile onboarding

Refs 29–30:

- member identity sidebar;
- personal + education form;
- avatar selector card;
- completion notice;
- footer.

Behavior owner:

- verified user can reach dashboard shell;
- incomplete profile gates selected learning actions;
- click gated menu -> toast requesting profile completion;
- active season entry remains discoverable.

### Season selector

Ref 31:

- modal list of seasons;
- active season highlighted;
- historical season may redirect to package when entitlement absent.

### Avatar

Refs 32–33:

- male/female preset;
- can coexist with uploaded photo;
- used for gamification identity.

## 4. Member dashboard references 34–46

Ref 34 establishes desktop shell:

```text
sidebar | main learning/promotional content | right rail
```

Right rail patterns:

- Performa Ksatria radar;
- Avatar Pejuang + XP;
- Flash Card BIReady.

Refs 35–36 show radar categories Stage1/Stage2.

Ref 37 shows flashcard dropdown categories.

Refs 38–39 show package page + purchase history empty state.

Refs 40–43 show Performaku:

- global ranking;
- top-3 summary;
- paginated table;
- stage tabs;
- Tryout/Booster tabs;
- score/duration charts;
- category breakdown.

Ref 44 shows group modal:

- Telegram free;
- WhatsApp free;
- premium group conditional.

Refs 45–46 establish Stage 3 overview and booster category.

## 5. Tryout/exam references 47–63

### Catalog

Refs 47, 56, 57, 58:

- free/premium item can coexist;
- locked item still visible;
- CTA purchase for locked;
- category badges + XP metadata;
- Stage 2 overview contains Tryout, Booster, Live Class, Recording, Material;
- Stage 3 booster shows individual locked packages.

### Subtest picker/instructions

Refs 48–50, 55:

- a tryout may contain subtests;
- each has count + duration;
- general instruction before start;
- subtest-specific instruction;
- max attempts and ranking policy visible.

### Active exam

Refs 51–52, 61:

- exam removes member sidebar to reduce distraction;
- top meta card;
- server timer on right;
- navigator/status;
- question area;
- bottom actions;
- numerical input can use Enter as save+next convenience.

Owner rule:

- Next **tidak boleh** pindah jika current question belum answered & durable saved when subtest is configured answer-required;
- server must enforce, not only disabled button.

### Skeleton

Refs 53 and 59:

- skeleton mirrors final exam layout;
- no stale content flash;
- used while bootstrap/attempt state loads.

### Session/subtest ended

Refs 54 and 60:

- show completed state;
- show remaining subtests;
- CTA to next subtest;
- final score may wait until required subtests complete.

### Report question

Ref 62:

- modal is intentionally simple;
- user only needs to explain reason;
- exact attempt/question/version is inferred by server;
- timer continues.

Preferred base UI:

```text
Laporkan Soal
Mengapa kamu melaporkan soal ini?
[textarea]
[Batal] [Kirim Laporan]
```

Admin may classify issue type later; do not overburden member.

### End exam

Ref 63:

- modal shows answered/total;
- explicit `Ya, Akhiri` destructive CTA;
- finishing early is permitted by explicit confirmation;
- this does **not** weaken answer-before-next rule.

## 6. Learning event preference

From Stage screenshots owner expects:

```text
Live Class
- Upcoming: schedule visible
- Ongoing: Join Now
- Ended: class ended; join unavailable

Recording Live Class
- list/detail after class
- embed video (YouTube acceptable for demo/non-sensitive)
- premium access still enforced
```

For non-entitled member:

- clicking join/premium action -> package purchase flow;
- do not reveal Zoom link first.

## 7. SVG/icon animation preference

Owner wants SVG/icon hover animation.

Implementation preference:

- cards use `group`;
- icon container translate/scale subtly on hover;
- SVG internal path may rotate/translate 2–4px;
- duration 150–250ms;
- no large bounce;
- no layout shift;
- respect `prefers-reduced-motion`;
- mobile does not depend on hover to reveal information.

Example Tailwind pattern:

```html
<div class="group ...">
  <svg class="transition-transform duration-200 motion-safe:group-hover:-translate-y-1 motion-safe:group-hover:scale-105 ...">
  </svg>
</div>
```

No animation package required for basic interactions.

## 8. Responsive preference

All references are desktop-heavy, but final implementation is required to translate hierarchy to mobile rather than shrink desktop.

Canonical responsive rules are in spec 28.

## 9. What must not be copied blindly

- blue color palette;
- exact branding/logo/person photos;
- exact copyrighted copy;
- exact question content;
- exact pricing;
- unsafe behavior that exposes private links;
- desktop-only spacing;
- missing pagination/SEO limitations from reference.

## 10. Reference source-of-truth

All current local screenshots are indexed in `docs/references/INDEX.md`. Agent must open the relevant screenshots for any UI task before coding that surface.
