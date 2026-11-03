import { autoFetch } from '../lib/http';

const BASE = '/app-oc/json';

export function getOc() {
    return autoFetch(`${BASE}/getOc`, {});
}

export function getDetalleOc(idOc) {
    return autoFetch(`${BASE}/getDetalleOc`, { idOc });
}

export function aprobarOcs(ids) {
    return autoFetch(`${BASE}/aprobarOcs`, {
        arrOc: ids.map((id) => ({ id })),
    });
}

export function rechazarOc(id, motivo) {
    return autoFetch(`${BASE}/rechazarOc`, {
        arrOc: [{ id, motivo }],
    });
}
