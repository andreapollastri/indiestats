import path from 'node:path';
import { defineConfig } from 'vitest/config';

// The unit tests of the interface need only the "@" alias: not the Laravel plugin of vite.config.js,
// which refuses to start a Vite server in CI.
export default defineConfig({
    resolve: {
        alias: {
            '@': path.resolve(import.meta.dirname, 'resources/js'),
        },
    },
    test: {
        include: ['resources/js/**/*.test.ts'],
    },
});
