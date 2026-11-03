import { useCallback, useEffect, useMemo, useState } from 'react';
import { useNavigate } from 'react-router';

import { getOc, aprobarOcs, rechazarOc } from '../api/ordenes';
import { esUrgente, formatearMonto, formatFecha } from '../lib/format';
import Loading from '../components/Loading';
import ModalAviso from '../components/ModalAviso';
import ModalAprobar from '../components/ModalAprobar';
import ModalRechazo from '../components/ModalRechazo';
import ModalResultados from '../components/ModalResultados';

const idDe = (orden) => String(orden.idordencompra ?? '');

export default function OrdenesPage() {
    const navigate = useNavigate();

    const [ordenes, setOrdenes] = useState([]);
    const [seleccionadas, setSeleccionadas] = useState(() => new Set());
    const [busqueda, setBusqueda] = useState('');
    const [cargando, setCargando] = useState(true);

    const [aviso, setAviso] = useState(null);
    const [modal, setModal] = useState(null); // "aprobar" | "rechazar"
    const [resultados, setResultados] = useState({ tipo: null, items: [] });

    const cargarOrdenes = useCallback(async () => {
        setCargando(true);
        const response = await getOc();
        if (response.success) {
            setOrdenes(Array.isArray(response.data) ? response.data : []);
            setSeleccionadas(new Set());
        } else {
            setAviso(response.message);
        }
        setCargando(false);
    }, []);

    useEffect(() => {
        cargarOrdenes();
    }, [cargarOrdenes]);

    const ordenesFiltradas = useMemo(() => {
        const texto = busqueda.trim().toLowerCase();
        if (!texto) return ordenes;
        return ordenes.filter((o) =>
            [o.nrofolio_ordencompra, o.nombre_proveedor, o.nombre_planta, o.nombre_criticidad]
                .some((v) => String(v ?? '').toLowerCase().includes(texto))
        );
    }, [ordenes, busqueda]);

    const todasSeleccionadas = ordenesFiltradas.length > 0
        && ordenesFiltradas.every((o) => seleccionadas.has(idDe(o)));

    function toggleOrden(id) {
        setSeleccionadas((prev) => {
            const next = new Set(prev);
            if (next.has(id)) next.delete(id); else next.add(id);
            return next;
        });
    }

    function toggleTodas() {
        if (todasSeleccionadas) {
            setSeleccionadas(new Set());
        } else {
            setSeleccionadas(new Set(ordenesFiltradas.map(idDe)));
        }
    }

    // agrega datos del listado a la respuesta del servidor para mostrarlos en el resultado
    function enriquecer(resultadosApi, extra = {}) {
        return resultadosApi.map((r) => {
            const orden = ordenes.find((o) => idDe(o) === String(r.id)) ?? {};
            return {
                ...r,
                folio: orden.nrofolio_ordencompra,
                proveedor: orden.nombre_proveedor?.trim(),
                monto: orden.monto,
                moneda: orden.moneda,
                ...extra,
            };
        });
    }

    function quitarOrdenes(ids) {
        if (ids.length === 0) return;
        setOrdenes((prev) => prev.filter((o) => !ids.includes(idDe(o))));
        setSeleccionadas((prev) => new Set([...prev].filter((id) => !ids.includes(id))));
    }

    async function confirmarAprobar() {
        setModal(null);
        setCargando(true);
        const response = await aprobarOcs([...seleccionadas]);
        setCargando(false);

        if (response.success) {
            const resultadosApi = response.data.arrOc ?? [];
            setResultados({ tipo: 'aprobacion', items: enriquecer(resultadosApi) });
            quitarOrdenes(resultadosApi.filter((r) => r.aprobado === true).map((r) => String(r.id)));
            setSeleccionadas(new Set());
        } else {
            setAviso(response.message);
        }
    }

    async function confirmarRechazo(motivo) {
        if (seleccionadas.size !== 1) return;
        setModal(null);
        setCargando(true);
        const [id] = [...seleccionadas];
        const response = await rechazarOc(id, motivo);
        setCargando(false);

        if (response.success) {
            const resultadosApi = response.data.arrOc ?? [];
            setResultados({ tipo: 'rechazo', items: enriquecer(resultadosApi, { motivo }) });
            quitarOrdenes(resultadosApi.filter((r) => r.rechazado === true).map((r) => String(r.id)));
            setSeleccionadas(new Set());
        } else {
            setAviso(response.message);
        }
    }

    function abrirDetalle(orden) {
        navigate(`/${idDe(orden)}`, { state: { orden } });
    }

    return (
        <div className="container-fluid py-3">
            <div className="card shadow-sm">
                <div className="card-header d-flex flex-wrap gap-2 align-items-center justify-content-between">
                    <h5 className="mb-0">
                        <i className="bi bi-receipt me-2"></i>Órdenes pendientes
                        <span className="badge text-bg-secondary ms-2">{ordenes.length}</span>
                    </h5>
                    <div className="d-flex flex-wrap gap-2 align-items-center">
                        <div className="input-group input-group-sm" style={{ width: 260 }}>
                            <span className="input-group-text"><i className="bi bi-search"></i></span>
                            <input
                                type="text"
                                className="form-control"
                                placeholder="Buscar folio, proveedor, planta..."
                                value={busqueda}
                                onChange={(e) => setBusqueda(e.target.value)}
                            />
                        </div>
                        <button type="button" className="btn btn-sm btn-outline-secondary" onClick={cargarOrdenes} title="Recargar">
                            <i className="bi bi-arrow-clockwise"></i>
                        </button>
                    </div>
                </div>

                {seleccionadas.size > 0 && (
                    <div className="d-flex flex-wrap gap-2 align-items-center px-3 py-2 border-bottom bg-body-tertiary">
                        <span className="me-auto fw-semibold">
                            {seleccionadas.size} seleccionada{seleccionadas.size > 1 ? 's' : ''}
                        </span>
                        <button type="button" className="btn btn-sm btn-secondary" onClick={() => setSeleccionadas(new Set())}>
                            Cancelar
                        </button>
                        <button
                            type="button"
                            className="btn btn-sm btn-danger"
                            disabled={seleccionadas.size !== 1}
                            title={seleccionadas.size !== 1 ? 'Solo se puede rechazar una orden a la vez' : ''}
                            onClick={() => setModal('rechazar')}
                        >
                            <i className="bi bi-x-lg me-1"></i>Rechazar
                        </button>
                        <button type="button" className="btn btn-sm btn-success" onClick={() => setModal('aprobar')}>
                            <i className="bi bi-check-lg me-1"></i>Aprobar
                        </button>
                    </div>
                )}

                <div className="table-responsive">
                    <table className="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th style={{ width: 40 }}>
                                    <input
                                        type="checkbox"
                                        className="form-check-input"
                                        checked={todasSeleccionadas}
                                        disabled={ordenesFiltradas.length === 0}
                                        onChange={toggleTodas}
                                    />
                                </th>
                                <th>Folio</th>
                                <th>Proveedor</th>
                                <th>Planta</th>
                                <th>Fecha</th>
                                <th>Criticidad</th>
                                <th className="text-end">Monto</th>
                            </tr>
                        </thead>
                        <tbody>
                            {ordenesFiltradas.map((orden) => {
                                const id = idDe(orden);
                                const seleccionada = seleccionadas.has(id);
                                return (
                                    <tr
                                        key={id}
                                        className={`fila-oc ${seleccionada ? 'fila-seleccionada' : ''}`}
                                        onClick={() => abrirDetalle(orden)}
                                    >
                                        <td onClick={(e) => e.stopPropagation()}>
                                            <input
                                                type="checkbox"
                                                className="form-check-input"
                                                checked={seleccionada}
                                                onChange={() => toggleOrden(id)}
                                            />
                                        </td>
                                        <td className="fw-semibold">{orden.nrofolio_ordencompra}</td>
                                        <td>{orden.nombre_proveedor?.trim()}</td>
                                        <td>{orden.nombre_planta?.trim()}</td>
                                        <td className="text-nowrap">{formatFecha(orden.fecha_ordencompra)}</td>
                                        <td>
                                            {orden.nombre_criticidad && (
                                                <span className={`badge ${esUrgente(orden.nombre_criticidad) ? 'text-bg-danger' : 'text-bg-warning'}`}>
                                                    {orden.nombre_criticidad}
                                                </span>
                                            )}
                                        </td>
                                        <td className="text-end text-nowrap fw-semibold">
                                            {(orden.moneda ?? '').trim()} {formatearMonto(orden.monto)}
                                        </td>
                                    </tr>
                                );
                            })}
                            {!cargando && ordenesFiltradas.length === 0 && (
                                <tr>
                                    <td colSpan="7" className="text-center text-body-secondary py-4">
                                        {ordenes.length === 0 ? 'No hay órdenes de compra pendientes' : 'Sin resultados para la búsqueda'}
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>
            </div>

            <Loading show={cargando} />
            <ModalAviso mensaje={aviso} onClose={() => setAviso(null)} />
            <ModalAprobar
                show={modal === 'aprobar'}
                cantidad={seleccionadas.size}
                onCancel={() => setModal(null)}
                onConfirm={confirmarAprobar}
            />
            <ModalRechazo
                show={modal === 'rechazar'}
                onCancel={() => setModal(null)}
                onConfirm={confirmarRechazo}
            />
            <ModalResultados
                resultados={resultados.items}
                tipo={resultados.tipo}
                onClose={() => setResultados({ tipo: null, items: [] })}
            />
        </div>
    );
}
