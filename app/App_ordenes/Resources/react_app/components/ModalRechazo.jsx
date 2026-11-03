import { useEffect, useState } from 'react';

import Modal from './Modal';

export default function ModalRechazo({ show, onCancel, onConfirm }) {
    const [motivo, setMotivo] = useState('');
    const [error, setError] = useState(false);

    useEffect(() => {
        if (show) {
            setMotivo('');
            setError(false);
        }
    }, [show]);

    function confirmar() {
        const texto = motivo.trim();
        if (!texto) {
            setError(true);
            return;
        }
        onConfirm(texto);
    }

    return (
        <Modal
            show={show}
            title="Rechazar orden"
            onClose={onCancel}
            footer={
                <>
                    <button type="button" className="btn btn-secondary" onClick={onCancel}>Cancelar</button>
                    <button type="button" className="btn btn-danger" onClick={confirmar}>
                        <i className="bi bi-x-lg me-1"></i>Rechazar
                    </button>
                </>
            }
        >
            <label htmlFor="inpMotivoRechazo" className="form-label">Motivo del rechazo</label>
            <textarea
                id="inpMotivoRechazo"
                className={`form-control ${error ? 'is-invalid' : ''}`}
                rows="4"
                value={motivo}
                autoFocus
                onChange={(e) => {
                    setMotivo(e.target.value);
                    setError(false);
                }}
            ></textarea>
            <div className="invalid-feedback">Debe ingresar el motivo del rechazo</div>
        </Modal>
    );
}
