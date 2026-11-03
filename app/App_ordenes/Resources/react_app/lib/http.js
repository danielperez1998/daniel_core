// misma logica que autoFetch del Core, agrega el token csrf solo

export function getCsrfToken() {
    return document.getElementById('csrf_token')?.value ?? '';
}

export async function autoFetch(url, data = {}) {
    let respuesta = {
        success: false,
        data: null,
        message: null,
        bodyText: null,
        status: null,
    };
    let responseData = {};

    try {
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(),
            },
            credentials: 'include',
            body: JSON.stringify({ ...data, _token: getCsrfToken() }),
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
            if (response.status === 419) {
                respuesta.message = 'El formulario ha expirado, Debe recargar la pagina';
            } else if (response.status === 401) {
                respuesta.message = 'Sesion no iniciada';
                setTimeout(() => {
                    window.location.reload();
                }, 1000);
            } else if (responseData && typeof responseData === 'object' && 'message' in responseData) {
                respuesta.message = responseData.message;
            } else {
                respuesta.message = 'El servidor está temporalmente caído. Intente más tarde.';
            }
        } else {
            respuesta.success = true;
            if (responseData && typeof responseData === 'object' && !Array.isArray(responseData) && 'message' in responseData) {
                respuesta.message = responseData.message;
            } else {
                respuesta.message = 'Operación exitosa';
            }
        }
    } catch (error) {
        if (error instanceof TypeError) {
            respuesta.message = 'No hay conexión a Internet o el servidor no responde.';
        } else {
            respuesta.message = 'Ocurrió un error inesperado. Vuelva a intentarlo.';
        }
    }
    return respuesta;
}
