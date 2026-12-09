// Prueba de las alertas de producción (spec 011, contracts/alertas.md, quickstart §6).
// 10 peticiones por segundo durante 6 minutos: 1 a /_diagnostico/error (10 % de errores 5xx, por encima
// del umbral del 5 %) y 9 a /estado. Queda por debajo del límite de 600 peticiones por minuto de las rutas.
// Uso: docker compose -f compose.prod.yaml --env-file .env.prod --profile carga run --rm k6 run /scripts/alertas.js
import http from 'k6/http';
import { check } from 'k6';
import exec from 'k6/execution';

const BASE_URL = __ENV.BASE_URL || 'http://app:8080';
const TOKEN = __ENV.DIAGNOSTICO_TOKEN;

export const options = {
    scenarios: {
        alertas: {
            executor: 'constant-arrival-rate',
            rate: 10,
            timeUnit: '1s',
            duration: __ENV.ALERT_DURATION || '6m',
            preAllocatedVUs: 10,
            maxVUs: 30,
        },
    },
};

export function setup() {
    if (!TOKEN) {
        throw new Error('Falta DIAGNOSTICO_TOKEN: defínelo en .env.prod y reinicia la app para registrar las rutas de diagnóstico.');
    }
}

export default function () {
    if (exec.scenario.iterationInTest % 10 === 0) {
        const res = http.get(`${BASE_URL}/_diagnostico/error`, {
            headers: { 'X-Diagnostico-Token': TOKEN },
            tags: { name: 'diagnostico-error' },
            responseCallback: http.expectedStatuses(500),
        });
        check(res, { 'el error es controlado (500)': (r) => r.status === 500 });
    } else {
        const res = http.get(`${BASE_URL}/estado`, { tags: { name: 'estado' } });
        check(res, { 'estado responde 200': (r) => r.status === 200 });
    }
}
