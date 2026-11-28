import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    server: {
        host: '0.0.0.0',
        port: 5173,
        strictPort: true,
        origin: 'http://localhost:5173',
        hmr: {
            host: 'localhost',
            port: 5173,
        },
    },
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/css/user/base.css',
                'resources/css/user/reserve.css',
                'resources/css/user/home.css',
                'resources/js/app.js',
                'resources/js/user/reserve.js',
                'resources/js/user/home.js',
                'resources/css/admin/calendar.css',
                'resources/js/admin/calendar.js',
                'resources/css/admin/schedule.css',
                'resources/js/admin/schedule.js',
                'resources/js/admin/user.js',
            ],
            refresh: true,
        }),
    ],
});
