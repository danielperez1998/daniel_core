import { useEffect, useMemo, useState } from 'react';
import { useLocation, useNavigate, useParams } from 'react-router';

import { getOc, getDetalleOc, aprobarOcs, rechazarOc } from '../api/ordenes';
import { esUrgente, formatMonto, formatRut, parseCantidad, parseMonto } from '../lib/format';
import Loading from '../components/Loading';
import ModalAviso from '../components/ModalAviso';
import ModalAprobar from '../components/ModalAprobar';
import ModalRechazo from '../components/ModalRechazo';
import ModalResultados from '../components/ModalResultados';

function InfoRow({ label, children }) {
    return (
        <div className="row mb-1">
            <div className="col-5 col-md-4 txtLabel">{label}</div>
            <div className="col-7 col-md-8">{children || '-'}</div>
        </div>
    );
}

function SectionCard({ title, icon, children, className = '' }) {
    return (
        <div className={`card shadow-sm ${className}`}>
            <div className="card-header">
                <h6 className="mb-0"><i className={`bi ${icon} me-2`}></i>{title}</h6>
            </div>
            <div className="card-body">
                {children}
            </div>
        </div>
    );
}

export default function OrdenDetallePage() {
    const { idOc } = useParams();
    const location = useLocation();
    const navigate = useNavigate();

    // datos del listado (planta, criticidad, prioridad, moneda), si se entra directo por url se buscan de nuevo
    const [orden, setOrden] = useState(location.state?.orden ?? null);
    const [cabecera, setCabecera] = useState(null);
    const [detalle, setDetalle] = useState([]);
    const [cargando, setCargando] = useState(true);
    const [cargaInicial, setCargaInicial] = useState(true);

    const [aviso, setAviso] = useState(null);
    const [modal, setModal] = useState(null); // "aprobar" | "rechazar"
    const [resultados, setResultados] = useState({ tipo: null, items: [] });
    const [accionRealizada, setAccionRealizada] = useState('');

    useEffect(() => {
        let ignore = false;

        async function cargar() {
            setCargando(true);

            const peticiones = [getDetalleOc(idOc)];
            if (!location.state?.orden) {
                peticiones.push(getOc());
            }
            const [respDetalle, respLista] = await Promise.all(peticiones);
            if (ignore) return;

            if (respLista?.success && Array.isArray(respLista.data)) {
                setOrden(respLista.data.find((o) => String(o.idordencompra) === String(idOc)) ?? null);
            }

            if (respDetalle.success) {
                setCabecera(respDetalle.data.cabecera);
                setDetalle(respDetalle.data.detalle ?? []);
            } else {
                setAviso(respDetalle.message);
            }

            setCargando(false);
            setCargaInicial(false);
        }

        cargar();
        return () => {
            ignore = true;
        };
    }, [idOc, location.state]);

    const moneda = (orden?.moneda ?? '').trim();

    const totales = useMemo(() => {
        let totalNeto = 0;
        let totalIva = 0;
        let totalOc = 0;
        for (const item of detalle) {
            totalNeto += parseMonto(item.valor) * parseCantidad(item.cantidad_ordencompra);
            // iva y total vienen repetidos por linea con el total de la oc
            totalIva = parseMonto(item.total_iva);
            totalOc = parseMonto(item.total_final);
        }
        return { totalNeto, totalIva, totalOc };
    }, [detalle]);

    function resultadoBase(r, extra = {}) {
        return {
            ...r,
            folio: cabecera?.nrofolio_ordencompra,
            proveedor: cabecera?.nombre_proveedor?.trim(),
            monto: orden?.monto,
            moneda: orden?.moneda,
            ...extra,
        };
    }

    async function confirmarAprobar() {
        setModal(null);
        setCargando(true);
        const response = await aprobarOcs([idOc]);
        setCargando(false);

        if (response.success) {
            const r = response.data.arrOc?.[0];
            if (r) {
                if (r.aprobado === true) setAccionRealizada('aprobada');
                setResultados({ tipo: 'aprobacion', items: [resultadoBase(r)] });
            }
        } else {
            setAviso(response.message);
        }
    }

    async function confirmarRechazo(motivo) {
        setModal(null);
        setCargando(true);
        const response = await rechazarOc(idOc, motivo);
        setCargando(false);

        if (response.success) {
            const r = response.data.arrOc?.[0];
            if (r) {
                if (r.rechazado === true) setAccionRealizada('rechazada');
                setResultados({ tipo: 'rechazo', items: [resultadoBase(r, { motivo })] });
            }
        } else {
            setAviso(response.message);
        }
    }

    function cerrarResultados() {
        setResultados({ tipo: null, items: [] });
        if (accionRealizada) {
            navigate('/');
        }
    }

    const btnVolver = (
        <button type="button" className="btn btn-outline-secondary btn-sm" onClick={() => navigate('/')}>
            <i className="bi bi-arrow-left me-1"></i>Volver
        </button>
    );

    if (cargaInicial) {
        return <Loading show />;
    }

    if (!cabecera) {
        return (
            <div className="container py-5 text-center">
                <i className="bi bi-file-earmark-x fs-1 text-body-secondary"></i>
                <h5 className="mt-3">Orden de compra no disponible</h5>
                <div className="mt-3">{btnVolver}</div>
                <ModalAviso mensaje={aviso} onClose={() => setAviso(null)} />
            </div>
        );
    }

    const destinatarios = Array.isArray(cabecera.destinatario) ? cabecera.destinatario : [];

    return (
        <div className="container-xl py-3">
            <div className="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-3">
                <div className="d-flex align-items-center gap-3">
                    {btnVolver}
                    <div>
                        <div className="small text-body-secondary">Orden de compra</div>
                        <h4 className="mb-0">N° {cabecera.nrofolio_ordencompra}</h4>
                    </div>
                    {cabecera.EstadoOC && <span className="badge text-bg-secondary">{cabecera.EstadoOC}</span>}
                </div>
                {!accionRealizada && (
                    <div className="d-flex gap-2">
                        <button type="button" className="btn btn-danger" onClick={() => setModal('rechazar')}>
                            <i className="bi bi-x-lg me-1"></i>Rechazar
                        </button>
                        <button type="button" className="btn btn-success" onClick={() => setModal('aprobar')}>
                            <i className="bi bi-check-lg me-1"></i>Aprobar
                        </button>
                    </div>
                )}
            </div>

            {accionRealizada && (
                <div className={`alert ${accionRealizada === 'aprobada' ? 'alert-success' : 'alert-danger'}`}>
                    <i className={`bi ${accionRealizada === 'aprobada' ? 'bi-check-circle' : 'bi-x-circle'} me-2`}></i>
                    Orden {accionRealizada}
                </div>
            )}

            <div className="row g-3">
                <div className="col-lg-6">
                    <SectionCard title="Proveedor" icon="bi-shop" className="h-100">
                        <InfoRow label="Nombre">{cabecera.nombre_proveedor}</InfoRow>
                        <InfoRow label="RUT">{formatRut(cabecera.rut_proveedor)}</InfoRow>
                        <InfoRow label="Dirección">{cabecera.direccion}</InfoRow>
                    </SectionCard>
                </div>
                <div className="col-lg-6">
                    <SectionCard title="Comprador" icon="bi-building" className="h-100">
                        <InfoRow label="Empresa">{cabecera.nombre_empresa}</InfoRow>
                        <InfoRow label="Planta">{orden?.nombre_planta?.trim()}</InfoRow>
                        <InfoRow label="Usuario">{cabecera.nombre_usuario}</InfoRow>
                        <InfoRow label="Dest(s)">
                            {destinatarios.length > 0 && destinatarios.map((d) => <div key={d}>{d}</div>)}
                        </InfoRow>
                    </SectionCard>
                </div>

                <div className="col-12">
                    <SectionCard title="Condiciones" icon="bi-info-circle">
                        <div className="row">
                            <div className="col-md-6">
                                <InfoRow label="Prioridad">{orden?.nombre_prioridad}</InfoRow>
                                <InfoRow label="Fecha entrega">{cabecera.fecha_entrega}</InfoRow>
                                <InfoRow label="Criticidad">
                                    {orden?.nombre_criticidad && (
                                        <span className={`badge ${esUrgente(orden.nombre_criticidad) ? 'text-bg-danger' : 'text-bg-warning'}`}>
                                            {orden.nombre_criticidad}
                                        </span>
                                    )}
                                </InfoRow>
                                <InfoRow label="Tipo despacho">{cabecera.nombre_tipodespacho}</InfoRow>
                            </div>
                            <div className="col-md-6">
                                <InfoRow label="Condición de pago">{cabecera.nombre_condicionpago}</InfoRow>
                                <InfoRow label="Plazo de pago">{cabecera.nombre_plazopago}</InfoRow>
                                <InfoRow label="Moneda">{cabecera.nombre_moneda}</InfoRow>
                                <InfoRow label="Tasa de cambio">{cabecera.tasa_cambio}</InfoRow>
                            </div>
                        </div>
                    </SectionCard>
                </div>

                {cabecera.comentario && (
                    <div className="col-12">
                        <SectionCard title="Comentario" icon="bi-chat-left-text">
                            <div style={{ whiteSpace: 'pre-line' }}>{cabecera.comentario}</div>
                        </SectionCard>
                    </div>
                )}

                <div className="col-12">
                    <div className="card shadow-sm">
                        <div className="card-header">
                            <h6 className="mb-0"><i className="bi bi-cart me-2"></i>Detalle</h6>
                        </div>
                        <div className="table-responsive">
                            <table className="table table-sm align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Código</th>
                                        <th>Artículo</th>
                                        <th>Cuenta</th>
                                        <th className="text-end">Cantidad</th>
                                        <th className="text-end">Valor</th>
                                        <th className="text-end">Dscto.</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {detalle.map((item, index) => (
                                        <tr key={index}>
                                            <td className="text-nowrap">{item.codigo_articulo}</td>
                                            <td>{item.nombre_articulo}</td>
                                            <td>{item.nombre_cuenta}</td>
                                            <td className="text-end text-nowrap">
                                                {parseCantidad(item.cantidad_ordencompra)} {item.nemotecnico}
                                            </td>
                                            <td className="text-end text-nowrap">{moneda} {item.valor ?? '0'}</td>
                                            <td className="text-end text-nowrap">
                                                {parseMonto(item.descuento) > 0 ? `-${item.descuento}%` : ''}
                                            </td>
                                        </tr>
                                    ))}
                                    {detalle.length === 0 && (
                                        <tr>
                                            <td colSpan="6" className="text-center text-body-secondary py-3">Sin productos</td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div className="col-md-6 ms-auto">
                    <SectionCard title="Totales" icon="bi-calculator">
                        <div className="d-flex justify-content-between mb-1">
                            <span className="txtLabel">Neto</span>
                            <span>{moneda} {formatMonto(totales.totalNeto)}</span>
                        </div>
                        <div className="d-flex justify-content-between mb-1">
                            <span className="txtLabel">IVA</span>
                            <span>{moneda} {formatMonto(totales.totalIva)}</span>
                        </div>
                        <div className="d-flex justify-content-between border-top pt-2 fw-bold fs-5">
                            <span>Total</span>
                            <span>{moneda} {formatMonto(totales.totalOc)}</span>
                        </div>
                    </SectionCard>
                </div>
            </div>

            <Loading show={cargando} />
            <ModalAviso mensaje={aviso} onClose={() => setAviso(null)} />
            <ModalAprobar
                show={modal === 'aprobar'}
                cantidad={1}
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
                onClose={cerrarResultados}
            />
        </div>
    );
}
