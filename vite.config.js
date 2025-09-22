import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';
import { resolve } from 'path';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/js/cache-init.js', // Кэш должен загружаться первым
                'resources/scss/app.scss',
                'resources/js/app.ts',
                'resources/vue/main.ts'
            ],
            refresh: true,
        }),
        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),
    ],
    resolve: {
        alias: {
            '@': resolve(__dirname, 'resources'),
            '@components': resolve(__dirname, 'resources/vue/components'),
            '@composables': resolve(__dirname, 'resources/vue/composables'),
            '@stores': resolve(__dirname, 'resources/vue/stores'),
            '@types': resolve(__dirname, 'resources/vue/types'),
            '@utils': resolve(__dirname, 'resources/vue/utils'),
            '@scss': resolve(__dirname, 'resources/scss'),
        },
    },
    css: {
        preprocessorOptions: {
            scss: {
                charset: false,
            },
        },
    },
    build: {
        rollupOptions: {
            output: {
                manualChunks: {
                    vendor: ['vue', 'axios'],
                },
            },
        },
        chunkSizeWarningLimit: 1000,
    },
});
