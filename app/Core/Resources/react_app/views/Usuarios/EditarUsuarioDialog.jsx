import { Button } from '@core/components/button';
import { Dialog, DialogBody, DialogClose, DialogContent, DialogFooter, DialogHeader, DialogTitle } from '@core/components/dialog';
import { Spinner } from '@core/components/spinner';
import { useEditarUsuario } from './useEditarUsuario';
import FichaUsuario from './FichaUsuario';
import GruposChecklist from './GruposChecklist';
import PermisosAccordion from './PermisosAccordion';

// Diálogo para editar grupos y permisos de un usuario. Abierto mientras usuarioId no sea null.
export default function EditarUsuarioDialog({ usuarioId, grupos, onCerrar, onGuardado }) {
    const e = useEditarUsuario(usuarioId, onGuardado);
    const u = e.usuario;

    return (
        <Dialog open={usuarioId !== null} onOpenChange={(abierto) => !abierto && onCerrar()}>
            <DialogContent className="flex max-h-[90vh] flex-col sm:max-w-3xl max-sm:top-0 max-sm:left-0 max-sm:h-dvh max-sm:max-h-none max-sm:max-w-none max-sm:translate-x-0 max-sm:translate-y-0 max-sm:rounded-none">
                <DialogHeader>
                    <DialogTitle>Editar usuario</DialogTitle>
                </DialogHeader>

                <DialogBody className="flex-1 gap-6 overflow-y-auto">
                    {e.cargando && (
                        <div className="flex min-h-64 flex-col items-center justify-center gap-3 text-muted-foreground">
                            <Spinner className="size-6" />
                            Cargando usuario...
                        </div>
                    )}
                    {e.error && <p className="text-destructive">{e.error}</p>}

                    {u && !e.cargando && (
                        <>
                            <FichaUsuario
                                titulo="Usuario"
                                filas={[
                                    { etiqueta: 'Origen', valor: u.origin?.nombre },
                                    { etiqueta: 'Login', valor: u.login },
                                    { etiqueta: 'Nombre', valor: u.nombre, destacado: true },
                                    { etiqueta: 'Email', valor: u.email, destacado: true },
                                    { etiqueta: 'Grupos', valor: u.groups.map((g) => g.nombre).join(', ') },
                                ]}
                            />

                            <section className="flex flex-col gap-2">
                                <h3 className="font-semibold">Grupos</h3>
                                <GruposChecklist grupos={grupos} marcados={e.gruposMarcados} onAlternar={e.alternarGrupo} />
                            </section>

                            <section className="flex flex-col gap-2">
                                <h3 className="font-semibold">Permisos</h3>
                                <PermisosAccordion acciones={e.acciones} marcados={e.accionesMarcadas} onAlternar={e.alternarAccion} />
                            </section>
                        </>
                    )}
                </DialogBody>

                <DialogFooter>
                    <DialogClose render={<Button variant="outline" />}>Cerrar</DialogClose>
                    <Button disabled={!u || !e.hayCambios || e.guardando} onClick={e.guardarCambios}>
                        {e.guardando && <Spinner />}
                        Guardar cambios
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
