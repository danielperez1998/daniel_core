import { Spinner } from '@core/components/spinner';
import { useHome } from './useHome';
import SistemaCard from './SistemaCard';

// Selector de sistemas después del login. Va dentro de MainLayout: el menú lateral trae usuario, tema y cierre de sesión.
export default function Home() {
    const h = useHome();

    return (
        <>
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
        </>
    );
}
