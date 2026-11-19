import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';
import react from '@vitejs/plugin-react';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'app/Core/Resources/js/app.js',
                'app/App_ordenes/Resources/react_app/main.jsx',
                'app/App_gastos/Resources/js/app.js',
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
