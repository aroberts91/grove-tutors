import { defineConfig } from "vite";
import symfonyPlugin from "vite-plugin-symfony";
import tailwindcss from "@tailwindcss/vite";

export default defineConfig({
    plugins: [
        tailwindcss(),
        symfonyPlugin({
            stimulus: true,
            servePublic: "public_html",
            refresh: true,
            // The dev server listens on 0.0.0.0 inside Docker; the browser reaches it on localhost.
            viteDevServerHostname: "localhost",
        }),
    ],
    base: "/build/",
    build: {
        outDir: "public_html/build",
        emptyOutDir: true,
        rollupOptions: {
            input: {
                app: "./assets/app.js",
            },
        },
    },
    server: {
        host: "0.0.0.0",
        port: 5173,
        strictPort: true,
        cors: true,
    },
});
