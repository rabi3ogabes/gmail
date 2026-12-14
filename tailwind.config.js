import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    // Status-pill colors are composed at runtime from AccountStatus::color(),
    // so Tailwind cannot see them in the markup — safelist them explicitly.
    safelist: [
        'bg-green-100', 'text-green-800',
        'bg-amber-100', 'text-amber-800',
        'bg-gray-100', 'text-gray-800',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
        },
    },

    plugins: [forms],
};
