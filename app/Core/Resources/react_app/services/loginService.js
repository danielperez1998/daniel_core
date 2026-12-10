import { apiClient } from './apiClient';

// Orígenes de usuario para el login (id, nombre). No requiere sesión.
export function getOrigenes() {
    return apiClient('/core/json/getOrigenes', {});
}

// Valida credenciales y crea la sesión de Laravel. Responde { redirect } o 422 / 429 con message.
export function loginValidate(origen, login, pass) {
    return apiClient('/core/json/loginValidate', { origen, login, pass });
}
