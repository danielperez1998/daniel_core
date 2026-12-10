import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from '@ordenes/components/alert-dialog';
import { Spinner } from '@ordenes/components/spinner';

// Confirmación de aprobación (listado y detalle). Queda abierta con spinner mientras se procesa.
export default function AprobarDialog({ abierto, cantidad, procesando, onCancelar, onConfirmar }) {
    return (
        <AlertDialog open={abierto} onOpenChange={(a) => !a && !procesando && onCancelar()}>
            <AlertDialogContent>
                <AlertDialogHeader>
                    <AlertDialogTitle>{cantidad > 1 ? 'Aprobar órdenes' : 'Aprobar orden'}</AlertDialogTitle>
                    <AlertDialogDescription>
                        {cantidad > 1
                            ? `¿Desea aprobar las ${cantidad} órdenes de compra seleccionadas?`
                            : '¿Desea aprobar la orden de compra?'}
                    </AlertDialogDescription>
                </AlertDialogHeader>
                <AlertDialogFooter>
                    <AlertDialogCancel disabled={procesando}>Cancelar</AlertDialogCancel>
                    <AlertDialogAction disabled={procesando} onClick={onConfirmar}>
                        {procesando && <Spinner />}
                        Aprobar
                    </AlertDialogAction>
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>
    );
}
