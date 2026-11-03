import Modal from './Modal';

export default function ModalAviso({ mensaje, onClose }) {
    return (
        <Modal
            show={!!mensaje}
            title="Aviso"
            onClose={onClose}
            footer={
                <button type="button" className="btn btn-primary" onClick={onClose}>Aceptar</button>
            }
        >
            {mensaje}
        </Modal>
    );
}
