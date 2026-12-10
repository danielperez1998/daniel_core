import { apiClient } from './apiClient';

// Sistemas a los que el usuario de la sesión tiene al menos una acción (id, nombre, prefijo).
export function getSistemas() {
    return apiClient('/core/json/getSistemas', {});
}
