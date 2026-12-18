import { createInertiaApp, router } from '@inertiajs/vue3';
import { initializeTheme } from '@/composables/useAppearance';
import AppLayout from '@/layouts/AppLayout.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { initializeFlashToast } from '@/lib/flashToast';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

router.on('start', (event) => {
    // Jangan ganggu navigasi anchor hash di halaman yang sama
    const targetUrl = event.detail.visit.url;
    if (targetUrl.pathname === window.location.pathname && targetUrl.hash) {
        return;
    }

    window.clearTimeout(leaveTimer);
    document.getElementById('app')?.classList.add('page-leaving');
});

router.on('finish', () => {
    leaveTimer = window.setTimeout(() => {
        const appEl = document.getElementById('app');
        appEl?.classList.remove('page-leaving');
        appEl?.classList.add('initial-load-enter');
        window.setTimeout(() => appEl?.classList.remove('initial-load-enter'), 600);
    }, 60);
});

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: (name) => {
    switch (true) {
        case name === 'Welcome':
            return null;
        case name === 'auth/Login':
        case name === 'auth/Register':
            return null;
        case name.startsWith('auth/'):
            return AuthLayout;
        case name.startsWith('settings/'):
            return [AppLayout, SettingsLayout];
        default:
            return AppLayout;
    }
},
    withApp: (app) => {
        app.directive('focus', {
            mounted: (el: HTMLElement, shouldFocus) => {
                if (shouldFocus.value !== false) {
                    el.focus();
                }
            },
        });
    },
    progress: {
        color: '#4B5563',
    },
});



// This will set light / dark mode on page load...
initializeTheme();

// This will listen for flash toast data from the server...
initializeFlashToast();
