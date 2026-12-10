import { cn } from 'cn';
import { Badge } from '@core/components/badge';
import UsuarioAcciones from './UsuarioAcciones';

// Usuario como tarjeta (móvil): reemplaza la fila de la tabla para no tener scroll horizontal.
export default function UsuarioTarjeta({ usuario, seleccionado, ...acciones }) {
    const grupos = (usuario.groups ?? []).map((g) => g.nombre).join(', ');

    return (
        <div className={cn('flex gap-2 rounded-lg border bg-card p-3 shadow-sm', seleccionado && 'bg-muted')}>
            <div className="min-w-0 flex-1">
                <div className="flex items-center gap-2">
                    <span className="truncate font-medium">{usuario.nombre}</span>
                    {!usuario.activo && <Badge variant="destructive">Bloqueado</Badge>}
                </div>
                <div className="truncate text-xs text-muted-foreground">{usuario.login}</div>
                <div className="mt-2 truncate text-sm text-muted-foreground">{usuario.email}</div>
                {grupos && <div className="mt-1 line-clamp-2 text-sm text-muted-foreground">{grupos}</div>}
            </div>
            <UsuarioAcciones usuario={usuario} {...acciones} />
        </div>
    );
}
