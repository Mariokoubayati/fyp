// k6 load test: each virtual student signs in once, then uses the app like a person would
// (open a screen, look at it for 1 to 3 seconds, open the next one). Run it with ./unicircle load
import http from 'k6/http';
import { check, sleep } from 'k6';

const BASE = 'http://web/api/v1';
const USERS = JSON.parse(open('/users.json'));
const VUS = Number(__ENV.VUS);

export const options = {
  scenarios: { students: { executor: 'constant-vus', vus: VUS, duration: `${__ENV.SECONDS_LONG}s` } },
  setupTimeout: '180s',
  summaryTrendStats: ['med', 'p(95)', 'max'],
  thresholds: {
    http_req_failed: ['rate<0.01'],
    checks: ['rate>0.99'],
    'http_req_duration{screen:home}': ['p(95)<1500'],
    'http_req_duration{screen:marketplace}': ['p(95)<800'],
    'http_req_duration{screen:events}': ['p(95)<800'],
    'http_req_duration{screen:groups}': ['p(95)<1500'],
    'http_req_duration{screen:lending}': ['p(95)<800'],
    'http_req_duration{screen:trust}': ['p(95)<1500'],
    'http_req_duration{screen:chat}': ['p(95)<800'],
  },
};

export function setup() {
  // The sign-in limit is 60 a minute per address, and all these students share one.
  return USERS.slice(0, Math.min(VUS, 40)).map((email) => {
    const r = http.post(`${BASE}/auth/login`, JSON.stringify({ email, password: 'password' }), { headers: { 'Content-Type': 'application/json', Accept: 'application/json' } });
    return r.json('data.access_token');
  });
}

const SCREENS = [
  ['home', '/recommendations'],
  ['marketplace', '/listings'],
  ['marketplace', '/listings?search=notes'],
  ['groups', '/study-groups/recommended'],
  ['events', '/events'],
  ['lending', '/loans'],
  ['trust', '/me/trust'],
  ['chat', '/conversations'],
  ['chat', '/me/badges'],
];

export default function (tokens) {
  const headers = { Authorization: `Bearer ${tokens[(__VU - 1) % tokens.length]}`, Accept: 'application/json' };
  const [screen, path] = SCREENS[Math.floor(Math.random() * SCREENS.length)];
  const r = http.get(BASE + path, { headers, tags: { screen } });
  check(r, { 'answered 200': (x) => x.status === 200 });
  sleep(1 + Math.random() * 2);
}
