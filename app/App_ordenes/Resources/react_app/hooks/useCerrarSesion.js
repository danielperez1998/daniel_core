import { useMutation } from '@tanstack/react-query';
import { cerrarSesion } from '@ordenes/services/sesionService';

// Cierra la sesión y sale al login con recarga completa. Avisa a las otras pestañas para que se recarguen.
export function useCerrarSesion() {
    const salir = useMutation({
        mutationFn: cerrarSesion,
        onSettled: () => {
            localStorage.setItem('logout', Date.now());
            window.location.href = '/login';
        },
    });

    return {
        salir: () => salir.mutate(),
        // Tras cerrar la sesión sigue "saliendo" mientras el navegador cambia de página.
        saliendo: salir.isPending || salir.isSuccess,
    };
}
