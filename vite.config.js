import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/css/hq.css', 'resources/js/hq.js'],
            refresh: true,
        }),
    ],
    build: {
        chunkSizeWarningLimit: 900, // three.js memang besar
    },
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
