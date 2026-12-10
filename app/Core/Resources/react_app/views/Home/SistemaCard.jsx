import { ArrowRight, Monitor } from 'lucide-react';
import { cn } from 'cn';
import { Card, CardContent } from '@core/components/card';
import { Spinner } from '@core/components/spinner';

// Tarjeta de un sistema del home. Sin url (no configurado) se muestra deshabilitada.
export default function SistemaCard({ sistema, abriendo, onAbrir }) {
    const Icono = sistema.icono ?? Monitor;
    const disponible = Boolean(sistema.url);

    return (
        <Card
            role="button"
            tabIndex={disponible ? 0 : -1}
            aria-disabled={!disponible}
            onClick={() => onAbrir(sistema)}
            onKeyDown={(e) => {
                if (e.key === 'Enter') onAbrir(sistema);
            }}
            className={cn(
                'h-full transition-[translate,box-shadow] duration-150 outline-none focus-visible:ring-3 focus-visible:ring-ring/50',
                disponible ? 'hover:-translate-y-0.5 hover:shadow-md' : 'cursor-not-allowed opacity-60'
            )}
        >
            <CardContent className="flex h-full flex-col gap-4">
                <div className="flex items-center gap-3">
                    <div className="rounded-md bg-primary/10 p-3 text-primary">
                        <Icono className="size-6" />
                    </div>
                    <div className="min-w-0">
                        <h3 className="font-medium">{sistema.titulo ?? sistema.nombre}</h3>
                        <p className="text-sm text-muted-foreground">{sistema.texto ?? 'Aún no está configurado para su acceso'}</p>
                    </div>
                </div>
                <div className="mt-auto flex items-center justify-between text-sm text-muted-foreground">
                    <span>{disponible ? 'Acceder al sistema' : 'No disponible'}</span>
                    {abriendo ? <Spinner /> : <ArrowRight className="size-4" />}
                </div>
            </CardContent>
        </Card>
    );
}
