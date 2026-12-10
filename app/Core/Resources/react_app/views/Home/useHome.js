import { useState } from 'react';
import { useQuery } from '@tanstack/react-query';
import { Box, FileText, Receipt } from 'lucide-react';
import { getSistemas } from '@core/services/homeService';
import { useTema } from '@core/hooks/useTema';
import { useCerrarSesion } from '@core/hooks/useCerrarSesion';

// Ícono, título, texto y url de entrada de cada sistema, por id de la tabla systems.
// Un sistema que no está aquí se muestra como no configurado y no se puede abrir.
const SISTEMAS = {
    1: { icono: Box, titulo: 'Administración', texto: 'Gestiona usuarios, roles y permisos de acceso del sistema', url: '/core' },
    2: { icono: FileText, titulo: 'Ordenes de compra', texto: 'Gestiona aprobaciones y rechazos de las ordenes de compra', url: '/app-oc' },
    3: { icono: Receipt, titulo: 'Rendición de gastos', texto: 'Gestiona la rendición de gastos', url: '/app-gastos' },
};

function armarSistema(sistema) {
    return { id: sistema.id, nombre: sistema.nombre, ...(SISTEMAS[sistema.id] ?? { url: null }) };
}

// Estado del home: sistemas del usuario, entrada a un sistema, tema y cierre de sesión.
// Entrar a un sistema y salir recargan la página completa: la navegación entre módulos no es SPA.
export function useHome() {
    const [abriendo, setAbriendo] = useState(null); // id del sistema que se está abriendo
    const { oscuro, cambiarTema } = useTema();

    const consulta = useQuery({
        queryKey: ['sistemas'],
        queryFn: async () => (await getSistemas()).data.sistemas.map(armarSistema),
    });

    const { salir, saliendo } = useCerrarSesion();

    function abrir(sistema) {
        if (!sistema.url || abriendo) return;
        setAbriendo(sistema.id);
        window.location.href = sistema.url;
    }

    return {
        sistemas: consulta.data ?? [],
        cargando: consulta.isPending,
        error: consulta.error?.message ?? null,
        abriendo,
        abrir,
        oscuro,
        cambiarTema,
        salir,
        saliendo,
    };
}
