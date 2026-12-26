import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
            // "backwards" (not "both") so hover effects still work afterwards
            keyframes: {
                'fade-up': { from: { opacity: '0', transform: 'translateY(20px)' } },
                'pop-in': { from: { opacity: '0', transform: 'scale(0.8)' } },
                'slide-in': { from: { opacity: '0', transform: 'translateX(2rem)' } },
            },
            animation: {
                'fade-up': 'fade-up 500ms ease-out backwards',
                'pop-in': 'pop-in 200ms ease-out backwards',
                'slide-in': 'slide-in 300ms ease-out backwards',
            },
        },
    },

    plugins: [forms],
};
