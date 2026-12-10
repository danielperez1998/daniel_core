import { useEffect, useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { toast } from 'sonner';
import { getDataUserEdit, updateUserEdit } from '@core/services/usuariosService';
import { useAcciones } from '@core/hooks/useAcciones';

// Diferencias entre lo que tenía el usuario y lo marcado: [{ id, action: 'add' | 'remove' }].
// El endpoint solo recibe los cambios.
function diferencias(originales, marcados) {
    const agregar = [...marcados].filter((id) => !originales.has(id)).map((id) => ({ id, action: 'add' }));
    const quitar = [...originales].filter((id) => !marcados.has(id)).map((id) => ({ id, action: 'remove' }));
    return [...agregar, ...quitar];
}

function ids(lista) {
    return new Set((lista ?? []).map((x) => x.id));
}

// Alterna un id dentro de un Set guardado en el estado.
function alternar(setter, id) {
    setter((actual) => {
        const nuevo = new Set(actual);
        if (nuevo.has(id)) nuevo.delete(id);
        else nuevo.add(id);
        return nuevo;
    });
}

// Estado del diálogo de edición: carga el usuario cada vez que se abre, marca grupos y permisos
// y guarda solo las diferencias. onGuardado recibe el usuario actualizado para corregir la lista.
export function useEditarUsuario(usuarioId, onGuardado) {
    const queryClient = useQueryClient();
    const { acciones, cargando: cargandoAcciones } = useAcciones();
    const [accionesMarcadas, setAccionesMarcadas] = useState(new Set());
    const [gruposMarcados, setGruposMarcados] = useState(new Set());

    const consulta = useQuery({
        queryKey: ['usuario', usuarioId],
        queryFn: async () => (await getDataUserEdit(usuarioId)).data,
        enabled: usuarioId !== null,
        staleTime: 0,
    });

    const usuario = consulta.data ?? null;

    // Al llegar el usuario (al abrir o tras guardar) las marcas parten de lo que tiene.
    useEffect(() => {
        if (!usuario) return;
        setAccionesMarcadas(ids(usuario.actions));
        setGruposMarcados(ids(usuario.groups));
    }, [usuario]);

    const cambiosAcciones = usuario ? diferencias(ids(usuario.actions), accionesMarcadas) : [];
    const cambiosGrupos = usuario ? diferencias(ids(usuario.groups), gruposMarcados) : [];
    const hayCambios = cambiosAcciones.length > 0 || cambiosGrupos.length > 0;

    const guardar = useMutation({
        mutationFn: () => updateUserEdit(usuarioId, cambiosAcciones, cambiosGrupos),
        onSuccess: (respuesta) => {
            const actualizado = respuesta.data.usuario;
            if (actualizado) {
                queryClient.setQueryData(['usuario', usuarioId], actualizado);
                onGuardado(actualizado);
            }
            toast.success('Los cambios se guardaron correctamente.');
        },
        onError: (error) => toast.error(error.message),
    });

    function guardarCambios() {
        if (!hayCambios) {
            toast.error('No ha realizado ningún cambio');
            return;
        }
        guardar.mutate();
    }

    return {
        usuario,
        cargando: consulta.isPending || cargandoAcciones,
        error: consulta.error?.message ?? null,
        acciones,
        accionesMarcadas,
        alternarAccion: (id) => alternar(setAccionesMarcadas, id),
        gruposMarcados,
        alternarGrupo: (id) => alternar(setGruposMarcados, id),
        hayCambios,
        guardarCambios,
        guardando: guardar.isPending,
    };
}
