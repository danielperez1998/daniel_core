import { Accordion, AccordionContent, AccordionItem, AccordionTrigger } from '@core/components/accordion';
import { Checkbox } from '@core/components/checkbox';
import { Label } from '@core/components/label';

// Acciones agrupadas por sistema y, dentro, por rol: [{ sistema, roles: [{ rol, acciones }] }].
function agruparPorSistema(acciones) {
    const ordenadas = [...acciones].sort(
        (a, b) =>
            a.sistema.localeCompare(b.sistema) ||
            a.nombre_rol.localeCompare(b.nombre_rol) ||
            a.nombre.localeCompare(b.nombre)
    );
    const sistemas = [];
    for (const accion of ordenadas) {
        let sistema = sistemas.at(-1);
        if (sistema?.sistema !== accion.sistema) {
            sistema = { sistema: accion.sistema, roles: [] };
            sistemas.push(sistema);
        }
        let rol = sistema.roles.at(-1);
        if (rol?.rol !== accion.nombre_rol) {
            rol = { rol: accion.nombre_rol, acciones: [] };
            sistema.roles.push(rol);
        }
        rol.acciones.push(accion);
    }
    return sistemas;
}

// Árbol de permisos de los diálogos de usuario: sistema > rol > acción con casilla.
export default function PermisosAccordion({ acciones, marcados, onAlternar }) {
    const sistemas = agruparPorSistema(acciones);

    return (
        <Accordion multiple className="rounded-lg border bg-card px-4 shadow-sm">
            {sistemas.map((s) => {
                const total = s.roles.reduce((n, r) => n + r.acciones.filter((a) => marcados.has(a.id)).length, 0);
                return (
                    <AccordionItem key={s.sistema} value={s.sistema}>
                        <AccordionTrigger>
                            <span>
                                {s.sistema}
                                {total > 0 && <span className="ml-2 text-muted-foreground">({total})</span>}
                            </span>
                        </AccordionTrigger>
                        <AccordionContent>
                            <div className="flex flex-col gap-2">
                                {s.roles.map((r) => (
                                    <div key={r.rol} className="rounded-md border bg-muted p-3">
                                        <div className="mb-2 font-semibold">{r.rol}</div>
                                        <div className="flex flex-col gap-2 pl-2">
                                            {r.acciones.map((a) => (
                                                <Label key={a.id} className="font-normal">
                                                    <Checkbox checked={marcados.has(a.id)} onCheckedChange={() => onAlternar(a.id)} />
                                                    {a.nombre}
                                                </Label>
                                            ))}
                                        </div>
                                    </div>
                                ))}
                            </div>
                        </AccordionContent>
                    </AccordionItem>
                );
            })}
        </Accordion>
    );
}
