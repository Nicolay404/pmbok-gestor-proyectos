// Prueba de carga corta del PR (spec 011, contracts/monitoreo-json.md).
// Tasa de llegada fija para que dos ejecuciones generen el mismo tráfico (SC-003).
// Sin thresholds: las métricas son informativas (FR-011).
import http from 'k6/http';
import { check, sleep } from 'k6';
import exec from 'k6/execution';

const BASE_URL = __ENV.BASE_URL || 'http://app:8000';
const PASSWORD = __ENV.DEMO_PASSWORD;
const USERS = ['pmo@pmbok.local', 'gerente1@pmbok.local', 'gerente2@pmbok.local', 'gerente3@pmbok.local'];
const DURATION = __ENV.LOAD_DURATION || '60s';

export const options = {
    scenarios: {
        calentamiento: {
            executor: 'constant-arrival-rate',
            rate: 2,
            timeUnit: '1s',
            duration: '10s',
            preAllocatedVUs: 5,
            maxVUs: 10,
            tags: { fase: 'calentamiento' },
        },
        carga: {
            executor: 'constant-arrival-rate',
            rate: Number(__ENV.LOAD_RATE || 4),
            timeUnit: '1s',
            duration: DURATION,
            startTime: '10s',
            preAllocatedVUs: 10,
            maxVUs: 30,
            tags: { fase: 'carga' },
        },
    },
    summaryTrendStats: ['avg', 'p(95)', 'max'],
};

// Estado por usuario virtual: cada VU inicia sesión una vez y guarda sus proyectos.
let projectIds = null;

function login() {
    const email = USERS[exec.vu.idInTest % USERS.length];
    const form = http.get(`${BASE_URL}/iniciar-sesion`, { tags: { name: 'login-form' } });
    const token = form.html().find('input[name=_token]').attr('value');
    const res = http.post(
        `${BASE_URL}/iniciar-sesion`,
        { _token: token, email, password: PASSWORD },
        { tags: { name: 'login' } },
    );
    const loggedIn = check(res, { 'sesión iniciada': (r) => r.status === 200 && !r.url.includes('/iniciar-sesion') });
    if (!loggedIn) {
        // Sin sesión no se mide la página de login como si fuera el portafolio: se reintenta en la siguiente iteración.
        projectIds = null;
        return;
    }

    const list = http.get(`${BASE_URL}/proyectos`, { tags: { name: 'proyectos' } });
    const ids = new Set();
    for (const match of (list.body || '').matchAll(/\/proyectos\/([a-f0-9]{24})/g)) {
        ids.add(match[1]);
    }
    projectIds = [...ids];
}

export function setup() {
    if (!PASSWORD) {
        throw new Error('Falta DEMO_PASSWORD (contraseña de los usuarios de demostración).');
    }
}

export default function () {
    if (projectIds === null) {
        login();
    }

    check(http.get(`${BASE_URL}/proyectos`, { tags: { name: 'proyectos' } }), {
        'portafolio 200': (r) => r.status === 200,
    });

    if (projectIds.length > 0) {
        const id = projectIds[exec.scenario.iterationInTest % projectIds.length];
        check(http.get(`${BASE_URL}/proyectos/${id}`, { tags: { name: 'proyecto' } }), {
            'carpeta 200': (r) => r.status === 200,
        });
    }

    check(http.get(`${BASE_URL}/estado`, { tags: { name: 'estado' } }), {
        'estado 200': (r) => r.status === 200,
    });

    sleep(1);
}
