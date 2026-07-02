import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
    ],
    server: {
        host: '0.0.0.0', // Mengizinkan Vite diakses dari luar localhost
        hmr: {
            host: 'localhost', // Memastikan WebSocket HMR tetap mengarah ke terowongan Live Share
        },
    },
});
