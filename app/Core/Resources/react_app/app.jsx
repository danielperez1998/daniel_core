import { RouterProvider } from 'react-router';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { router } from './router';
import { SessionProvider } from './context/SessionContext';

// Caché de los datos del servidor, compartido por todas las vistas. Se pierde al recargar la página.
const queryClient = new QueryClient({
    defaultOptions: {
        queries: {
            // Los 4xx (401, 409, 419...) no cambian al reintentar; solo se reintentan la red caída y los 5xx.
            retry: (intentos, error) => {
                if (error.status && error.status < 500) return false;
                return intentos < 2;
            },
            refetchOnWindowFocus: false,
            // Una lista sin vista que la use se conserva 30 min.
            gcTime: 30 * 60 * 1000,
        },
    },
});

// Componente raíz: aquí se componen los providers globales (context/) alrededor del router.
export default function App() {
    return (
        <SessionProvider>
            <QueryClientProvider client={queryClient}>
                <RouterProvider router={router} />
            </QueryClientProvider>
        </SessionProvider>
    );
}
