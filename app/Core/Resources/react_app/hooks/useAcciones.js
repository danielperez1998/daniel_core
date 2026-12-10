import { useQuery } from '@tanstack/react-query';
import { getAcciones } from '@core/services/usuariosService';

// Todas las acciones con su sistema. Las usan los diálogos de editar y crear usuario (árbol de permisos).
// No cambian mientras se usa la vista: se piden una vez y quedan en caché.
export function useAcciones() {
    const consulta = useQuery({
        queryKey: ['acciones'],
        queryFn: async () => (await getAcciones()).data.acciones,
        staleTime: Infinity,
    });

    return {
        acciones: consulta.data ?? [],
        cargando: consulta.isPending,
        error: consulta.error?.message ?? null,
    };
}
