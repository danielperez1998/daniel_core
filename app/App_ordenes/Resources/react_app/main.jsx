import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';
import { BrowserRouter } from 'react-router';

import { SessionProvider } from './context/SessionContext';
import App from './App';

createRoot(document.getElementById('root')).render(
    <StrictMode>
        <SessionProvider>
            <BrowserRouter basename="/app-oc/ordenes">
                <App />
            </BrowserRouter>
        </SessionProvider>
    </StrictMode>
);
