# Manifest — Specification Pack v4

## Root

- `README.md` — entry point/read order and V4 locked decisions.
- `AGENTS.md` — mandatory AI/developer engineering contract.
- `PROJECT_BLUEPRINT.md` — master product/architecture blueprint.
- `IMPLEMENTATION_PLAN.md` — execution entry point.
- `TASKS.md` — canonical granular implementation queue.
- `DAILYLOG.md` — evidence-oriented execution log template.
- `CHANGELOG_V3.md` — historical V3 additions.
- `CHANGELOG_V4.md` — V4 additions.
- `MANIFEST.md` — this file.
- `MANIFEST.sha256` — file integrity hashes generated when pack is built.

## Canonical docs

- `docs/SPEC_INDEX.md` — domain/read map.
- `docs/specs/00_PRODUCT_SCOPE_AND_REFERENCES.md`
- `docs/specs/01_STACK_AND_ARCHITECTURE.md`
- `docs/specs/02_UI_UX_AND_PAGE_MAP.md`
- `docs/specs/03_RBAC_AND_DASHBOARDS.md`
- `docs/specs/04_DATABASE_AND_DATA_LIFECYCLE.md`
- `docs/specs/05_API_CONTRACT_AND_SECURITY.md`
- `docs/specs/06_AUTH_EMAIL_OTP_AND_SESSIONS.md`
- `docs/specs/07_SUBSCRIPTION_COMMERCE_ENTITLEMENTS.md`
- `docs/specs/08_EXAM_QUESTION_BANK_AND_ANTI_CHEAT.md`
- `docs/specs/09_RANKING_REALTIME_AND_REDIS.md`
- `docs/specs/10_CMS_BLOG_SEO.md`
- `docs/specs/11_MEDIA_CLOUDINARY_AND_CONTENT_DELIVERY.md`
- `docs/specs/12_INFRA_NGINX_VPS_SCALING.md`
- `docs/specs/13_ERRORS_OBSERVABILITY_AUDIT.md`
- `docs/specs/14_TESTING_LOAD_SECURITY_ACCEPTANCE.md`
- `docs/specs/15_IMPLEMENTATION_PLAN.md`
- `docs/specs/16_API_ENDPOINT_CATALOG.md`
- `docs/specs/17_DATABASE_SCHEMA_CATALOG.md`
- `docs/specs/18_RESEARCH_SOURCES.md`
- `docs/specs/19_BOOTSTRAP_AND_CONFIGURATION.md`
- `docs/specs/20_MEMBER_PORTAL_AND_ONBOARDING.md`
- `docs/specs/21_DESIGN_SYSTEM_RESPONSIVE_AND_FEEDBACK.md`
- `docs/specs/22_EXAM_INTERACTION_QUESTION_REPORTING_AND_TRIAL.md`
- `docs/specs/23_SYSTEM_RELATIONSHIPS_AND_DATA_FLOWS.md`
- `docs/specs/24_AI_TASK_DAILYLOG_AND_COMPLETION_PROTOCOL.md`
- `docs/specs/25_ADMIN_OPERATIONS_AND_MENU_MAP.md`
- `docs/specs/26_DEMO_DEVELOPMENT_ACCOUNTS_AND_SEED_DATA.md`
- `docs/specs/27_LIVE_CLASS_RECORDING_AND_LEARNING_EVENTS.md`
- `docs/specs/28_PAGE_BY_PAGE_RESPONSIVE_UI_MATRIX.md`
- `docs/specs/29_DEMO_ACCEPTANCE_SCENARIOS.md`
- `docs/specs/30_DATA_RELATION_ERD_AND_ACCESS_MODEL.md`
- `docs/specs/31_VISUAL_REFERENCE_PREFERENCE_MAP.md`
- `docs/specs/32_API_CODE_CATALOG_AND_FRONTEND_BEHAVIOR.md`

## Visual references

- `docs/references/INDEX.md` — gallery/index.
- `docs/references/01..63` — owner-provided screenshot/assets available in this pack.

## Examples

- `examples/env/.env.example.spec`
- `examples/nginx/app.conf.example`
- `examples/demo/demo-users.example.yaml`
- `examples/demo/demo-question-bank.example.yaml`
- `examples/demo/demo-live-classes.example.yaml`
- `examples/api/response-contract.examples.json`

## Archive

- `docs/archive/` — superseded material. Archive never overrides canonical docs.

## Source-of-truth precedence

1. latest explicit owner requirement;
2. `AGENTS.md`;
3. canonical `docs/specs/`;
4. `PROJECT_BLUEPRINT.md`;
5. implementation/tests must be aligned;
6. archive never wins.
