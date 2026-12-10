import { Button } from '@core/components/button';
import {
    Combobox,
    ComboboxContent,
    ComboboxEmpty,
    ComboboxInput,
    ComboboxItem,
    ComboboxList,
} from '@core/components/combobox';
import { Dialog, DialogBody, DialogClose, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@core/components/dialog';
import { Label } from '@core/components/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@core/components/select';
import { Spinner } from '@core/components/spinner';
import { useCrearUsuario } from './useCrearUsuario';
import FichaUsuario from './FichaUsuario';
import PermisosAccordion from './PermisosAccordion';

// Diálogo para crear un usuario: primero el origen y, si es Maestros, el usuario y sus permisos.
export default function CrearUsuarioDialog({ abierto, onCerrar, onCreado }) {
    const c = useCrearUsuario(onCreado, onCerrar);

    return (
        <Dialog open={abierto} onOpenChange={(valor) => !valor && c.cerrar()}>
            {c.paso === 'origen' ? (
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>Crear usuario</DialogTitle>
                        <DialogDescription>Seleccione el origen del usuario.</DialogDescription>
                    </DialogHeader>
                    <DialogBody className="gap-2 py-8">
                        <Label htmlFor="origen-nuevo">Origen</Label>
                        <Select items={c.origenes} value={c.origen} onValueChange={c.setOrigen}>
                            <SelectTrigger id="origen-nuevo" className="w-full">
                                <SelectValue placeholder="Seleccione un origen" />
                            </SelectTrigger>
                            <SelectContent alignItemWithTrigger={false}>
                                {c.origenes.map((o) => (
                                    <SelectItem key={o.value} value={o.value}>
                                        {o.label}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </DialogBody>
                    <DialogFooter>
                        <DialogClose render={<Button variant="outline" />}>Cancelar</DialogClose>
                        <Button onClick={c.continuar}>Continuar</Button>
                    </DialogFooter>
                </DialogContent>
            ) : (
                <DialogContent className="flex max-h-[90vh] flex-col sm:max-w-3xl max-sm:top-0 max-sm:left-0 max-sm:h-dvh max-sm:max-h-none max-sm:max-w-none max-sm:translate-x-0 max-sm:translate-y-0 max-sm:rounded-none">
                    <DialogHeader>
                        <DialogTitle>Crear usuario desde Maestros</DialogTitle>
                        <DialogDescription>
                            Busque y seleccione el usuario que desea incorporar.
                        </DialogDescription>
                    </DialogHeader>

                    <DialogBody className="flex-1 gap-6 overflow-y-auto">
                        <div className="flex flex-col gap-1.5">
                            <Combobox
                                items={c.maestros}
                                value={c.maestro}
                                onValueChange={(m) => c.setMaestroId(m ? String(m.idusuario) : null)}
                                itemToStringLabel={(m) => m.nombre_usuario}
                                isItemEqualToValue={(a, b) => a.idusuario === b.idusuario}
                                disabled={c.cargandoMaestros}
                            >
                                <ComboboxInput
                                    className="max-w-md"
                                    placeholder={c.cargandoMaestros ? 'Cargando usuarios...' : 'Buscar usuario'}
                                    showClear
                                />
                                <ComboboxContent>
                                    <ComboboxEmpty>Sin usuarios que coincidan</ComboboxEmpty>
                                    <ComboboxList>
                                        {(m) => (
                                            <ComboboxItem key={m.idusuario} value={m}>
                                                <div className="flex flex-col">
                                                    <span>{m.nombre_usuario}</span>
                                                    <span className="text-xs text-muted-foreground">{m.nombre_centrocosto}</span>
                                                </div>
                                            </ComboboxItem>
                                        )}
                                    </ComboboxList>
                                </ComboboxContent>
                            </Combobox>
                            <p className="text-xs text-muted-foreground">Sus credenciales provienen de la base de datos Maestros.</p>
                        </div>

                        <FichaUsuario
                            titulo="Datos del usuario"
                            filas={[
                                { etiqueta: 'Login', valor: c.maestro?.login_usuario },
                                { etiqueta: 'Nombre', valor: c.maestro?.nombre_usuario, destacado: true },
                                { etiqueta: 'Email', valor: c.maestro?.mail_usuario, destacado: true },
                                { etiqueta: 'Centro costo', valor: c.maestro?.nombre_centrocosto },
                            ]}
                        />

                        <section className="flex flex-col gap-2">
                            <h3 className="font-semibold">Permisos</h3>
                            {c.cargandoAcciones ? (
                                <div className="flex items-center gap-2 text-muted-foreground">
                                    <Spinner /> Cargando permisos...
                                </div>
                            ) : (
                                <PermisosAccordion acciones={c.acciones} marcados={c.accionesMarcadas} onAlternar={c.alternarAccion} />
                            )}
                        </section>
                    </DialogBody>

                    <DialogFooter>
                        <DialogClose render={<Button variant="outline" />}>Cancelar</DialogClose>
                        <Button disabled={!c.maestro || c.guardando} onClick={c.guardar}>
                            {c.guardando && <Spinner />}
                            Agregar usuario
                        </Button>
                    </DialogFooter>
                </DialogContent>
            )}
        </Dialog>
    );
}
