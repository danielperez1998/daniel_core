// Datos de un usuario en filas etiqueta / valor, para los diálogos de editar y crear.
// En móvil la etiqueta queda arriba del valor. filas: [{ etiqueta, valor, destacado }]
export default function FichaUsuario({ titulo, filas }) {
    return (
        <div className="rounded-lg border bg-card p-4 shadow-sm">
            <h3 className="mb-3 font-medium">{titulo}</h3>
            <dl className="grid grid-cols-1 gap-x-4 gap-y-1 text-sm sm:grid-cols-[8rem_1fr] sm:gap-y-1.5">
                {filas.map((f) => (
                    <div key={f.etiqueta} className="contents">
                        <dt className="mt-1 text-xs font-medium text-muted-foreground sm:mt-0 sm:text-sm">{f.etiqueta}</dt>
                        <dd className={`break-words ${f.destacado ? 'text-primary' : ''}`}>
                            {f.valor || <span className="text-muted-foreground/70">No registrado</span>}
                        </dd>
                    </div>
                ))}
            </dl>
        </div>
    );
}
