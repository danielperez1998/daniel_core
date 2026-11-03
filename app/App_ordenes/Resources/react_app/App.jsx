import { Navigate, Route, Routes } from 'react-router';

import Layout from './layout/Layout';
import OrdenesPage from './pages/OrdenesPage';
import OrdenDetallePage from './pages/OrdenDetallePage';

export default function App() {
    return (
        <Routes>
            <Route element={<Layout />}>
                <Route index element={<OrdenesPage />} />
                <Route path=":idOc" element={<OrdenDetallePage />} />
                <Route path="*" element={<Navigate to="/" replace />} />
            </Route>
        </Routes>
    );
}
