import { createInertiaApp } from '@inertiajs/react';
import { Toaster } from 'sonner';

const appName = import.meta.env.VITE_APP_NAME || 'Karsa Belajar';

void createInertiaApp({
    title: (title) => (title ? `${title} — ${appName}` : appName),
    strictMode: true,
    withApp(app) {
        return (
            <>
                {app}
                <Toaster
                    position="top-right"
                    richColors
                    toastOptions={{
                        className: 'font-sans text-sm',
                    }}
                />
            </>
        );
    },
    progress: {
        color: '#14533D',
        showSpinner: false,
    },
});
