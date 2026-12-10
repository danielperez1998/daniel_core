import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';
import react from '@vitejs/plugin-react';
import { fileURLToPath, URL } from 'node:url';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'app/Core/Resources/react_app/main.jsx',
                'app/App_ordenes/Resources/react_app/main.jsx',
                'app/App_gastos/Resources/react_app/main.jsx',
            ],
            refresh: [
                'app/Core/Resources/views/**/*.blade.php',
                'app/App_ordenes/Resources/views/**/*.blade.php',
                'app/App_gastos/Resources/views/**/*.blade.php',
            ],
        }),
        react(),
        tailwindcss(),
    ],
    resolve: {
        alias: {
            // alias de la carpeta react de cada modulo
            '@core': fileURLToPath(new URL('./app/Core/Resources/react_app', import.meta.url)),
            '@ordenes': fileURLToPath(new URL('./app/App_ordenes/Resources/react_app', import.meta.url)),
            '@gastos': fileURLToPath(new URL('./app/App_gastos/Resources/react_app', import.meta.url)),
        },
    },
    server: {
        watch: {
            ignored: [
                '**/vendor/**',
                '**/storage/**',
                '**/public/**',
                '**/bootstrap/cache/**',
            ],
        },
    },
});
