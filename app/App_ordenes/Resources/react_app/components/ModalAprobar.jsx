import Modal from './Modal';

export default function ModalAprobar({ show, cantidad, onCancel, onConfirm }) {
    return (
        <Modal
            show={show}
            title="Aprobar orden"
            onClose={onCancel}
            footer={
                <>
                    <button type="button" className="btn btn-secondary" onClick={onCancel}>Cancelar</button>
                    <button type="button" className="btn btn-success" onClick={onConfirm}>
                        <i className="bi bi-check-lg me-1"></i>Aprobar
                    </button>
                </>
            }
        >
            {cantidad > 1
                ? `¿Desea aprobar las ${cantidad} órdenes de compra seleccionadas?`
                : '¿Desea aprobar la orden de compra?'}
        </Modal>
    );
}
