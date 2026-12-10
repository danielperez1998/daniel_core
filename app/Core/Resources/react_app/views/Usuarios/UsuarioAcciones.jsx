import { Lock, LockOpen, MoreHorizontal, Pencil } from 'lucide-react';
import { Button } from '@core/components/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@core/components/dropdown-menu';

// Menú de acciones de un usuario (fila de la tabla y tarjeta móvil): editar y bloquear o desbloquear según el estado.
export default function UsuarioAcciones({ usuario, onEditar, onBloquear, onDesbloquear }) {
    return (
        <DropdownMenu>
            <DropdownMenuTrigger render={<Button variant="ghost" size="icon-sm" />}>
                <MoreHorizontal />
                <span className="sr-only">Acciones de {usuario.nombre}</span>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="min-w-40">
                <DropdownMenuItem onClick={() => onEditar(usuario)}>
                    <Pencil />
                    Editar
                </DropdownMenuItem>
                <DropdownMenuSeparator />
                {usuario.activo ? (
                    <DropdownMenuItem variant="destructive" onClick={() => onBloquear(usuario)}>
                        <Lock />
                        Bloquear
                    </DropdownMenuItem>
                ) : (
                    <DropdownMenuItem onClick={() => onDesbloquear(usuario)}>
                        <LockOpen />
                        Desbloquear
                    </DropdownMenuItem>
                )}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
