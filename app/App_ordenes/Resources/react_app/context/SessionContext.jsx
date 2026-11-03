import { createContext, useContext, useMemo, useState } from 'react';

const SessionContext = createContext(null);

function leerJson(id, defecto) {
    try {
        return JSON.parse(document.getElementById(id)?.textContent ?? '') ?? defecto;
    } catch {
        return defecto;
    }
}

export function SessionProvider({ children }) {
    const [usuario] = useState(() => leerJson('user-data', {}));
    const [menu] = useState(() => leerJson('arrMenu-data', []));
    const [theme, setTheme] = useState(() => document.body.getAttribute('data-bs-theme') || 'light');

    const value = useMemo(() => ({
        usuario,
        menu,
        theme,
        toggleTheme() {
            const newTheme = theme === 'light' ? 'dark' : 'light';
            document.body.setAttribute('data-bs-theme', newTheme);
            localStorage.setItem('theme', newTheme);
            setTheme(newTheme);
        },
    }), [usuario, menu, theme]);

    return (
        <SessionContext.Provider value={value}>
            {children}
        </SessionContext.Provider>
    );
}

export function useSession() {
    return useContext(SessionContext);
}
