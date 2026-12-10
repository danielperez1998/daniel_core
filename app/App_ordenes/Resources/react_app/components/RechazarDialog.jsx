import { useState } from 'react';
import { Button } from '@ordenes/components/button';
import { Dialog, DialogBody, DialogContent, DialogFooter, DialogHeader, DialogTitle } from '@ordenes/components/dialog';
import { Label } from '@ordenes/components/label';
import { Spinner } from '@ordenes/components/spinner';
import { Textarea } from '@ordenes/components/textarea';

// Rechazo de una orden con motivo obligatorio (listado y detalle). Queda abierto con spinner mientras se procesa.
export default function RechazarDialog({ abierto, procesando, onCancelar, onConfirmar }) {
    return (
        <Dialog open={abierto} onOpenChange={(a) => !a && !procesando && onCancelar()}>
            <DialogContent showCloseButton={!procesando}>
                {/* El formulario se monta al abrir: el motivo empieza vacío cada vez */}
                {abierto && <FormRechazo procesando={procesando} onCancelar={onCancelar} onConfirmar={onConfirmar} />}
            </DialogContent>
        </Dialog>
    );
}

function FormRechazo({ procesando, onCancelar, onConfirmar }) {
    const [motivo, setMotivo] = useState('');
    const [error, setError] = useState(false);

    function confirmar(e) {
        e.preventDefault();
        const texto = motivo.trim();
        if (!texto) {
            setError(true);
            return;
        }
        onConfirmar(texto);
    }

    return (
        <form onSubmit={confirmar}>
            <DialogHeader>
                <DialogTitle>Rechazar orden</DialogTitle>
            </DialogHeader>
            <DialogBody>
                <div className="flex flex-col gap-2">
                    <Label htmlFor="motivoRechazo">Motivo del rechazo</Label>
                    <Textarea
                        id="motivoRechazo"
                        rows={4}
                        autoFocus
                        value={motivo}
                        disabled={procesando}
                        aria-invalid={error || undefined}
                        onChange={(e) => {
                            setMotivo(e.target.value);
                            setError(false);
                        }}
                    />
                    {error && <p className="text-sm text-destructive">Debe ingresar el motivo del rechazo</p>}
                </div>
            </DialogBody>
            <DialogFooter>
                <Button type="button" variant="outline" disabled={procesando} onClick={onCancelar}>
                    Cancelar
                </Button>
                <Button type="submit" variant="destructive" disabled={procesando}>
                    {procesando && <Spinner />}
                    Rechazar
                </Button>
            </DialogFooter>
        </form>
    );
}
