import { Building2, RefreshCw, Search, UserPlus, X } from 'lucide-react';
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from '@core/components/alert-dialog';
import { Badge } from '@core/components/badge';
import { Button } from '@core/components/button';
import {
    Combobox,
    ComboboxContent,
    ComboboxEmpty,
    ComboboxInput,
    ComboboxItem,
    ComboboxList,
    ComboboxTrigger,
} from '@core/components/combobox';
import { Input } from '@core/components/input';
import { Spinner } from '@core/components/spinner';
import { Table, TableBody, TableHead, TableHeader, TableRow } from '@core/components/table';
import { useUsuarios } from './useUsuarios';
import UsuarioFila from './UsuarioFila';
import UsuarioTarjeta from './UsuarioTarjeta';
import EditarUsuarioDialog from './EditarUsuarioDialog';
import CrearUsuarioDialog from './CrearUsuarioDialog';

// Mantenedor de usuarios del Core: lista con buscador y filtro por grupo, edición de grupos y permisos,
// bloqueo y alta desde Maestros. En móvil la tabla pasa a tarjetas.
export default function Usuarios() {
    const u = useUsuarios();
    const grupoFiltro = u.grupos.find((g) => String(g.id) === u.grupoId) ?? null;
    const bloquear = u.confirmar?.tipo === 'bloquear';

    const acciones = {
        onEditar: u.editar,
        onBloquear: (x) => u.pedirConfirmacion('bloquear', x),
        onDesbloquear: (x) => u.pedirConfirmacion('desbloquear', x),
    };
    const seleccionado = (usuario) => u.editandoId === usuario.id || u.confirmar?.usuario.id === usuario.id;

    return (
        <div className="mx-auto flex max-w-6xl flex-col gap-6">
            {/* Encabezado de página: título a la izquierda, acción principal a la derecha */}
            <div className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">Usuarios</h1>
                    <p className="text-sm text-muted-foreground">Administra los grupos, permisos y el acceso de cada usuario.</p>
                </div>
                <Button onClick={u.crear} className="self-start sm:self-auto">
                    <UserPlus />
                    Crear usuario
                </Button>
            </div>

            <div className="flex flex-col gap-3">
                {/* Barra de herramientas: buscador, filtros y limpiar a la izquierda; recargar a la derecha */}
                {/* En móvil el buscador ocupa su fila y los filtros pasan debajo */}
                <div className="flex flex-wrap items-center gap-2">
                    <div className="relative w-full sm:w-72">
                        <Search className="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground" />
                        <Input
                            type="search"
                            className="pl-8"
                            placeholder="Buscar usuarios..."
                            value={u.texto}
                            onChange={(e) => u.setTexto(e.target.value)}
                        />
                    </div>
                    <Combobox
                        items={u.grupos}
                        value={grupoFiltro}
                        onValueChange={(g) => u.setGrupoId(g ? String(g.id) : null)}
                        itemToStringLabel={(g) => g.nombre}
                        isItemEqualToValue={(a, b) => a.id === b.id}
                    >
                        <ComboboxTrigger render={<Button variant="outline" className="border-dashed" />}>
                            <Building2 />
                            Grupo
                            {grupoFiltro && (
                                <Badge variant="secondary" className="max-w-32 truncate">
                                    {grupoFiltro.nombre}
                                </Badge>
                            )}
                        </ComboboxTrigger>
                        <ComboboxContent className="w-72">
                            <ComboboxInput showTrigger={false} placeholder="Buscar grupo" />
                            <ComboboxEmpty>Sin grupos que coincidan</ComboboxEmpty>
                            <ComboboxList>
                                {(g) => (
                                    <ComboboxItem key={g.id} value={g}>
                                        <div className="flex min-w-0 flex-col">
                                            <span className="truncate">{g.nombre}</span>
                                            <span className="text-xs text-muted-foreground">{g.nombre_origin}</span>
                                        </div>
                                    </ComboboxItem>
                                )}
                            </ComboboxList>
                        </ComboboxContent>
                    </Combobox>
                    {u.hayFiltro && (
                        <Button variant="ghost" onClick={u.quitarFiltro}>
                            Limpiar
                            <X />
                        </Button>
                    )}
                    <Button variant="outline" size="icon" className="ml-auto" disabled={u.recargando} onClick={u.recargar}>
                        <RefreshCw className={u.recargando ? 'animate-spin' : ''} />
                        <span className="sr-only">Recargar</span>
                    </Button>
                </div>

                {u.error && <p className="text-sm text-destructive">{u.error}</p>}

                {/* Tabla en pantallas medianas y grandes */}
                <div className="hidden rounded-lg border bg-card md:block">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Usuario</TableHead>
                                <TableHead>Correo</TableHead>
                                <TableHead>Grupos</TableHead>
                                <TableHead className="w-12">
                                    <span className="sr-only">Acciones</span>
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {u.usuarios.map((usuario) => (
                                <UsuarioFila key={usuario.id} usuario={usuario} seleccionado={seleccionado(usuario)} {...acciones} />
                            ))}
                        </TableBody>
                    </Table>
                    <EstadoLista cargando={u.cargando} vacia={u.usuarios.length === 0} />
                </div>

                {/* Tarjetas en móvil */}
                <div className="flex flex-col gap-2 md:hidden">
                    {u.usuarios.map((usuario) => (
                        <UsuarioTarjeta key={usuario.id} usuario={usuario} seleccionado={seleccionado(usuario)} {...acciones} />
                    ))}
                    <EstadoLista cargando={u.cargando} vacia={u.usuarios.length === 0} />
                </div>

                {!u.cargando && (
                    <div className="text-sm text-muted-foreground">
                        {u.usuarios.length} de {u.total} usuarios
                    </div>
                )}
            </div>

            <AlertDialog open={u.confirmar !== null} onOpenChange={(abierto) => !abierto && u.cancelarConfirmacion()}>
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>{bloquear ? 'Bloquear usuario' : 'Desbloquear usuario'}</AlertDialogTitle>
                        <AlertDialogDescription>
                            ¿Está seguro de {bloquear ? 'bloquear' : 'desbloquear'} a {u.confirmar?.usuario.nombre}?
                        </AlertDialogDescription>
                    </AlertDialogHeader>
                    <AlertDialogFooter>
                        <AlertDialogCancel disabled={u.cambiandoEstado}>Cancelar</AlertDialogCancel>
                        <AlertDialogAction
                            variant={bloquear ? 'destructive' : 'default'}
                            disabled={u.cambiandoEstado}
                            onClick={u.confirmarCambio}
                        >
                            {u.cambiandoEstado && <Spinner />}
                            {bloquear ? 'Bloquear' : 'Desbloquear'}
                        </AlertDialogAction>
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>

            <EditarUsuarioDialog
                usuarioId={u.editandoId}
                grupos={u.grupos}
                onCerrar={u.cerrarEdicion}
                onGuardado={u.usuarioActualizado}
            />

            <CrearUsuarioDialog abierto={u.creando} onCerrar={u.cerrarCreacion} onCreado={u.usuarioCreado} />
        </div>
    );
}

// Cargando o sin resultados, debajo de la tabla o de las tarjetas.
function EstadoLista({ cargando, vacia }) {
    if (cargando) {
        return (
            <div className="flex justify-center p-6">
                <Spinner className="size-6" />
            </div>
        );
    }
    if (vacia) {
        return <p className="p-6 text-center text-sm text-muted-foreground">Sin usuarios que coincidan</p>;
    }
    return null;
}
