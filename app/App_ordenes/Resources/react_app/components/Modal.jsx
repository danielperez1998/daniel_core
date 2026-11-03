import { useEffect } from 'react';

// modal controlado por react, usa solo las clases de bootstrap
export default function Modal({ show, title, onClose, footer, size = '', children }) {

    useEffect(() => {
        if (!show) return;
        const onKey = (e) => {
            if (e.key === 'Escape') onClose?.();
        };
        document.addEventListener('keydown', onKey);
        return () => document.removeEventListener('keydown', onKey);
    }, [show, onClose]);

    if (!show) return null;

    return (
        <>
            <div className="modal modal-react" tabIndex="-1" role="dialog">
                <div className={`modal-dialog modal-dialog-centered modal-dialog-scrollable ${size}`}>
                    <div className="modal-content">
                        <div className="modal-header">
                            <h1 className="modal-title fs-5">{title}</h1>
                            {onClose && (
                                <button type="button" className="btn-close" aria-label="Close" onClick={onClose}></button>
                            )}
                        </div>
                        <div className="modal-body">
                            {children}
                        </div>
                        {footer && (
                            <div className="modal-footer">
                                {footer}
                            </div>
                        )}
                    </div>
                </div>
            </div>
            <div className="modal-backdrop modal-react-backdrop fade show"></div>
        </>
    );
}
