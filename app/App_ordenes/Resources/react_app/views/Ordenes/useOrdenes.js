import { useState } from 'react';
import { toast } from 'sonner';
import { idDe, useDecisionOrdenes, useOrdenesPendientes } from '@ordenes/hooks/useOrdenesPendientes';
import { contiene } from '@ordenes/utils/texto';

// Texto en el que busca el buscador: folio, proveedor, planta y criticidad.
function textoBusqueda(orden) {
    return `${orden.nrofolio_ordencompra} ${orden.nombre_proveedor} ${orden.nombre_planta} ${orden.nombre_criticidad}`;
}

// Agrega datos del listado a la respuesta del servidor para mostrarlos en el resultado.
function enriquecer(arrOc, ordenes, extra = {}) {
    return arrOc.map((r) => {
        const orden = ordenes.find((o) => idDe(o) === String(r.id)) ?? {};
        return {
            ...r,
            folio: orden.nrofolio_ordencompra,
            proveedor: orden.nombre_proveedor?.trim(),
            monto: orden.monto,
            moneda: orden.moneda,
            ...extra,
        };
    });
}

// Estado de la vista Ordenes: listado, buscador, selección múltiple, aprobar varias o rechazar una, y resultados.
export function useOrdenes() {
    const lista = useOrdenesPendientes();
    const { aprobar, rechazar, procesando } = useDecisionOrdenes();
    const [texto, setTexto] = useState('');
    const [seleccionadas, setSeleccionadas] = useState(() => new Set());
    const [dialogo, setDialogo] = useState(null); // 'aprobar' | 'rechazar'
    const [resultados, setResultados] = useState(null); // { tipo, items }

    const visibles = lista.ordenes.filter((o) => contiene(textoBusqueda(o), texto));
    const todasSeleccionadas = visibles.length > 0 && visibles.every((o) => seleccionadas.has(idDe(o)));

    function alternar(id) {
        setSeleccionadas((prev) => {
            const next = new Set(prev);
            if (next.has(id)) next.delete(id);
            else next.add(id);
            return next;
        });
    }

    function alternarTodas() {
        setSeleccionadas(todasSeleccionadas ? new Set() : new Set(visibles.map(idDe)));
    }

    async function confirmarAprobar() {
        const ordenes = lista.ordenes;
        try {
            const arrOc = await aprobar([...seleccionadas]);
            setResultados({ tipo: 'aprobacion', items: enriquecer(arrOc, ordenes) });
            setSeleccionadas(new Set());
        } catch (error) {
            toast.error(error.message);
        }
        setDialogo(null);
    }

    async function confirmarRechazo(motivo) {
        const ordenes = lista.ordenes;
        const [id] = [...seleccionadas];
        try {
            const arrOc = await rechazar({ id, motivo });
            setResultados({ tipo: 'rechazo', items: enriquecer(arrOc, ordenes, { motivo }) });
            setSeleccionadas(new Set());
        } catch (error) {
            toast.error(error.message);
        }
        setDialogo(null);
    }

    return {
        ordenes: visibles,
        total: lista.ordenes.length,
        cargando: lista.cargando,
        error: lista.error,
        recargando: lista.recargando,
        recargar: () => {
            setSeleccionadas(new Set());
            lista.recargar();
        },

        texto,
        setTexto,

        seleccionadas,
        todasSeleccionadas,
        alternar,
        alternarTodas,
        limpiarSeleccion: () => setSeleccionadas(new Set()),

        dialogo,
        pedirAprobar: () => setDialogo('aprobar'),
        pedirRechazo: () => setDialogo('rechazar'),
        cerrarDialogo: () => setDialogo(null),
        confirmarAprobar,
        confirmarRechazo,
        procesando,

        resultados,
        cerrarResultados: () => setResultados(null),
    };
}
