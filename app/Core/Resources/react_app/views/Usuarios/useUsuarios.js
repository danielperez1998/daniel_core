import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { toast } from 'sonner';
import { bloquearUsuario, desbloquearUsuario, getDataUserCrud } from '@core/services/usuariosService';
import { contiene } from '@core/utils/texto';

export const USUARIOS_KEY = ['usuarios'];

// Texto en el que busca el buscador: nombre, email, login y nombres de sus grupos.
function textoBusqueda(usuario) {
    const grupos = (usuario.groups ?? []).map((g) => g.nombre).join(' ');
    return `${usuario.nombre} ${usuario.email} ${usuario.login} ${grupos}`;
}

// Filtro de la tabla: por texto (sin tildes) y, si hay, por un grupo.
function filtrarUsuarios(usuarios, texto, grupoId) {
    return usuarios.filter((u) => {
        if (grupoId && !(u.groups ?? []).some((g) => String(g.id) === grupoId)) return false;
        return contiene(textoBusqueda(u), texto);
    });
}

// Reemplaza un usuario de la lista en la caché, conservando el resto.
function reemplazarUsuario(data, usuario) {
    if (!data) return data;
    return { ...data, usuarios: data.usuarios.map((u) => (u.id === usuario.id ? { ...u, ...usuario } : u)) };
}

// Estado de la vista Usuarios: lista, buscador, bloqueo con confirmación y qué diálogo está abierto.
export function useUsuarios() {
    const queryClient = useQueryClient();
    const [texto, setTexto] = useState('');
    const [grupoId, setGrupoId] = useState(null);
    const [confirmar, setConfirmar] = useState(null); // { tipo: 'bloquear' | 'desbloquear', usuario }
    const [editandoId, setEditandoId] = useState(null);
    const [creando, setCreando] = useState(false);

    const consulta = useQuery({
        queryKey: USUARIOS_KEY,
        queryFn: async () => (await getDataUserCrud()).data,
    });

    const usuarios = consulta.data?.usuarios ?? [];
    const grupos = consulta.data?.groups ?? [];
    const visibles = filtrarUsuarios(usuarios, texto, grupoId);

    const cambiarEstado = useMutation({
        mutationFn: ({ tipo, usuario }) => (tipo === 'bloquear' ? bloquearUsuario(usuario.id) : desbloquearUsuario(usuario.id)),
        onSuccess: (respuesta, { tipo, usuario }) => {
            queryClient.setQueryData(USUARIOS_KEY, (data) => reemplazarUsuario(data, { id: usuario.id, activo: tipo !== 'bloquear' }));
            toast.success(respuesta.message);
            setConfirmar(null);
        },
        onError: (error) => {
            toast.error(error.message);
            setConfirmar(null);
        },
    });

    // El diálogo de edición devuelve el usuario actualizado: se corrige en la lista sin recargarla.
    function usuarioActualizado(usuario) {
        queryClient.setQueryData(USUARIOS_KEY, (data) => reemplazarUsuario(data, usuario));
    }

    // Usuario nuevo de Maestros: va al principio de la lista si no estaba.
    function usuarioCreado(usuario) {
        queryClient.setQueryData(USUARIOS_KEY, (data) => {
            if (!data || data.usuarios.some((u) => u.id === usuario.id)) return data;
            return { ...data, usuarios: [{ groups: [], ...usuario }, ...data.usuarios] };
        });
    }

    return {
        usuarios: visibles,
        total: usuarios.length,
        grupos,
        cargando: consulta.isPending,
        error: consulta.error?.message ?? null,
        recargando: consulta.isFetching && !consulta.isPending,
        recargar: () => consulta.refetch(),

        texto,
        setTexto,
        grupoId,
        setGrupoId,
        hayFiltro: texto !== '' || grupoId !== null,
        quitarFiltro: () => {
            setTexto('');
            setGrupoId(null);
        },

        confirmar,
        pedirConfirmacion: (tipo, usuario) => setConfirmar({ tipo, usuario }),
        cancelarConfirmacion: () => setConfirmar(null),
        confirmarCambio: () => cambiarEstado.mutate(confirmar),
        cambiandoEstado: cambiarEstado.isPending,

        editandoId,
        editar: (usuario) => setEditandoId(usuario.id),
        cerrarEdicion: () => setEditandoId(null),
        usuarioActualizado,

        creando,
        crear: () => setCreando(true),
        cerrarCreacion: () => setCreando(false),
        usuarioCreado,
    };
}
