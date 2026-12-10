import { useNavigate } from 'react-router';
import { Check, RefreshCw, Search, X } from 'lucide-react';
import { Button } from '@ordenes/components/button';
import { Checkbox } from '@ordenes/components/checkbox';
import { Input } from '@ordenes/components/input';
import { Spinner } from '@ordenes/components/spinner';
import { Table, TableBody, TableHead, TableHeader, TableRow } from '@ordenes/components/table';
import { Tooltip, TooltipContent, TooltipTrigger } from '@ordenes/components/tooltip';
import AprobarDialog from '@ordenes/components/AprobarDialog';
import RechazarDialog from '@ordenes/components/RechazarDialog';
import ResultadosDialog from '@ordenes/components/ResultadosDialog';
import { idDe } from '@ordenes/hooks/useOrdenesPendientes';
import { useOrdenes } from './useOrdenes';
import OrdenFila from './OrdenFila';
import OrdenTarjeta from './OrdenTarjeta';

// Órdenes de compra pendientes de aprobación: buscador, selección múltiple para aprobar (varias) o rechazar (una)
// y clic en una orden para ver su detalle. En móvil la tabla pasa a tarjetas.
export default function Ordenes() {
    const o = useOrdenes();
    const navigate = useNavigate();
    const cantidad = o.seleccionadas.size;

    const props = (orden) => ({
        orden,
        seleccionada: o.seleccionadas.has(idDe(orden)),
        onAlternar: () => o.alternar(idDe(orden)),
        onAbrir: () => navigate(`/${idDe(orden)}`),
    });

    return (
        <div className="mx-auto flex max-w-6xl flex-col gap-6">
            <div>
                <h1 className="text-2xl font-semibold tracking-tight">Órdenes pendientes</h1>
                <p className="text-sm text-muted-foreground">Revisa, aprueba o rechaza las órdenes de compra que esperan tu aprobación.</p>
            </div>

            <div className="flex flex-col gap-3">
                {/* Barra de herramientas: buscador a la izquierda; recargar a la derecha */}
                <div className="flex flex-wrap items-center gap-2">
                    <div className="relative w-full sm:w-72">
                        <Search className="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground" />
                        <Input
                            type="search"
                            className="pl-8"
                            placeholder="Buscar folio, proveedor, planta..."
                            value={o.texto}
                            onChange={(e) => o.setTexto(e.target.value)}
                        />
                    </div>
                    <Button variant="outline" size="icon" className="ml-auto" disabled={o.recargando} onClick={o.recargar}>
                        <RefreshCw className={o.recargando ? 'animate-spin' : ''} />
                        <span className="sr-only">Recargar</span>
                    </Button>
                </div>

                {/* Acciones sobre las seleccionadas */}
                {cantidad > 0 && (
                    <div className="flex flex-wrap items-center gap-2 rounded-lg border bg-card px-3 py-2 shadow-sm">
                        <span className="mr-auto text-sm font-medium">
                            {cantidad} seleccionada{cantidad > 1 ? 's' : ''}
                        </span>
                        <Button variant="ghost" onClick={o.limpiarSeleccion}>
                            Cancelar
                        </Button>
                        <Tooltip>
                            {/* span: un botón deshabilitado no dispara el tooltip */}
                            <TooltipTrigger render={<span />}>
                                <Button variant="destructive" disabled={cantidad !== 1} onClick={o.pedirRechazo}>
                                    <X />
                                    Rechazar
                                </Button>
                            </TooltipTrigger>
                            {cantidad !== 1 && <TooltipContent>Solo se puede rechazar una orden a la vez</TooltipContent>}
                        </Tooltip>
                        <Button onClick={o.pedirAprobar}>
                            <Check />
                            Aprobar
                        </Button>
                    </div>
                )}

                {o.error && <p className="text-sm text-destructive">{o.error}</p>}

                {/* Tabla en pantallas medianas y grandes */}
                <div className="hidden rounded-lg border bg-card shadow-sm md:block">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead className="w-10">
                                    <Checkbox
                                        checked={o.todasSeleccionadas}
                                        disabled={o.ordenes.length === 0}
                                        onCheckedChange={o.alternarTodas}
                                        aria-label="Seleccionar todas"
                                    />
                                </TableHead>
                                <TableHead>Folio</TableHead>
                                <TableHead>Proveedor</TableHead>
                                <TableHead>Planta</TableHead>
                                <TableHead>Fecha</TableHead>
                                <TableHead>Criticidad</TableHead>
                                <TableHead className="text-right">Monto</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {o.ordenes.map((orden) => (
                                <OrdenFila key={idDe(orden)} {...props(orden)} />
                            ))}
                        </TableBody>
                    </Table>
                    <EstadoLista cargando={o.cargando} vacia={o.ordenes.length === 0} sinOrdenes={o.total === 0} />
                </div>

                {/* Tarjetas en móvil */}
                <div className="flex flex-col gap-2 md:hidden">
                    {o.ordenes.length > 0 && (
                        <label className="flex items-center gap-2 px-3 text-sm text-muted-foreground">
                            <Checkbox checked={o.todasSeleccionadas} onCheckedChange={o.alternarTodas} />
                            Seleccionar todas
                        </label>
                    )}
                    {o.ordenes.map((orden) => (
                        <OrdenTarjeta key={idDe(orden)} {...props(orden)} />
                    ))}
                    <EstadoLista cargando={o.cargando} vacia={o.ordenes.length === 0} sinOrdenes={o.total === 0} />
                </div>

                {!o.cargando && (
                    <div className="text-sm text-muted-foreground">
                        {o.ordenes.length} de {o.total} órdenes
                    </div>
                )}
            </div>

            <AprobarDialog
                abierto={o.dialogo === 'aprobar'}
                cantidad={cantidad}
                procesando={o.procesando}
                onCancelar={o.cerrarDialogo}
                onConfirmar={o.confirmarAprobar}
            />
            <RechazarDialog
                abierto={o.dialogo === 'rechazar'}
                procesando={o.procesando}
                onCancelar={o.cerrarDialogo}
                onConfirmar={o.confirmarRechazo}
            />
            <ResultadosDialog resultados={o.resultados} onCerrar={o.cerrarResultados} />
        </div>
    );
}

// Cargando o sin resultados, debajo de la tabla o de las tarjetas.
function EstadoLista({ cargando, vacia, sinOrdenes }) {
    if (cargando) {
        return (
            <div className="flex justify-center p-6">
                <Spinner className="size-6" />
            </div>
        );
    }
    if (vacia) {
        return (
            <p className="p-6 text-center text-sm text-muted-foreground">
                {sinOrdenes ? 'No hay órdenes de compra pendientes' : 'Sin órdenes que coincidan'}
            </p>
        );
    }
    return null;
}
