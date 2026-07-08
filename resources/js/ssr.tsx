import { createInertiaApp } from '@inertiajs/react';
import createServer from '@inertiajs/react/server';
import type { ComponentType } from 'react';
import ReactDOMServer from 'react-dom/server';
// import { route } from 'ziggy-js';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';
const pages = import.meta.glob<{ default: ComponentType }>('./pages/**/*.tsx');

createServer((page) =>
    createInertiaApp({
        page,
        render: ReactDOMServer.renderToString,
        title: (title) => (title ? `${title} - ${appName}` : appName),

        resolve: async (name) => {
            const resolvedPage = pages[`./pages/${name}.tsx`];

            if (!resolvedPage) {
                throw new Error(`Page not found: ${name}`);
            }

            return (await resolvedPage()).default;
        },

        setup({ App, props }) {
            // No `window` here at all — this is server code, so `route()`
            // doesn't get attached globally the way it does client-side.
            // If any page component calls route() directly (not via window),
            // this is fine; if a component relies on window.route existing,
            // we'll need to revisit that separately.
            return <App {...props} />;
        },
    }),
);