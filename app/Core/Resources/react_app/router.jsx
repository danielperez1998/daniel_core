import { createBrowserRouter, Navigate } from 'react-router';
import MainLayout from './layouts/MainLayout';
import Login from './views/Login/Login';
import Home from './views/Home/Home';
import Usuarios from './views/Usuarios/Usuarios';

// Laravel sirve esta spa en varias rutas GET, cada una con su middleware:
// /core/app/login (sin sesión), /core/app/usuarios/{any?} (Action:2) y /core/app/{any?} (solo sesión).
export const router = createBrowserRouter(
    [
        // Sin sesión: fuera de MainLayout.
        { path: '/login', element: <Login /> },
        // Selector de sistemas (/home de la raíz redirige aquí): fuera de MainLayout, no es una sección del Core.
        { path: '/home', element: <Home /> },
        // Secciones del Core.
        {
            element: <MainLayout />,
            children: [{ path: 'usuarios', element: <Usuarios /> }],
        },
        { path: '*', element: <Navigate to="/home" replace /> },
    ],
    { basename: '/core/app' }
);
