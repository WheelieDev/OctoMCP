import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';
import react from '@vitejs/plugin-react';
import inertia from '@inertiajs/vite';

const pathTheProxyServesTheDevServerFrom = '/vite/';

const devServerBehindTheKiriProxy = (proxiedOrigin) => {
    const { hostname } = new URL(proxiedOrigin);

    return {
        host: true,
        allowedHosts: [hostname],
        hmr: {
            protocol: 'wss',
            host: hostname,
            clientPort: 443,
        },
        watch: {
            usePolling: true,
            interval: 300,
            ignored: ['**/vendor/**', '**/storage/**', '**/public/**', '**/bootstrap/cache/**'],
        },
    };
};

export default defineConfig(({ command }) => {
    const proxiedOrigin = process.env.VITE_PROXIED_ORIGIN;
    const servesBehindTheKiriProxy = command === 'serve' && Boolean(proxiedOrigin);

    return {
        base: servesBehindTheKiriProxy ? pathTheProxyServesTheDevServerFrom : undefined,
        resolve: {
            alias: {
                '@': '/resources/js',
            },
        },
        plugins: [
            laravel({
                input: ['resources/css/app.css', 'resources/js/app.tsx'],
                refresh: true,
                detectTls: servesBehindTheKiriProxy ? false : undefined,
                fonts: [
                    bunny('Instrument Sans', {
                        weights: [400, 500, 600],
                    }),
                ],
            }),
            inertia(),
            react(),
            tailwindcss(),
        ],
        server: servesBehindTheKiriProxy
            ? devServerBehindTheKiriProxy(proxiedOrigin)
            : {
                  watch: {
                      ignored: ['**/storage/framework/views/**'],
                  },
              },
    };
});
