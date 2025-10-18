import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/scss/adminlte.scss',
                'resources/js/app.js',],
            refresh: true,
        }),
    ],
});
// 'resources/css/app.css', 'resources/js/adminlte.js', 
// 'resources/scss/adminlte.scss', 'resources/scss/vendor.scss',
// 'resources/scss/custom.scss',