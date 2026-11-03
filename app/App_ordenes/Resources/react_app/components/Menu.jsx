import { useState } from 'react';

// mismo menu recursivo que las vistas del Core, la navegacion es completa porque cada ruta es otra vista de laravel
const PREFIJO = '/app-oc';

function navegar(item) {
    window.location.assign(PREFIJO + item.route);
}

function MenuItem({ item }) {
    const [abierto, setAbierto] = useState(true);
    const tieneHijos = item.child && item.child.length > 0;
    const claseFondo = item.current_id ? 'btn-menu-select' : 'btn-menu';

    if (!tieneHijos) {
        return (
            <button
                type="button"
                className={`btn ${claseFondo} w-100 text-start text-white`}
                disabled={!item.permiso}
                onClick={() => navegar(item)}
            >
                {item.label}
            </button>
        );
    }

    return (
        <>
            <div className={`d-flex justify-content-between btn ${claseFondo} align-items-center p-0`}>
                <button
                    type="button"
                    className="w-100 text-start border-0 bg-transparent btn text-white"
                    disabled={!item.permiso}
                    onClick={() => navegar(item)}
                >
                    {item.label}
                </button>
                <button
                    type="button"
                    className={`me-2 btnExpand border-0 bg-transparent btn text-white ${abierto ? '' : 'rotated'}`}
                    onClick={() => setAbierto(!abierto)}
                >
                    <i className="bi bi-chevron-down"></i>
                </button>
            </div>
            {abierto && (
                <div className="ms-3">
                    <MenuNivel items={item.child} />
                </div>
            )}
        </>
    );
}

function MenuNivel({ items }) {
    return (
        <div>
            {items.map((item) => (
                <MenuItem key={item.action_id} item={item} />
            ))}
        </div>
    );
}

export default function Menu({ items }) {
    return <MenuNivel items={items ?? []} />;
}
