import { Receipt } from 'lucide-react';
import { Card, CardContent } from '@gastos/components/card';

// Vista de llegada del módulo mientras no existen las vistas de gastos.
export default function Gastos() {
    return (
        <div className="mx-auto flex max-w-6xl flex-col gap-6">
            <Card>
                <CardContent className="flex flex-col items-center gap-3 py-16 text-center">
                    <div className="flex size-12 items-center justify-center rounded-full bg-muted">
                        <Receipt className="size-6 text-muted-foreground" />
                    </div>
                    <h1 className="text-2xl font-semibold tracking-tight">Gastos</h1>
                    <p className="text-sm text-muted-foreground">Prontamente disponible</p>
                </CardContent>
            </Card>
        </div>
    );
}
