import { useState } from 'react';

// Modo oscuro con el mismo localStorage.theme que usan los sistemas de Core.
// El blade aplica la clase .dark antes de pintar; aquí solo se cambia.
export function useTema() {
    const [oscuro, setOscuro] = useState(() => document.documentElement.classList.contains('dark'));

    function cambiarTema(valor) {
        setOscuro(valor);
        document.documentElement.classList.toggle('dark', valor);
        localStorage.setItem('theme', valor ? 'dark' : 'light');
    }

    return { oscuro, cambiarTema };
}
