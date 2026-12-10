import { apiClient } from './apiClient';

// Todos los usuarios del core (con sus grupos) y todos los grupos (con nombre_origin).
export function getDataUserCrud() {
    return apiClient('/core/json/getDataUserCrud', {});
}

// Todas las acciones con el nombre de su sistema (sistema, nombre_rol, nombre).
export function getAcciones() {
    return apiClient('/core/json/getAcciones', {});
}

// Un usuario con su origen, grupos y acciones, para el diálogo de edición.
export function getDataUserEdit(id) {
    return apiClient('/core/json/getDataUserEdit', { id });
}

// Aplica solo las diferencias: action y group son listas de { id, action: 'add' | 'remove' }.
// Responde { usuario } con los datos ya actualizados.
export function updateUserEdit(userId, action, group) {
    return apiClient('/core/json/updateUserEdit', { userId, action, group });
}

export function bloquearUsuario(userId) {
    return apiClient('/core/json/bloquearUsuario', { userId });
}

export function desbloquearUsuario(userId) {
    return apiClient('/core/json/desbloquearUsuario', { userId });
}

// Usuarios no bloqueados de la base Maestros, con su centro de costo.
export function getUserMaestro() {
    return apiClient('/core/json/getUserMaestro', {});
}

// Agrega un usuario de Maestros al core con sus acciones: action es una lista de { id, action: 'add' }.
// Responde { newUser } o 409 con message.
export function agregarUserMaestro(idUserMaestro, action) {
    return apiClient('/core/json/agregarUserMaestro', { idUserMaestro, action });
}
