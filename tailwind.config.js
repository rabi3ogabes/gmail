import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',

    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    // Status-pill classes are composed in AccountStatus (PHP), which Tailwind
    // does not scan, so the exact utilities are safelisted here.
    safelist: [
        'bg-emerald-50', 'text-emerald-700', 'ring-emerald-600/20',
        'dark:bg-emerald-500/10', 'dark:text-emerald-300', 'dark:ring-emerald-400/20',
        'bg-amber-50', 'text-amber-700', 'ring-amber-600/20',
        'dark:bg-amber-500/10', 'dark:text-amber-300', 'dark:ring-amber-400/20',
        'bg-slate-100', 'text-slate-600', 'ring-slate-500/20',
        'dark:bg-slate-500/10', 'dark:text-slate-300', 'dark:ring-slate-400/20',
        'bg-emerald-500', 'bg-amber-500', 'bg-slate-400',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                brand: {
                    50: '#eef2ff', 100: '#e0e7ff', 200: '#c7d2fe', 300: '#a5b4fc',
                    400: '#818cf8', 500: '#6366f1', 600: '#4f46e5', 700: '#4338ca',
                    800: '#3730a3', 900: '#312e81',
                },
            },
            boxShadow: {
                card: '0 1px 2px 0 rgb(0 0 0 / 0.04), 0 8px 24px -12px rgb(0 0 0 / 0.12)',
            },
        },
    },

    plugins: [forms],
};
