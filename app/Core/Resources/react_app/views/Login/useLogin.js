import { useEffect, useState } from 'react';
import { useMutation, useQuery } from '@tanstack/react-query';
import { getOrigenes, loginValidate } from '@core/services/loginService';
import { useTema } from '@core/hooks/useTema';

// Estado del login: orígenes, credenciales, tema y envío.
// Al entrar se recarga la página completa (window.location): la sesión la arma Laravel.
export function useLogin() {
    const [origen, setOrigen] = useState(null);
    const [login, setLogin] = useState('');
    const [pass, setPass] = useState('');
    const [verPass, setVerPass] = useState(false);
    const { oscuro, cambiarTema } = useTema();

    const consultaOrigenes = useQuery({
        queryKey: ['origenes'],
        queryFn: async () => (await getOrigenes()).data.origenes,
    });

    const origenes = (consultaOrigenes.data ?? []).map((o) => ({ value: String(o.id), label: o.nombre }));
    // Sin elección del usuario queda el primer origen, igual que el select anterior.
    const origenElegido = origen ?? origenes[0]?.value ?? null;

    const entrar = useMutation({
        mutationFn: () => loginValidate(origenElegido, login, pass),
        onSuccess: (respuesta) => {
            // Avisa a las otras pestañas del login para que se recarguen.
            localStorage.setItem('login', Date.now());
            window.location.href = respuesta.data.redirect || '/';
        },
    });

    // Si se inicia sesión en otra pestaña, esta se recarga y Laravel la saca del login.
    useEffect(() => {
        function alCambiar(event) {
            if (event.key === 'login') {
                setTimeout(() => window.location.reload(), 1000);
            }
        }
        window.addEventListener('storage', alCambiar);
        return () => window.removeEventListener('storage', alCambiar);
    }, []);

    function enviar() {
        if (!entrar.isPending) entrar.mutate();
    }

    return {
        origenes,
        origen: origenElegido,
        setOrigen,
        login,
        setLogin,
        pass,
        setPass,
        verPass,
        setVerPass,
        oscuro,
        cambiarTema,
        enviar,
        cargandoOrigenes: consultaOrigenes.isPending,
        // Tras un login correcto sigue "entrando" mientras el navegador cambia de página.
        entrando: entrar.isPending || entrar.isSuccess,
        error: consultaOrigenes.error?.message ?? entrar.error?.message ?? null,
    };
}
