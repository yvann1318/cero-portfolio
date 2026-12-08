import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';

export default defineConfig({
    plugins: [react()],
    build: {
        outDir: '../../www/assets/admin/gallery-dnd',
        emptyOutDir: true,
        rollupOptions: {
            input: 'src/main.tsx',
            output: {
                entryFileNames: 'gallery-dnd.js',
                assetFileNames: 'gallery-dnd.[ext]',
            },
        },
    },
});
