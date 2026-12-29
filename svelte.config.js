import { vitePreprocess } from '@sveltejs/vite-plugin-svelte';

export default {
    preprocess: vitePreprocess({ script: true }),
    compilerOptions: {
        // Seeding $state from a prop once is intentional in this app (dialogs and
        // list pages are remounted with {#key} or seeded from the server props).
        warningFilter: (warning) => warning.code !== 'state_referenced_locally',
    },
};
