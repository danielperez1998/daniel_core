import { useState } from 'react';
import { ChevronDown, ChevronRight, Search } from 'lucide-react';
import { Checkbox } from '@core/components/checkbox';
import { Input } from '@core/components/input';
import { Label } from '@core/components/label';
import { contiene } from '@core/utils/texto';

// Grupos agrupados por origen y filtrados: si el origen coincide con la búsqueda se muestran todos sus grupos.
function agruparPorOrigen(grupos, busqueda) {
    const ordenados = [...grupos].sort(
        (a, b) => a.nombre_origin.localeCompare(b.nombre_origin) || a.nombre.localeCompare(b.nombre)
    );
    const origenes = [];
    for (const grupo of ordenados) {
        let origen = origenes.at(-1);
        if (origen?.origen !== grupo.nombre_origin) {
            origen = { origen: grupo.nombre_origin, grupos: [] };
            origenes.push(origen);
        }
        origen.grupos.push(grupo);
    }
    return origenes
        .map((o) => ({
            ...o,
            grupos: contiene(o.origen, busqueda) ? o.grupos : o.grupos.filter((g) => contiene(g.nombre, busqueda)),
        }))
        .filter((o) => o.grupos.length > 0);
}

// Casillas de grupos del diálogo de edición, con buscador y bloques por origen que se pliegan.
export default function GruposChecklist({ grupos, marcados, onAlternar }) {
    const [busqueda, setBusqueda] = useState('');
    const [plegados, setPlegados] = useState(new Set()); // orígenes plegados

    const origenes = agruparPorOrigen(grupos, busqueda);

    function alternarPliegue(origen) {
        setPlegados((actual) => {
            const nuevo = new Set(actual);
            if (nuevo.has(origen)) nuevo.delete(origen);
            else nuevo.add(origen);
            return nuevo;
        });
    }

    return (
        <div className="flex flex-col gap-2">
            <div className="relative max-w-sm">
                <Search className="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground" />
                <Input className="pl-8" placeholder="Buscar grupo" value={busqueda} onChange={(e) => setBusqueda(e.target.value)} />
            </div>
            <div className="h-64 overflow-y-auto rounded-lg border bg-card p-3 shadow-sm">
                {origenes.length === 0 && <p className="text-sm text-muted-foreground">Sin grupos que coincidan</p>}
                {origenes.map((o) => {
                    // Con búsqueda los bloques se muestran abiertos para ver lo encontrado.
                    const abierto = busqueda !== '' || !plegados.has(o.origen);
                    return (
                        <div key={o.origen} className="mb-2">
                            <button
                                type="button"
                                className="flex items-center gap-1 text-sm font-semibold"
                                onClick={() => alternarPliegue(o.origen)}
                            >
                                {abierto ? <ChevronDown className="size-4" /> : <ChevronRight className="size-4" />}
                                {o.origen}
                            </button>
                            {abierto && (
                                <div className="mt-2 flex flex-col gap-2 pl-6">
                                    {o.grupos.map((g) => (
                                        <Label key={g.id} className="font-normal">
                                            <Checkbox checked={marcados.has(g.id)} onCheckedChange={() => onAlternar(g.id)} />
                                            {g.nombre}
                                        </Label>
                                    ))}
                                </div>
                            )}
                        </div>
                    );
                })}
            </div>
        </div>
    );
}
