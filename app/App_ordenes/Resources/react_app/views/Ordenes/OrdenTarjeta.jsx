import { cn } from 'cn';
import { Checkbox } from '@ordenes/components/checkbox';
import CriticidadBadge from '@ordenes/components/CriticidadBadge';
import { formatearMonto, formatFecha } from '@ordenes/utils/format';

// Orden como tarjeta (móvil): reemplaza la fila de la tabla para no tener scroll horizontal.
export default function OrdenTarjeta({ orden, seleccionada, onAlternar, onAbrir }) {
    return (
        <div
            role="button"
            tabIndex={0}
            className={cn('flex cursor-pointer gap-3 rounded-lg border bg-card p-3 shadow-sm', seleccionada && 'bg-muted')}
            onClick={onAbrir}
            onKeyDown={(e) => e.key === 'Enter' && onAbrir()}
        >
            <div className="pt-0.5" onClick={(e) => e.stopPropagation()}>
                <Checkbox checked={seleccionada} onCheckedChange={onAlternar} aria-label={`Seleccionar OC ${orden.nrofolio_ordencompra}`} />
            </div>
            <div className="min-w-0 flex-1">
                <div className="flex items-center justify-between gap-2">
                    <span className="font-medium">OC {orden.nrofolio_ordencompra}</span>
                    <span className="text-sm font-medium whitespace-nowrap">
                        {(orden.moneda ?? '').trim()} {formatearMonto(orden.monto)}
                    </span>
                </div>
                <div className="truncate text-sm">{orden.nombre_proveedor?.trim()}</div>
                <div className="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-muted-foreground">
                    <span>{orden.nombre_planta?.trim()}</span>
                    <span>{formatFecha(orden.fecha_ordencompra)}</span>
                    <CriticidadBadge criticidad={orden.nombre_criticidad} />
                </div>
            </div>
        </div>
    );
}
