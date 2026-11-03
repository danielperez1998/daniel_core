import { useEffect, useState } from 'react';
import { Outlet } from 'react-router';

import { useSession } from '../context/SessionContext';
import { autoFetch } from '../lib/http';
import Menu from '../components/Menu';
import Loading from '../components/Loading';
import ModalAviso from '../components/ModalAviso';

export default function Layout() {
    const { usuario, menu, theme, toggleTheme } = useSession();
    const [saliendo, setSaliendo] = useState(false);
    const [aviso, setAviso] = useState(null);

    // si se cierra la sesion en otra pestaña
    useEffect(() => {
        const onStorage = (event) => {
            if (event.key === 'logout') {
                setAviso('Tu sesión se cerró, debes recargar la pagina');
            }
        };
        window.addEventListener('storage', onStorage);
        return () => window.removeEventListener('storage', onStorage);
    }, []);

    async function logout() {
        setSaliendo(true);
        await autoFetch('/core/json/cerrarSesion', { olvidar: false });
        localStorage.setItem('logout', Date.now());
        window.location.href = '/login';
    }

    return (
        <div className="d-flex flex-column h-100">
            <nav className="navbar navbar-dark bg-dark sticky-top">
                <div className="container-fluid">
                    <div className="d-flex justify-content-between align-items-center p-1 w-100">
                        <div className="d-flex align-items-center gap-2 text-white">
                            <i className="bi bi-building-fill-gear" style={{ fontSize: 29 }}></i>
                            <span className="fw-semibold">Ordenes de compra</span>
                        </div>
                        <button className="navbar-toggler" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasNavbar">
                            <i className="navbar-toggler-icon"></i>
                        </button>
                    </div>

                    <div className="offcanvas offcanvas-end text-bg-dark" tabIndex="-1" id="offcanvasNavbar">
                        <div className="d-flex flex-column" style={{ minHeight: '100dvh' }}>
                            <div className="d-flex justify-content-between" style={{ padding: '20px 5px 10px 20px' }}>
                                <div className="d-flex align-items-center gap-2">
                                    <i className="bi bi-building-fill-gear" style={{ color: 'white', fontSize: 29 }}></i>
                                    <span>Menu</span>
                                </div>
                                <div>
                                    <button type="button" className="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
                                </div>
                            </div>

                            <div className="flex-grow-1 overflow-auto">
                                <Menu items={menu} />
                            </div>

                            <div className="border-top border-secondary border-opacity-25" style={{ padding: '0px 15px 10px 15px' }}>
                                <div className="row flex-nowrap mt-2">
                                    <div className="col-auto align-self-center">
                                        <i style={{ fontSize: 25 }} className="bi bi-person-circle"></i>
                                    </div>
                                    <div className="col-auto align-self-center">
                                        <span className="text-body-secondary">{usuario?.nombre}</span>
                                    </div>
                                </div>
                                <div className="row flex-nowrap">
                                    <div className="col-auto align-self-center">
                                        <i style={{ fontSize: 25 }} className="bi bi-envelope-at"></i>
                                    </div>
                                    <div className="col-auto align-self-center">
                                        <span className="text-body-secondary">{usuario?.email}</span>
                                    </div>
                                </div>
                                <div className="form-check form-switch" style={{ marginTop: 10 }}>
                                    <input
                                        className="form-check-input"
                                        type="checkbox"
                                        role="switch"
                                        id="checkViewMode"
                                        checked={theme === 'dark'}
                                        onChange={toggleTheme}
                                    />
                                    <label className="form-check-label" htmlFor="checkViewMode">Modo oscuro</label>
                                </div>

                                <button type="button" className="btn btn-outline-danger w-100" style={{ margin: '10px 10px 10px 0px' }} onClick={logout}>
                                    <i className="bi bi-box-arrow-left me-2"></i>Salir
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </nav>

            <main className="flex-grow-1 overflow-auto">
                <Outlet />
            </main>

            <Loading show={saliendo} />
            <ModalAviso mensaje={aviso} onClose={() => setAviso(null)} />
        </div>
    );
}
