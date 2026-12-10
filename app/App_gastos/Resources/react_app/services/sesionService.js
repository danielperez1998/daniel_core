import { apiClient } from './apiClient';

// Cierra la sesión con el endpoint de Core. Si falla devuelve el error de apiClient en vez de lanzarlo:
// quien la llama sale al login igual.
export async function cerrarSesion() {
    try {
        return await apiClient('/core/json/cerrarSesion', {});
    } catch (error) {
        return error;
    }
}
