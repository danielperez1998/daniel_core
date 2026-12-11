import { useState } from 'react';
import { useQuery } from '@tanstack/react-query';
import { Box, FileText, Receipt } from 'lucide-react';
import { getSistemas } from '@core/services/homeService';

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

// Estado del home: sistemas del usuario y entrada a un sistema. Tema y cierre de sesión están en el menú lateral.
// Entrar a un sistema recarga la página completa: la navegación entre módulos no es SPA.
export function useHome() {
    const [abriendo, setAbriendo] = useState(null); // id del sistema que se está abriendo

    const consulta = useQuery({
        queryKey: ['sistemas'],
        queryFn: async () => (await getSistemas()).data.sistemas.map(armarSistema),
    });

    // Se llama en el clic izquierdo simple sobre el enlace del card: la navegación la hace el propio <a>.
    function abrir(sistema, e) {
        if (abriendo) {
            e?.preventDefault();
            return;
        }
        setAbriendo(sistema.id);
    }

    return {
        sistemas: consulta.data ?? [],
        cargando: consulta.isPending,
        error: consulta.error?.message ?? null,
        abriendo,
        abrir,
    };
}
