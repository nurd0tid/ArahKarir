# CHANGELOG V4

## Visual/reference

- added references 59–63 from latest owner screenshots;
- visual inventory now contains 63 screenshots;
- added visual preference map covering all screenshots from this conversation.

## Exam

- locked answer-before-next behavior;
- separated sequential navigation from explicit early finish;
- early finish modal shows answered/total;
- report-question member modal simplified to reason textarea;
- exact attempt item/question version derived server-side;
- skeleton + subtest-ended states promoted to acceptance requirements;
- added original synthetic demo question-bank taxonomy and fixtures.

## Member / subscription

- defined demo account states from Superadmin through Free/Trial/Stage1/Stage2/Complete/Expired Member;
- clarified Free can browse Stage 1/2/3 without receiving protected payload;
- added demo season/state fixtures.

## Live class / recording

- added scheduled/upcoming/live/ended/cancelled lifecycle;
- Join Now checks entitlement + join window before server redirect to Zoom;
- raw Zoom URL must not appear in unauthorized list/page/API;
- added recording lifecycle and YouTube/protected-provider strategy.

## UI

- added page-by-page responsive matrix;
- added SVG hover animation rule with reduced-motion compliance;
- added explicit mobile exam behavior;
- required loading/skeleton/error/empty/locked states per page.

## AI workflow

- expanded task queue for demo seeds, live classes, recordings, report workflow, responsive verification;
- E2E demo scenarios now form a release acceptance layer;
- DONE remains prohibited without DAILYLOG evidence.
