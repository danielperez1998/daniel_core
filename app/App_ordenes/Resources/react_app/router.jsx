import { createBrowserRouter, Navigate } from 'react-router';
import MainLayout from './layouts/MainLayout';
import Ordenes from './views/Ordenes/Ordenes';
import OrdenDetalle from './views/OrdenDetalle/OrdenDetalle';
import AppMovil from './views/AppMovil/AppMovil';

// Laravel sirve esta spa en /app-oc/ordenes/{any?} (Action:3).
export const router = createBrowserRouter(
    [
        {
            element: <MainLayout />,
            children: [
                { index: true, element: <Ordenes /> },
                // Ruta fija: react-router la prefiere sobre :idOc
                { path: 'app-movil', element: <AppMovil /> },
                { path: ':idOc', element: <OrdenDetalle /> },
            ],
        },
        { path: '*', element: <Navigate to="/" replace /> },
    ],
    { basename: '/app-oc/ordenes' }
);
