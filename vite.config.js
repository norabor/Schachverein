import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

// Bootstrap, its icons and Alpine.js are bundled and served from our own
// server, never from a CDN (REQ-023).
export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
