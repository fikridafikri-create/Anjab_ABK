import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import react from '@vitejs/plugin-react';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/dashboard.jsx'],
            refresh: true,
        }),
        react(),
    ],
    build: {
        // Minifikasi ultra-cepat menggunakan esbuild (hapus whitespace & komentar)
        minify: 'esbuild',
        cssMinify: true,
        target: 'es2020',
        rollupOptions: {
            // Aktifkan tree shaking agresif untuk membuang kode tak terpakai
            treeshake: {
                preset: 'recommended',
                propertyReadSideEffects: false,
            },
            output: {
                // Pemisahan chunk vendor agar caching browser optimal & bundle awal kecil
                manualChunks(id) {
                    if (id.includes('node_modules/react') || id.includes('node_modules/react-dom')) {
                        return 'vendor-react';
                    }
                    if (id.includes('node_modules/framer-motion')) {
                        return 'vendor-motion';
                    }
                    if (id.includes('node_modules/lucide-react')) {
                        return 'vendor-icons';
                    }
                    if (id.includes('node_modules/zustand')) {
                        return 'vendor-state';
                    }
                },
            },
        },
    },
});
