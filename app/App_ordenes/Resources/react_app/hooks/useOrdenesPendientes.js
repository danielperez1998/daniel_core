import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { aprobarOcs, getOc, rechazarOc } from '@ordenes/services/ordenesService';

export const ORDENES_KEY = ['ordenes'];

// Id de una orden del listado como texto (las respuestas de aprobar/rechazar lo traen como número).
export const idDe = (orden) => String(orden.idordencompra ?? '');

// Saca de la caché del listado las órdenes que ya no están pendientes.
function quitarOrdenes(data, ids) {
    if (!Array.isArray(data) || ids.length === 0) return data;
    return data.filter((o) => !ids.includes(idDe(o)));
}

// Órdenes pendientes del usuario. Las usan el listado y el detalle (planta, criticidad, prioridad, moneda y monto).
export function useOrdenesPendientes() {
    const consulta = useQuery({
        queryKey: ORDENES_KEY,
        queryFn: async () => {
            const { data } = await getOc();
            return Array.isArray(data) ? data : [];
        },
    });

    return {
        ordenes: consulta.data ?? [],
        cargando: consulta.isPending,
        error: consulta.error?.message ?? null,
        recargando: consulta.isFetching && !consulta.isPending,
        recargar: () => consulta.refetch(),
    };
}

// Aprobar varias y rechazar una. Devuelven arrOc del servidor y quitan del listado las que salieron bien.
export function useDecisionOrdenes() {
    const queryClient = useQueryClient();

    const aprobar = useMutation({
        mutationFn: async (ids) => (await aprobarOcs(ids)).data.arrOc ?? [],
        onSuccess: (arrOc) => {
            const ok = arrOc.filter((r) => r.aprobado === true).map((r) => String(r.id));
            queryClient.setQueryData(ORDENES_KEY, (data) => quitarOrdenes(data, ok));
        },
    });

    const rechazar = useMutation({
        mutationFn: async ({ id, motivo }) => (await rechazarOc(id, motivo)).data.arrOc ?? [],
        onSuccess: (arrOc) => {
            const ok = arrOc.filter((r) => r.rechazado === true).map((r) => String(r.id));
            queryClient.setQueryData(ORDENES_KEY, (data) => quitarOrdenes(data, ok));
        },
    });

    return {
        aprobar: aprobar.mutateAsync,
        rechazar: rechazar.mutateAsync,
        procesando: aprobar.isPending || rechazar.isPending,
    };
}
