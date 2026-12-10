import { Checkbox } from '@ordenes/components/checkbox';
import { TableCell, TableRow } from '@ordenes/components/table';
import CriticidadBadge from '@ordenes/components/CriticidadBadge';
import { formatearMonto, formatFecha } from '@ordenes/utils/format';

// Fila de la tabla de órdenes (pantallas medianas y grandes). Clic en la fila abre el detalle; la casilla solo selecciona.
export default function OrdenFila({ orden, seleccionada, onAlternar, onAbrir }) {
    return (
        <TableRow data-state={seleccionada ? 'selected' : undefined} className="cursor-pointer" onClick={onAbrir}>
            <TableCell className="w-10" onClick={(e) => e.stopPropagation()}>
                <Checkbox checked={seleccionada} onCheckedChange={onAlternar} aria-label={`Seleccionar OC ${orden.nrofolio_ordencompra}`} />
            </TableCell>
            <TableCell className="font-medium">{orden.nrofolio_ordencompra}</TableCell>
            <TableCell className="max-w-64">
                <div className="truncate">{orden.nombre_proveedor?.trim()}</div>
            </TableCell>
            <TableCell className="text-muted-foreground">{orden.nombre_planta?.trim()}</TableCell>
            <TableCell className="whitespace-nowrap text-muted-foreground">{formatFecha(orden.fecha_ordencompra)}</TableCell>
            <TableCell>
                <CriticidadBadge criticidad={orden.nombre_criticidad} />
            </TableCell>
            <TableCell className="text-right font-medium whitespace-nowrap">
                {(orden.moneda ?? '').trim()} {formatearMonto(orden.monto)}
            </TableCell>
        </TableRow>
    );
}
