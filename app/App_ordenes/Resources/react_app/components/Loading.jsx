export default function Loading({ show }) {
    if (!show) return null;

    return (
        <div className="capaFondocarga d-flex justify-content-center align-items-center">
            <div className="spinner-border" role="status" style={{ width: '3rem', height: '3rem' }}>
                <span className="visually-hidden">Cargando...</span>
            </div>
        </div>
    );
}
