import { useParams } from 'react-router';
import { ArrowLeft, Building2, Calculator, Check, CircleCheck, CircleX, FileX, Info, MessageSquareText, ShoppingCart, Store, X } from 'lucide-react';
import { Badge } from '@ordenes/components/badge';
import { Button } from '@ordenes/components/button';
import { Card, CardContent, CardHeader, CardTitle } from '@ordenes/components/card';
import { Spinner } from '@ordenes/components/spinner';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@ordenes/components/table';
import AprobarDialog from '@ordenes/components/AprobarDialog';
import CriticidadBadge from '@ordenes/components/CriticidadBadge';
import RechazarDialog from '@ordenes/components/RechazarDialog';
import ResultadosDialog from '@ordenes/components/ResultadosDialog';
import { formatMonto, formatRut, parseCantidad, parseMonto } from '@ordenes/utils/format';
import { useOrdenDetalle } from './useOrdenDetalle';

// Detalle de una orden de compra: proveedor, comprador, condiciones, líneas y totales, con aprobar y rechazar.
export default function OrdenDetalle() {
    const { idOc } = useParams();
    const d = useOrdenDetalle(idOc);

    const btnVolver = (
        <Button variant="outline" onClick={d.volver}>
            <ArrowLeft />
            Volver
        </Button>
    );

    if (d.cargando) {
        return (
            <div className="flex justify-center p-10">
                <Spinner className="size-6" />
            </div>
        );
    }

    if (!d.cabecera) {
        return (
            <div className="mx-auto flex max-w-md flex-col items-center gap-3 py-10 text-center">
                <FileX className="size-10 text-muted-foreground" />
                <h1 className="text-lg font-semibold">Orden de compra no disponible</h1>
                {d.error && <p className="text-sm text-muted-foreground">{d.error}</p>}
                {btnVolver}
            </div>
        );
    }

    const { cabecera, orden, moneda, totales } = d;
    const destinatarios = Array.isArray(cabecera.destinatario) ? cabecera.destinatario : [];

    return (
        <div className="mx-auto flex max-w-6xl flex-col gap-6">
            {/* Encabezado: volver, folio y estado a la izquierda; aprobar y rechazar a la derecha */}
            <div className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div className="flex items-center gap-3">
                    <Button variant="outline" size="icon" onClick={d.volver}>
                        <ArrowLeft />
                        <span className="sr-only">Volver</span>
                    </Button>
                    <div>
                        <p className="text-sm text-muted-foreground">Orden de compra</p>
                        <div className="flex items-center gap-2">
                            <h1 className="text-2xl font-semibold tracking-tight">N° {cabecera.nrofolio_ordencompra}</h1>
                            {cabecera.EstadoOC && <Badge variant="secondary">{cabecera.EstadoOC}</Badge>}
                        </div>
                    </div>
                </div>
                {!d.decision && (
                    <div className="flex gap-2">
                        <Button variant="destructive" onClick={d.pedirRechazo}>
                            <X />
                            Rechazar
                        </Button>
                        <Button onClick={d.pedirAprobar}>
                            <Check />
                            Aprobar
                        </Button>
                    </div>
                )}
            </div>

            {d.decision && (
                <div
                    className={
                        d.decision === 'aprobada'
                            ? 'flex items-center gap-2 rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-300'
                            : 'flex items-center gap-2 rounded-lg border border-destructive/30 bg-destructive/10 p-3 text-sm text-destructive'
                    }
                >
                    {d.decision === 'aprobada' ? <CircleCheck className="size-4" /> : <CircleX className="size-4" />}
                    Orden {d.decision}
                </div>
            )}

            <div className="grid gap-4 lg:grid-cols-2">
                <Seccion titulo="Proveedor" icono={Store}>
                    <Dato etiqueta="Nombre">{cabecera.nombre_proveedor}</Dato>
                    <Dato etiqueta="RUT">{formatRut(cabecera.rut_proveedor)}</Dato>
                    <Dato etiqueta="Dirección">{cabecera.direccion}</Dato>
                </Seccion>
                <Seccion titulo="Comprador" icono={Building2}>
                    <Dato etiqueta="Empresa">{cabecera.nombre_empresa}</Dato>
                    <Dato etiqueta="Planta">{orden?.nombre_planta?.trim()}</Dato>
                    <Dato etiqueta="Usuario">{cabecera.nombre_usuario}</Dato>
                    <Dato etiqueta="Dest(s)">
                        {destinatarios.length > 0 && destinatarios.map((x) => <div key={x}>{x}</div>)}
                    </Dato>
                </Seccion>

                <Seccion titulo="Condiciones" icono={Info} className="lg:col-span-2">
                    <div className="grid gap-x-6 md:grid-cols-2">
                        <div>
                            <Dato etiqueta="Prioridad">{orden?.nombre_prioridad}</Dato>
                            <Dato etiqueta="Fecha entrega">{cabecera.fecha_entrega}</Dato>
                            <Dato etiqueta="Criticidad">
                                {orden?.nombre_criticidad && <CriticidadBadge criticidad={orden.nombre_criticidad} />}
                            </Dato>
                            <Dato etiqueta="Tipo despacho">{cabecera.nombre_tipodespacho}</Dato>
                        </div>
                        <div>
                            <Dato etiqueta="Condición de pago">{cabecera.nombre_condicionpago}</Dato>
                            <Dato etiqueta="Plazo de pago">{cabecera.nombre_plazopago}</Dato>
                            <Dato etiqueta="Moneda">{cabecera.nombre_moneda}</Dato>
                            <Dato etiqueta="Tasa de cambio">{cabecera.tasa_cambio}</Dato>
                        </div>
                    </div>
                </Seccion>

                {cabecera.comentario && (
                    <Seccion titulo="Comentario" icono={MessageSquareText} className="lg:col-span-2">
                        <p className="text-sm whitespace-pre-line">{cabecera.comentario}</p>
                    </Seccion>
                )}

                <Seccion titulo="Detalle" icono={ShoppingCart} className="lg:col-span-2" contenidoClassName="px-0">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead className="pl-4">Código</TableHead>
                                <TableHead>Artículo</TableHead>
                                <TableHead>Cuenta</TableHead>
                                <TableHead className="text-right">Cantidad</TableHead>
                                <TableHead className="text-right">Valor</TableHead>
                                <TableHead className="pr-4 text-right">Dscto.</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {d.detalle.map((item, index) => (
                                <TableRow key={index}>
                                    <TableCell className="pl-4 whitespace-nowrap">{item.codigo_articulo}</TableCell>
                                    <TableCell>{item.nombre_articulo}</TableCell>
                                    <TableCell className="text-muted-foreground">{item.nombre_cuenta}</TableCell>
                                    <TableCell className="text-right whitespace-nowrap">
                                        {parseCantidad(item.cantidad_ordencompra)} {item.nemotecnico}
                                    </TableCell>
                                    <TableCell className="text-right whitespace-nowrap">
                                        {moneda} {item.valor ?? '0'}
                                    </TableCell>
                                    <TableCell className="pr-4 text-right whitespace-nowrap">
                                        {parseMonto(item.descuento) > 0 ? `-${item.descuento}%` : ''}
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                    {d.detalle.length === 0 && <p className="p-6 text-center text-sm text-muted-foreground">Sin productos</p>}
                </Seccion>

                <Seccion titulo="Totales" icono={Calculator} className="lg:col-start-2">
                    <div className="flex flex-col gap-1 text-sm">
                        <div className="flex justify-between">
                            <span className="font-medium text-muted-foreground">Neto</span>
                            <span>
                                {moneda} {formatMonto(totales.totalNeto)}
                            </span>
                        </div>
                        <div className="flex justify-between">
                            <span className="font-medium text-muted-foreground">IVA</span>
                            <span>
                                {moneda} {formatMonto(totales.totalIva)}
                            </span>
                        </div>
                        <div className="mt-1 flex justify-between border-t pt-2 text-lg font-semibold">
                            <span>Total</span>
                            <span>
                                {moneda} {formatMonto(totales.totalOc)}
                            </span>
                        </div>
                    </div>
                </Seccion>
            </div>

            <AprobarDialog
                abierto={d.dialogo === 'aprobar'}
                cantidad={1}
                procesando={d.procesando}
                onCancelar={d.cerrarDialogo}
                onConfirmar={d.confirmarAprobar}
            />
            <RechazarDialog
                abierto={d.dialogo === 'rechazar'}
                procesando={d.procesando}
                onCancelar={d.cerrarDialogo}
                onConfirmar={d.confirmarRechazo}
            />
            <ResultadosDialog resultados={d.resultados} onCerrar={d.cerrarResultados} />
        </div>
    );
}

// Tarjeta de una sección del detalle con título e ícono.
function Seccion({ titulo, icono: Icono, className, contenidoClassName, children }) {
    return (
        <Card className={className}>
            <CardHeader>
                <CardTitle className="flex items-center gap-2 text-base">
                    <Icono className="size-4 text-muted-foreground" />
                    {titulo}
                </CardTitle>
            </CardHeader>
            <CardContent className={contenidoClassName}>{children}</CardContent>
        </Card>
    );
}

// Etiqueta y valor en una fila; sin valor muestra un guion.
function Dato({ etiqueta, children }) {
    return (
        <div className="grid grid-cols-[9rem_1fr] gap-2 py-1 text-sm">
            <span className="font-medium text-muted-foreground">{etiqueta}</span>
            <div className="min-w-0 break-words">{children || '-'}</div>
        </div>
    );
}
