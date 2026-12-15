import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';
import fs from 'node:fs';

// HTTPS local: si existen los certificados de mkcert (docker/certs/), el servidor
// de desarrollo de Vite también responde por HTTPS para evitar contenido mixto.
const certificado = 'docker/certs/cert.pem';
const llave = 'docker/certs/key.pem';
const hayCertificados = fs.existsSync(certificado) && fs.existsSync(llave);

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        host: '0.0.0.0',
        https: hayCertificados
            ? { cert: fs.readFileSync(certificado), key: fs.readFileSync(llave) }
            : undefined,
        hmr: { host: 'localhost' },
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
