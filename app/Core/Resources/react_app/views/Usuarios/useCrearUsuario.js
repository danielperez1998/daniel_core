import { useState } from 'react';
import { useMutation, useQuery } from '@tanstack/react-query';
import { toast } from 'sonner';
import { getOrigenes } from '@core/services/loginService';
import { agregarUserMaestro, getUserMaestro } from '@core/services/usuariosService';
import { useAcciones } from '@core/hooks/useAcciones';

// Orígenes desde los que se puede crear un usuario. Por ahora solo Maestros (2); local (1) aún no.
const ORIGEN_MAESTROS = '2';

// Estado del diálogo de crear usuario: primero el origen, luego (Maestros) el usuario y sus permisos.
// onCreado recibe el usuario nuevo para agregarlo a la lista.
export function useCrearUsuario(onCreado, onCerrar) {
    const { acciones, cargando: cargandoAcciones } = useAcciones();
    const [paso, setPaso] = useState('origen'); // 'origen' | 'maestro'
    const [origen, setOrigen] = useState(null);
    const [maestroId, setMaestroId] = useState(null);
    const [accionesMarcadas, setAccionesMarcadas] = useState(new Set());

    const consultaOrigenes = useQuery({
        queryKey: ['origenes'],
        queryFn: async () => (await getOrigenes()).data.origenes,
    });

    const consultaMaestros = useQuery({
        queryKey: ['usuariosMaestro'],
        queryFn: async () => (await getUserMaestro()).data,
        enabled: paso === 'maestro',
    });

    const maestros = consultaMaestros.data ?? [];
    const maestro = maestros.find((m) => String(m.idusuario) === maestroId) ?? null;

    const agregar = useMutation({
        mutationFn: () => agregarUserMaestro(maestro.idusuario, [...accionesMarcadas].map((id) => ({ id, action: 'add' }))),
        onSuccess: (respuesta) => {
            if (respuesta.data.newUser) onCreado(respuesta.data.newUser);
            toast.success(respuesta.message);
            cerrar();
        },
        onError: (error) => toast.error(error.message),
    });

    function continuar() {
        if (!origen) {
            toast.error('Seleccione un origen');
            return;
        }
        if (origen !== ORIGEN_MAESTROS) {
            toast.error('Esta función no se encuentra disponible actualmente.');
            return;
        }
        setPaso('maestro');
    }

    function guardar() {
        if (!maestro) {
            toast.error('Debe seleccionar un usuario');
            return;
        }
        agregar.mutate();
    }

    // Al cerrar el diálogo todo vuelve al primer paso.
    function cerrar() {
        setPaso('origen');
        setOrigen(null);
        setMaestroId(null);
        setAccionesMarcadas(new Set());
        onCerrar();
    }

    function alternarAccion(id) {
        setAccionesMarcadas((actual) => {
            const nuevo = new Set(actual);
            if (nuevo.has(id)) nuevo.delete(id);
            else nuevo.add(id);
            return nuevo;
        });
    }

    return {
        paso,
        origenes: (consultaOrigenes.data ?? []).map((o) => ({ value: String(o.id), label: o.nombre })),
        origen,
        setOrigen,
        continuar,

        maestros,
        cargandoMaestros: consultaMaestros.isPending,
        maestroId,
        setMaestroId,
        maestro,

        acciones,
        cargandoAcciones,
        accionesMarcadas,
        alternarAccion,

        guardar,
        guardando: agregar.isPending,
        cerrar,
    };
}
