import { LogOut } from 'lucide-react';
import { Button } from '@core/components/button';
import { Label } from '@core/components/label';
import { Spinner } from '@core/components/spinner';
import { Switch } from '@core/components/switch';
import { useSession } from '@core/context/SessionContext';
import { useHome } from './useHome';
import SistemaCard from './SistemaCard';

// Selector de sistemas después del login. Va fuera de MainLayout: no es una sección del Core.
export default function Home() {
    const { usuario } = useSession();
    const h = useHome();

    return (
        <div className="flex min-h-screen flex-col">
            <header className="sticky top-0 z-10 flex flex-wrap items-center justify-between gap-3 border-b bg-card px-4 py-3">
                <div className="flex items-center gap-3">
                    <div className="flex size-10 shrink-0 items-center justify-center rounded-full bg-primary font-medium text-primary-foreground">
                        {usuario?.nombre?.charAt(0).toUpperCase()}
                    </div>
                    <div className="min-w-0 leading-tight">
                        <div className="truncate font-medium">{usuario?.nombre}</div>
                        <div className="truncate text-sm text-muted-foreground">{usuario?.email}</div>
                    </div>
                    <Button variant="destructive" className="ml-2" disabled={h.saliendo} onClick={h.salir}>
                        {h.saliendo ? <Spinner /> : <LogOut />}
                        Salir
                    </Button>
                </div>
                <Label className="font-normal">
                    <Switch checked={h.oscuro} onCheckedChange={h.cambiarTema} />
                    Modo oscuro
                </Label>
            </header>

            <main className="flex-1 p-4 sm:p-8">
                <div className="mb-6">
                    <h2 className="text-2xl font-semibold">Sistemas</h2>
                    <p className="text-muted-foreground">Seleccione el sistema al que desea ingresar.</p>
                </div>

                {h.cargando && (
                    <div className="flex items-center gap-2 text-muted-foreground">
                        <Spinner /> Cargando sistemas...
                    </div>
                )}

                {h.error && <p className="text-sm text-destructive">{h.error}</p>}

                {!h.cargando && !h.error && h.sistemas.length === 0 && (
                    <p className="text-lg text-muted-foreground">No tienes permisos sobre ningún sistema</p>
                )}

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                    {h.sistemas.map((s) => (
                        <SistemaCard key={s.id} sistema={s} abriendo={h.abriendo === s.id} onAbrir={h.abrir} />
                    ))}
                </div>
            </main>
        </div>
    );
}
