import http from 'k6/http';
import { check, fail, sleep } from 'k6';
import exec from 'k6/execution';
import { Rate } from 'k6/metrics';

const baseUrl = (__ENV.BASE_URL || '').replace(/\/$/, '');
const password = __ENV.K6_PASSWORD || '';
const context = JSON.parse(open(__ENV.LOAD_CONTEXT || '../../storage/app/private/load-testing/context.json'));

if (!baseUrl || !password) {
    throw new Error('BASE_URL and K6_PASSWORD are required.');
}

const loginFailures = new Rate('login_failures');
const examStartFailures = new Rate('exam_start_failures');
const autosaveFailures = new Rate('autosave_failures');
const finalizeFailures = new Rate('finalize_failures');
const rankingFailures = new Rate('ranking_failures');

export const options = {
    discardResponseBodies: false,
    scenarios: {
        login_burst: {
            executor: 'per-vu-iterations',
            vus: context.cohorts.login.count,
            iterations: 1,
            maxDuration: '30s',
            exec: 'loginBurst',
        },
        exam_flow: {
            executor: 'per-vu-iterations',
            vus: context.cohorts.exam.count,
            iterations: 1,
            startTime: '5s',
            maxDuration: '45s',
            exec: 'examFlow',
        },
        ranking_spike: {
            executor: 'per-vu-iterations',
            vus: context.cohorts.ranking.count,
            iterations: 1,
            startTime: '35s',
            maxDuration: '30s',
            exec: 'rankingSpike',
        },
    },
    thresholds: {
        login_failures: ['rate<0.001'],
        exam_start_failures: ['rate<0.001'],
        autosave_failures: ['rate<0.001'],
        finalize_failures: ['rate<0.001'],
        ranking_failures: ['rate<0.001'],
        'http_req_duration{operation:login}': ['p(95)<2000'],
        'http_req_duration{operation:exam_start}': ['p(95)<2000'],
        'http_req_duration{operation:autosave}': ['p(95)<500'],
        'http_req_duration{operation:autosave_contention}': ['p(95)<3000'],
        'http_req_duration{operation:finalize}': ['p(95)<2000'],
        'http_req_duration{operation:ranking}': ['p(95)<1500'],
    },
};

function emailFor(cohortName) {
    const cohort = context.cohorts[cohortName];
    const number = cohort.start + exec.scenario.iterationInTest;

    return `${context.email_prefix}${String(number).padStart(3, '0')}${context.email_domain}`;
}

function json(response) {
    try {
        return response.json();
    } catch (_) {
        return null;
    }
}

function csrfHeaders() {
    const response = http.get(`${baseUrl}/sanctum/csrf-cookie`, {
        tags: { operation: 'csrf' },
        headers: { Accept: 'application/json' },
    });
    if (response.status !== 204) {
        fail(`CSRF bootstrap failed with status ${response.status}`);
    }
    const token = http.cookieJar().cookiesForURL(baseUrl)['XSRF-TOKEN'];
    if (!token || !token[0]) {
        fail('CSRF cookie is missing.');
    }

    return {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        Origin: baseUrl,
        Referer: `${baseUrl}/`,
        'X-XSRF-TOKEN': decodeURIComponent(token[0]),
    };
}

function login(email) {
    const headers = csrfHeaders();
    const response = http.post(`${baseUrl}/login`, JSON.stringify({ email, password }), {
        headers,
        tags: { operation: 'login' },
    });
    const body = json(response);
    const ok = check(response, {
        'login returns canonical success': (r) => r.status === 200 && body?.success === true && body?.code === 'AUTH_LOGIN_SUCCESS',
        'login returns request ID': (r) => Boolean(r.headers['X-Request-Id']),
    });

    return { ok, headers: csrfHeaders() };
}

export function loginBurst() {
    const result = login(emailFor('login'));
    loginFailures.add(!result.ok);
}

export function examFlow() {
    const loginResult = login(emailFor('exam'));
    loginFailures.add(!loginResult.ok);
    if (!loginResult.ok) {
        examStartFailures.add(true);
        autosaveFailures.add(true);
        finalizeFailures.add(true);
        return;
    }

    const start = http.post(
        `${baseUrl}/api/v1/exams/${context.exam_id}/attempts`,
        JSON.stringify({ subtest_id: context.subtest_id }),
        { headers: loginResult.headers, tags: { operation: 'exam_start' } },
    );
    const startBody = json(start);
    const started = check(start, {
        'exam starts from an immutable snapshot': (r) => r.status === 201 && startBody?.code === 'EXAM_ATTEMPT_STARTED',
        'active payload has no answer key': () => start.body && !/correct_answer|answer_key|explanation/i.test(start.body),
    });
    examStartFailures.add(!started);
    if (!started) {
        autosaveFailures.add(true);
        finalizeFailures.add(true);
        return;
    }

    const attemptId = startBody.data.attempt_id;
    const item = startBody.data.items[0];
    const options = item?.question?.options || [];
    if (!attemptId || !item?.item_id || options.length < 2) {
        autosaveFailures.add(true);
        finalizeFailures.add(true);
        return;
    }

    const saveUrl = `${baseUrl}/api/v1/exam-attempts/${attemptId}/answers/${item.item_id}`;
    const firstPayload = JSON.stringify({ answer: options[0].id, client_seq: 1 });
    const concurrent = http.batch([
        { method: 'PUT', url: saveUrl, body: firstPayload, params: { headers: loginResult.headers, tags: { operation: 'autosave_contention' } } },
        { method: 'PUT', url: saveUrl, body: firstPayload, params: { headers: loginResult.headers, tags: { operation: 'autosave_contention' } } },
    ]);
    const concurrentBodies = concurrent.map(json);
    const concurrentOk = check(concurrent, {
        'concurrent identical autosaves both commit safely': (responses) => responses.every((r, index) => r.status === 200 && concurrentBodies[index]?.code === 'EXAM_ANSWER_SAVED'),
        'one concurrent autosave is idempotent': () => concurrentBodies.some((body) => body?.data?.idempotent === true),
    });

    sleep(5 + (Math.random() * 10));
    const latest = http.put(
        saveUrl,
        JSON.stringify({ answer: options[1].id, client_seq: 2 }),
        { headers: loginResult.headers, tags: { operation: 'autosave' } },
    );
    const latestBody = json(latest);
    const latestOk = check(latest, {
        'newer client sequence is durable': (r) => r.status === 200 && latestBody?.data?.client_seq === 2,
    });
    autosaveFailures.add(!(concurrentOk && latestOk));

    sleep(0.25);
    const finalized = http.post(
        `${baseUrl}/api/v1/exam-attempts/${attemptId}/submit`,
        '{}',
        { headers: loginResult.headers, tags: { operation: 'finalize' } },
    );
    const finalizedBody = json(finalized);
    const finalizedOk = check(finalized, {
        'attempt finalizes exactly once': (r) => r.status === 200 && finalizedBody?.code === 'EXAM_SUBMITTED',
        'final summary is server-scored': () => typeof finalizedBody?.data?.normalized_score === 'number',
    });
    finalizeFailures.add(!finalizedOk);
}

export function rankingSpike() {
    const loginResult = login(emailFor('ranking'));
    loginFailures.add(!loginResult.ok);
    if (!loginResult.ok) {
        rankingFailures.add(true);
        return;
    }

    let allOk = true;
    for (let index = 0; index < 8; index += 1) {
        const response = http.get(`${baseUrl}/api/v1/rankings/exams/${context.exam_id}?page=1`, {
            headers: loginResult.headers,
            tags: { operation: 'ranking' },
        });
        const body = json(response);
        allOk = check(response, {
            'ranking spike returns canonical page': (r) => r.status === 200 && body?.success === true && body?.code === 'RANKING_LISTED',
        }) && allOk;
        sleep(0.1);
    }
    rankingFailures.add(!allOk);
}
