import { defineConfig } from "vite";
import laravel from "laravel-vite-plugin";

export default defineConfig({
    plugins: [
        laravel({
            input: [
                "resources/css/app.css",
                "resources/css/panel-monitor.css",
                "resources/css/parameter-monitor.css",
                "resources/js/app.js",
                "resources/js/panel-monitor.js",
                "resources/js/parameter-monitor.js",
                "resources/js/dashboard.js",
            ],
            refresh: true,
        }),
    ],
    resolve: {
        alias: {
            "@": "/resources/js",
        },
    },
    build: {
        rollupOptions: {
            output: {
                manualChunks: {
                    // Chart.js dan dependencies
                    chart: ["chart.js", "chartjs-adapter-date-fns"],
                    // Alpine.js
                    alpine: ["alpinejs"],
                    // Axios
                    http: ["axios"],
                },
            },
        },
        // Optimasi untuk production
        minify: "terser",
        terserOptions: {
            compress: {
                drop_console: process.env.NODE_ENV === "production",
                drop_debugger: process.env.NODE_ENV === "production",
            },
        },
        // Chunking strategy
        chunkSizeWarningLimit: 1000,
    },
    optimizeDeps: {
        include: ["chart.js", "chartjs-adapter-date-fns", "alpinejs", "axios"],
    },
    server: {
        hmr: {
            host: "localhost",
        },
    },
});
