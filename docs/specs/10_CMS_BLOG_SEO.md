# 10 — CMS, Blog & SEO Specification

## 1. SEO principle

Public acquisition pages harus menghasilkan meaningful HTML langsung dari server. JavaScript tidak boleh menjadi syarat agar title/body/article muncul.

Use Blade SSR for:

- homepage;
- about;
- package pages;
- blog index/detail;
- consumer service;
- legal pages.

## 2. CMS scope

CMS tidak perlu menjadi page builder bebas seperti WordPress Elementor. Untuk maintainability, gunakan typed modules:

- hero;
- metrics;
- feature cards;
- plan highlights;
- mentor section;
- promotion banner;
- FAQ;
- final CTA;
- contact info;
- footer links;
- about content;
- legal documents.

Each module has explicit schema/validation.

## 3. Homepage CMS

Suggested tables or typed records:

```text
cms_sections
cms_section_items
site_settings
faqs
mentors
```

Fields:

- key/type;
- status;
- display_order;
- locale future-ready;
- payload/fields;
- starts_at/ends_at optional;
- published_at;
- updated_by.

Cache published homepage payload in Redis; invalidate on publish.

## 4. Blog post fields

Minimum:

- title;
- slug;
- excerpt;
- body sanitized rich text;
- cover media asset;
- category_id;
- author_id;
- status;
- published_at;
- updated_at;
- meta_title;
- meta_description;
- canonical_url override optional;
- og_title/description/image optional;
- robots directive;
- featured flag;
- read_time_minutes derived;
- content revision/audit.

## 5. Category

- name;
- slug;
- description;
- SEO metadata optional;
- active.

Avoid Uncategorized production default where possible.

## 6. Blog listing

Route:

```text
GET /blog?page=1&q=&category=
```

Default per-page: 9 or 12.

Required:

- published only;
- order `published_at DESC`;
- stable secondary sort;
- numbered pagination;
- search;
- category filter;
- popular/featured optional;
- accessible pagination labels.

## 7. Pagination SEO

Each page has unique canonical to itself unless SEO strategy explicitly consolidates. Do not canonical page 2 to page 1 if it hides unique paginated content.

Title example:

```text
Blog Karier & Persiapan Seleksi — Halaman 2 | Brand
```

Pagination is crawlable normal `<a href>` links.

Do not rely only on infinite scroll.

## 8. Blog search

For initial scale, PostgreSQL full-text/trigram search may be sufficient.

Search index candidates:

- title;
- excerpt;
- sanitized plain body;
- category.

If search becomes huge, evaluate dedicated search engine later. Do not introduce Elasticsearch/Meilisearch before evidence.

Search results can be `noindex,follow` to avoid unbounded thin query pages.

## 9. Article detail

Route:

```text
GET /blog/{slug}
```

Response 404 for nonpublished posts to public.

Page includes:

- breadcrumb;
- H1;
- category;
- author;
- publish/update date;
- read time;
- cover;
- semantic article content;
- heading IDs;
- related posts;
- CTA subtle;
- share URL.

## 10. Metadata

Every public page has:

- `<title>`;
- meta description;
- canonical;
- Open Graph;
- Twitter card optional;
- robots;
- favicon/site icons.

Avoid duplicate titles/descriptions.

## 11. Structured data

Potential:

- `Organization`/`WebSite` on site level;
- `Article`/`BlogPosting` article detail;
- `BreadcrumbList`;
- `FAQPage` only when appropriate and visible;
- Product/Offer only if business content genuinely meets schema rules.

Do not output fabricated ratings/reviews/claims.

## 12. Sitemap

Generate sitemap index or single sitemap depending size:

```text
/sitemap.xml
```

Include:

- homepage;
- about;
- active package pages;
- blog posts;
- categories if indexable;
- legal pages if desired.

Exclude:

- auth;
- dashboard;
- admin;
- API;
- preview/draft;
- error pages;
- internal search.

## 13. robots.txt

Allow public pages. Disallow crawl of obvious private route families as defense against crawler noise, but remember robots is not security.

## 14. Slug rules

- lowercase;
- hyphenated;
- unique;
- stable after publication where possible;
- if changed, create 301 redirect old -> new.

## 15. Content redirects

Maintain `url_redirects` table optional:

- old_path;
- new_path;
- status_code 301/302;
- active.

Useful for renamed articles/package pages.

## 16. Images and Core Web Vitals

- Cloudinary transforms;
- responsive `srcset`;
- width/height attributes to reduce CLS;
- lazy load below fold;
- hero LCP image priority/preload carefully;
- modern format automatic where supported;
- do not upload giant 5–10 MB image directly to page.

## 17. Asset/CSS/JS

- Vite hashed production assets;
- long immutable cache for versioned assets;
- split/avoid unused JS;
- no large dashboard JS on public pages unnecessarily.

## 18. Cache

Public content cache candidates:

```text
site:homepage:vX
site:nav:vX
site:footer:vX
blog:index:{page}:{query-hash}
blog:post:{slug}:{updated-version}
plans:public:vX
```

Invalidate targeted keys on publish. Avoid arbitrary long stale legal content after update.

## 19. Preview workflow

Draft CMS/blog may have signed admin preview route:

- authenticated;
- permission checked;
- signed short-lived URL if shared internally;
- `noindex,nofollow`;
- no public cache.

## 20. Publishing workflow

Blog:

```text
draft -> scheduled/published -> archived
```

Actions audited:

- publish;
- unpublish/archive;
- slug change;
- canonical/robots change.

Scheduled publishing by Laravel scheduler.

## 21. Blog admin editor

Features:

- title/slug;
- category;
- cover upload;
- rich text;
- SEO preview fields;
- draft autosave optional;
- preview;
- publish/schedule;
- revision history optional.

Rich HTML sanitizer mandatory. Do not allow arbitrary `<script>`, arbitrary iframe, event handler attributes.

## 22. SEO acceptance

Before public release:

- view-source contains content;
- canonical correct;
- robots correct;
- sitemap valid;
- no private URLs indexed;
- 404 returns real 404;
- pagination links crawlable;
- article structured data valid;
- mobile layout stable;
- image sizes optimized;
- production no debug traces.
