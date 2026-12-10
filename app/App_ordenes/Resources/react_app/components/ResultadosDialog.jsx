import { CircleCheck, CircleX } from 'lucide-react';
import { Button } from '@ordenes/components/button';
import { Dialog, DialogBody, DialogContent, DialogFooter, DialogHeader, DialogTitle } from '@ordenes/components/dialog';
import { formatearMonto } from '@ordenes/utils/format';

// Resultado por orden de una aprobación o un rechazo (listado y detalle).
// resultados: { tipo: 'aprobacion' | 'rechazo', items: [{ id, aprobado | rechazado, message, folio, proveedor, monto, moneda, motivo }] } o null.
export default function ResultadosDialog({ resultados, onCerrar }) {
    const rechazo = resultados?.tipo === 'rechazo';

    return (
        <Dialog open={resultados !== null} onOpenChange={(a) => !a && onCerrar()}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>{rechazo ? 'Resultado del rechazo' : 'Resultados de aprobación'}</DialogTitle>
                </DialogHeader>
                <DialogBody className="max-h-[60vh] gap-2 overflow-y-auto">
                    {(resultados?.items ?? []).map((r) => {
                        const ok = rechazo ? r.rechazado : r.aprobado;
                        return (
                            <div key={r.id} className="flex gap-3 rounded-lg border bg-card p-3">
                                {ok ? (
                                    <CircleCheck className="size-5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                ) : (
                                    <CircleX className="size-5 shrink-0 text-destructive" />
                                )}
                                <div className="min-w-0 flex-1 text-sm">
                                    <div className="font-medium">OC {r.folio || r.id}</div>
                                    {r.proveedor && <div className="truncate">{r.proveedor}</div>}
                                    <div className="text-muted-foreground">{r.message}</div>
                                    {r.monto !== undefined && r.monto !== null && r.monto !== '' && (
                                        <div>
                                            Monto: {(r.moneda ?? '').trim()} {formatearMonto(r.monto)}
                                        </div>
                                    )}
                                    {r.motivo && <div>Motivo: {r.motivo}</div>}
                                </div>
                            </div>
                        );
                    })}
                </DialogBody>
                <DialogFooter>
                    <Button onClick={onCerrar}>Cerrar</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
