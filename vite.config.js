import fs from 'node:fs';
import path from 'node:path';
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

/**
 * Every theme under resources/themes/{name}/ contributes its own
 * css/app.css + js/app.js entry — adding a new theme directory is picked up
 * automatically, no edits needed here. See THEME_GUIDE.md.
 */
function themeEntries() {
    const themesDir = path.resolve(__dirname, 'resources/themes');

    if (!fs.existsSync(themesDir)) {
        return [];
    }

    return fs
        .readdirSync(themesDir, { withFileTypes: true })
        .filter((entry) => entry.isDirectory())
        .flatMap((entry) => {
            const cssEntry = `resources/themes/${entry.name}/css/app.css`;
            const jsEntry = `resources/themes/${entry.name}/js/app.js`;

            return [cssEntry, jsEntry].filter((entry) => fs.existsSync(path.resolve(__dirname, entry)));
        });
}

export default defineConfig({
    plugins: [
        laravel({
            input: themeEntries(),
            refresh: true,
            fonts: [
                bunny('Instrument Sans', {
                    weights: [400, 500, 600],
                }),
            ],
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
