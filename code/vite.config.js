import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { VitePWA } from 'vite-plugin-pwa';

export default defineConfig({
    build: {
        sourcemap: true,
    },
    plugins: [
        laravel([
            'resources/assets/sass/gasdotto.scss',
            'resources/assets/js/gasdotto.js',
        ]),
        VitePWA({
            strategies: 'injectManifest',
            srcDir: 'resources/assets/js',
            filename: 'sw.js',
            outDir: 'public/build',
            base: '/build/',
            scope: '/',
            injectRegister: false,
            manifest: {
                name: 'GASdotto',
                short_name: 'GASdotto',
                start_url: '/',
                scope: '/',
                display: 'standalone',
                icons: [
                    { src: '/icon-192.png', sizes: '192x192', type: 'image/png' },
                    { src: '/icon-512.png', sizes: '512x512', type: 'image/png' },
                ],
            },
            injectManifest: {
                globPatterns: ['**/*.{js,css,html,ico,png,svg,woff2}'],
                modifyURLPrefix: { '': '/build/' },
            },
        }),
    ],
    css: {
        preprocessorOptions: {
            scss: {
                silenceDeprecations: [
                    'import',
                    'mixed-decls',
                    'color-functions',
                    'global-builtin',
                ],
            },
        },
    },
});
