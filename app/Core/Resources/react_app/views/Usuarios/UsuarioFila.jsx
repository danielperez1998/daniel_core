import { Badge } from '@core/components/badge';
import { TableCell, TableRow } from '@core/components/table';
import UsuarioAcciones from './UsuarioAcciones';

// Fila de la tabla de usuarios (pantallas medianas y grandes).
export default function UsuarioFila({ usuario, seleccionado, ...acciones }) {
    const grupos = (usuario.groups ?? []).map((g) => g.nombre).join(', ');

    return (
        <TableRow data-state={seleccionado ? 'selected' : undefined}>
            <TableCell>
                <div className="flex items-center gap-2">
                    <div className="min-w-0 leading-tight">
                        <div className="truncate font-medium">{usuario.nombre}</div>
                        <div className="truncate text-xs text-muted-foreground">{usuario.login}</div>
                    </div>
                    {!usuario.activo && <Badge variant="destructive">Bloqueado</Badge>}
                </div>
            </TableCell>
            <TableCell className="text-muted-foreground">{usuario.email}</TableCell>
            <TableCell className="max-w-72 text-muted-foreground">
                <div className="truncate" title={grupos}>
                    {grupos || <span className="text-muted-foreground/70">Sin grupos</span>}
                </div>
            </TableCell>
            <TableCell className="w-12 text-right">
                <UsuarioAcciones usuario={usuario} {...acciones} />
            </TableCell>
        </TableRow>
    );
}
