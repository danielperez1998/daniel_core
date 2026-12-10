import { createContext, useContext, useEffect } from 'react';
import { setExpireHandler } from '../services/apiClient';

// Le entrega a apiClient la función que se ejecuta cuando una petición responde 401 o 419.
// La ruta está protegida: al recargar, Laravel redirige al login.
// La sesión la escribe el blade: { usuario: { id, nombre, email } }. El menú lo define layouts/AppSidebar.jsx.

const sesion = JSON.parse(document.getElementById('sesion-data').textContent);
const SessionContext = createContext(null);

export function SessionProvider({ children }) {
    useEffect(() => {
        setExpireHandler(() => {
            setTimeout(() => {
                window.location.reload();
            }, 1000);
        });

        // Si se cierra la sesión en otra pestaña, esta se recarga y Laravel la manda al login.
        function alCambiar(event) {
            if (event.key === 'logout') {
                window.location.reload();
            }
        }
        // Al volver atrás o adelante el navegador puede restaurar la página desde el bfcache con el estado viejo
        // (spinners de "abriendo", "entrando", "saliendo"). Se recarga para que Laravel decida con la sesión real.
        function alMostrar(event) {
            if (event.persisted) {
                window.location.reload();
            }
        }

        window.addEventListener('storage', alCambiar);
        window.addEventListener('pageshow', alMostrar);
        return () => {
            window.removeEventListener('storage', alCambiar);
            window.removeEventListener('pageshow', alMostrar);
        };
    }, []);

    return (
        <SessionContext.Provider value={sesion}>
            {children}
        </SessionContext.Provider>
    );
}

export function useSession() {
    return useContext(SessionContext);
}
