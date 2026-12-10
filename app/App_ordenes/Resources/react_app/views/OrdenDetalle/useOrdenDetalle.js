import { useState } from 'react';
import { useNavigate } from 'react-router';
import { useQuery } from '@tanstack/react-query';
import { toast } from 'sonner';
import { idDe, useDecisionOrdenes, useOrdenesPendientes } from '@ordenes/hooks/useOrdenesPendientes';
import { getDetalleOc } from '@ordenes/services/ordenesService';
import { parseCantidad, parseMonto } from '@ordenes/utils/format';

// Totales de la orden: el neto se suma por línea; iva y total vienen repetidos en cada línea con el total de la oc.
function calcularTotales(detalle) {
    let totalNeto = 0;
    let totalIva = 0;
    let totalOc = 0;
    for (const item of detalle) {
        totalNeto += parseMonto(item.valor) * parseCantidad(item.cantidad_ordencompra);
        totalIva = parseMonto(item.total_iva);
        totalOc = parseMonto(item.total_final);
    }
    return { totalNeto, totalIva, totalOc };
}

// Estado de la vista OrdenDetalle: cabecera y líneas de la orden, datos del listado (planta, criticidad,
// prioridad, moneda y monto), aprobar o rechazar y el resultado. Tras una decisión exitosa, al cerrar vuelve al listado.
export function useOrdenDetalle(idOc) {
    const navigate = useNavigate();
    const lista = useOrdenesPendientes();
    const { aprobar, rechazar, procesando } = useDecisionOrdenes();
    const [dialogo, setDialogo] = useState(null); // 'aprobar' | 'rechazar'
    const [resultados, setResultados] = useState(null); // { tipo, items }
    const [decision, setDecision] = useState(''); // '' | 'aprobada' | 'rechazada'
    // La orden del listado se guarda la primera vez: al aprobarla sale de la caché del listado.
    const [ordenGuardada, setOrdenGuardada] = useState(null);

    const consulta = useQuery({
        queryKey: ['ordenDetalle', idOc],
        queryFn: async () => (await getDetalleOc(idOc)).data,
        // Sin caché al salir: la orden puede haber cambiado de estado la próxima vez que se abra.
        gcTime: 0,
    });

    const ordenLista = lista.ordenes.find((o) => idDe(o) === String(idOc)) ?? null;
    if (ordenLista && ordenGuardada !== ordenLista) setOrdenGuardada(ordenLista);
    const orden = ordenLista ?? ordenGuardada;

    const cabecera = consulta.data?.cabecera ?? null;
    const detalle = consulta.data?.detalle ?? [];

    function resultadoBase(r, extra = {}) {
        return {
            ...r,
            folio: cabecera?.nrofolio_ordencompra,
            proveedor: cabecera?.nombre_proveedor?.trim(),
            monto: orden?.monto,
            moneda: orden?.moneda,
            ...extra,
        };
    }

    async function confirmarAprobar() {
        try {
            const [r] = await aprobar([idOc]);
            if (r) {
                if (r.aprobado === true) setDecision('aprobada');
                setResultados({ tipo: 'aprobacion', items: [resultadoBase(r)] });
            }
        } catch (error) {
            toast.error(error.message);
        }
        setDialogo(null);
    }

    async function confirmarRechazo(motivo) {
        try {
            const [r] = await rechazar({ id: idOc, motivo });
            if (r) {
                if (r.rechazado === true) setDecision('rechazada');
                setResultados({ tipo: 'rechazo', items: [resultadoBase(r, { motivo })] });
            }
        } catch (error) {
            toast.error(error.message);
        }
        setDialogo(null);
    }

    return {
        orden,
        cabecera,
        detalle,
        moneda: (orden?.moneda ?? '').trim(),
        totales: calcularTotales(detalle),
        cargando: consulta.isPending,
        error: consulta.error?.message ?? null,

        decision,
        dialogo,
        pedirAprobar: () => setDialogo('aprobar'),
        pedirRechazo: () => setDialogo('rechazar'),
        cerrarDialogo: () => setDialogo(null),
        confirmarAprobar,
        confirmarRechazo,
        procesando,

        resultados,
        cerrarResultados: () => {
            setResultados(null);
            if (decision) navigate('/');
        },
        volver: () => navigate('/'),
    };
}
