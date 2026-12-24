import { defineConfig } from "vite";
import laravel from "laravel-vite-plugin";

export default defineConfig({
    plugins: [
        laravel({
            input: [
                "resources/css/admin/admin.css",
                "resources/js/admin/admin.js",
                "resources/js/admin/auth.js",
                // A public section gets its own entries here.
            ],
            refresh: true,
        }),
    ],
    server: {
        // host:true is needed when Vite runs inside a Docker container (compose.dev.yaml):
        // the server listens on 0.0.0.0, while the browser's HMR client connects to localhost:5173.
        // In a native run (npm run dev) the variables are unset — behavior stays as before.
        host: process.env.VITE_HOST || "localhost",
        hmr: process.env.VITE_HMR_HOST
            ? { host: process.env.VITE_HMR_HOST, clientPort: 5173 }
            : undefined,
        watch: {
            ignored: ["**/storage/framework/views/**"],
        },
    },
});
