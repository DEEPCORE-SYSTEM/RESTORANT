import { defineConfig } from "vite";
import laravel from "laravel-vite-plugin";
import tailwindcss from "@tailwindcss/vite";

export default defineConfig({
    plugins: [
        laravel({
            input: [
                "resources/css/app.css",
                "resources/js/app.js",
                "resources/js/pedidos/pos.js",
                "resources/js/caja/realtime.js",
            ],
            refresh: true,
        }),
        tailwindcss(),
    ],
});
