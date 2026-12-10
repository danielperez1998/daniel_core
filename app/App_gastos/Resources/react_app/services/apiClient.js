// Cliente para las peticiones POST del módulo.
// Si la respuesta es 401 o 419 avisa a context/SessionContext.jsx, que recarga la página.
// Si sale bien devuelve la respuesta; si falla lanza un Error con message, status, data y bodyText,
// así cualquier try/catch se entera del error.

let expireHandler = null;

export function setExpireHandler(handler) {
    expireHandler = handler;
}

export async function apiClient(url, data) {
    let respuesta = {
        success: false,
        data: null,
        message: null,
        bodyText: null,
        status: null
    };
    let responseData = {};

    try {
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            credentials: 'include',
            body: JSON.stringify(data),
        });

        const r = await response.text();

        try {
            responseData = JSON.parse(r);
            respuesta.data = responseData;
        } catch {
            respuesta.data = {};
            respuesta.bodyText = r;
        }

        respuesta.status = response.status;

        if (!response.ok) {

            if (response.status === 401 || response.status === 419) {
                respuesta.message = "Sesion expirada";
                expireHandler?.();
            } else {
                if ('message' in responseData) {
                    respuesta.message = responseData.message;
                } else {
                    respuesta.message = "El servidor está temporalmente caído. Intente más tarde.";
                }
            }
        } else {

            respuesta.success = true;
            if ('message' in responseData) {
                respuesta.message = responseData.message;
            } else {
                respuesta.message = "Operación exitosa";
            }
        }
    } catch (error) {
        if (error instanceof TypeError) {
            respuesta.message = "No hay conexión a Internet o el servidor no responde.";
        } else {
            respuesta.message = "Ocurrió un error inesperado. Vuelva a intentarlo.";
        }
    }

    if (!respuesta.success) {
        throw Object.assign(new Error(respuesta.message), respuesta);
    }
    return respuesta;
}
