import { createBrowserRouter, Navigate } from 'react-router';
import MainLayout from './layouts/MainLayout';
import Gastos from './views/Gastos/Gastos';
import AppMovil from './views/AppMovil/AppMovil';

// Laravel sirve esta spa en /app-gastos/gastos/{any?} (Action:4): todas sus vistas quedan bajo esa acción.
export const router = createBrowserRouter(
    [
        {
            element: <MainLayout />,
            children: [
                { index: true, element: <Gastos /> },
                { path: 'app-movil', element: <AppMovil /> },
            ],
        },
        { path: '*', element: <Navigate to="/" replace /> },
    ],
    { basename: '/app-gastos/gastos' }
);
