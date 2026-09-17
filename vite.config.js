import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'app/Core/Resources/js/app.js',
            ],
            refresh: [
                'app/Core/Resources/views/**/*.blade.php',
                'app/App_ordenes/Resources/views/**/*.blade.php',
            ],
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
