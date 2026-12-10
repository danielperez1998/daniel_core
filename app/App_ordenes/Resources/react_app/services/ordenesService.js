import { apiClient } from './apiClient';

const BASE = '/app-oc/json';

// Órdenes pendientes de aprobación del usuario (lista plana).
export function getOc() {
    return apiClient(`${BASE}/getOc`, {});
}

// Cabecera y detalle (líneas) de una orden.
export function getDetalleOc(idOc) {
    return apiClient(`${BASE}/getDetalleOc`, { idOc });
}

// Responde { arrOc: [{ id, aprobado, message }] }.
export function aprobarOcs(ids) {
    return apiClient(`${BASE}/aprobarOcs`, { arrOc: ids.map((id) => ({ id })) });
}

// Solo una orden por vez. Responde { arrOc: [{ id, rechazado, message }] }.
export function rechazarOc(id, motivo) {
    return apiClient(`${BASE}/rechazarOc`, { arrOc: [{ id, motivo }] });
}
