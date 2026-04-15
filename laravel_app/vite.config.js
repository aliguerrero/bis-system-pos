import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import react from '@vitejs/plugin-react';

export default defineConfig({
    base: './',
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/js/ticket-print-browser.js',
            ],
            refresh: true,
        }),
        react(),
    ],
    build: {
        // El front controller raiz fuerza public_path al directorio base del proyecto,
        // por eso la app publicada consume /build desde C:\xampp\htdocs\app_bis\build.
        outDir: '../build',
        // Conserva assets previos para que hashes ya cacheados no rompan la carga del admin.
        emptyOutDir: false,
    },
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
