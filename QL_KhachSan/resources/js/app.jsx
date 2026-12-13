import { createInertiaApp } from '@inertiajs/react';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createRoot } from 'react-dom/client';
import 'bootstrap/dist/css/bootstrap.min.css';
import '../css/trang-chu.css';
import '../css/che-do-mau.css';
import DangTai from './components/DangTai';
import XacNhanThaoTac from './components/XacNhanThaoTac';

createInertiaApp({
    progress: false,
    resolve: (name) => resolvePageComponent(
        `./pages/${name}.jsx`,
        import.meta.glob('./pages/**/*.jsx'),
    ),
    setup({ el, App, props }) {
        createRoot(el).render(<XacNhanThaoTac>
            <App {...props} />
            <DangTai />
        </XacNhanThaoTac>);
    },
});
