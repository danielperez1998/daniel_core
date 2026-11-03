import Modal from './Modal';
import { formatearMonto } from '../lib/format';

// tipo: "aprobacion" | "rechazo"
export default function ModalResultados({ resultados, tipo, onClose }) {
    const show = resultados.length > 0;

    return (
        <Modal
            show={show}
            title={tipo === 'rechazo' ? 'Resultado del rechazo' : 'Resultados de aprobación'}
            onClose={onClose}
            footer={
                <button type="button" className="btn btn-primary" onClick={onClose}>Cerrar</button>
            }
        >
            <ul className="list-group">
                {resultados.map((r) => {
                    const ok = tipo === 'rechazo' ? r.rechazado : r.aprobado;
                    return (
                        <li key={r.id} className="list-group-item">
                            <div className="d-flex align-items-start gap-2">
                                <i className={`bi fs-5 ${ok ? 'bi-check-circle-fill text-success' : 'bi-x-circle-fill text-danger'}`}></i>
                                <div className="flex-grow-1">
                                    <div className="fw-semibold">OC {r.folio || r.id}</div>
                                    {r.proveedor && <div className="small">{r.proveedor}</div>}
                                    <div className="small text-body-secondary">{r.message}</div>
                                    {r.monto !== undefined && r.monto !== null && r.monto !== '' && (
                                        <div className="small">Monto: {(r.moneda ?? '').trim()} {formatearMonto(r.monto)}</div>
                                    )}
                                    {r.motivo && <div className="small">Motivo: {r.motivo}</div>}
                                </div>
                            </div>
                        </li>
                    );
                })}
            </ul>
        </Modal>
    );
}
