// Texto para comparar en buscadores: sin tildes y en mayúsculas.
export function normalizar(texto) {
    return String(texto ?? '')
        .normalize('NFD')
        .replace(/[̀-ͯ]/g, '')
        .toUpperCase();
}

// true si busqueda (sin tildes, sin importar mayúsculas) aparece dentro de texto. Búsqueda vacía coincide siempre.
export function contiene(texto, busqueda) {
    return normalizar(texto).includes(normalizar(busqueda));
}
