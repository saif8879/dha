import http from 'k6/http';
import { check, sleep } from 'k6';

export const options = {
  scenarios: { smoke: { executor: 'ramping-vus', stages: [{ duration: '30s', target: 5 }, { duration: '60s', target: 20 }, { duration: '30s', target: 0 }] } },
  thresholds: { http_req_failed: ['rate<0.01'], http_req_duration: ['p(95)<1200'] },
};

const base = __ENV.BASE_URL || 'http://127.0.0.1:8000';
export default function () {
  for (const path of ['/up', '/admin/ganpatibappa.morya2027']) {
    const response = http.get(`${base}${path}`, { redirects: 0 });
    check(response, { [`${path} healthy`]: (r) => r.status >= 200 && r.status < 400 });
  }
  sleep(1);
}