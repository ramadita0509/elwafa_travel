import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';
import typography from '@tailwindcss/typography';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './vendor/laravel/jetstream/**/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.vue',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['"Plus Jakarta Sans"', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                // Tokens from the Elwafa design canvas ("Mockup Website Elwafa Travel").
                brand: {
                    50: '#EEF6F3',
                    100: '#E3F0EC',
                    200: '#CFE3DD',
                    300: '#9FC4BA',
                    400: '#5E9E8E',
                    500: '#2B7A68',
                    600: '#13675A',
                    700: '#0E5A4D',
                    800: '#0C4D42',
                    900: '#0A3F37',
                    950: '#0A3F37',
                },
                gold: {
                    50: '#FFF8E8',
                    100: '#FFF1E0',
                    200: '#F2DDA8',
                    300: '#F2C76B',
                    400: '#F2C76B',
                    500: '#D9A441',
                    600: '#B07A1E',
                    700: '#8A5D14',
                    800: '#8A3B00',
                    900: '#4A3A10',
                    950: '#3A2800',
                },
                ink: {
                    50: '#F6F7F5',
                    100: '#F1F4F2',
                    150: '#EEF2F0',
                    200: '#E3E8E5',
                    300: '#CFD8D4',
                    400: '#8A9893',
                    500: '#56635F',
                    600: '#3E4A46',
                    700: '#2E3936',
                    800: '#222C29',
                    900: '#16211F',
                },
            },
        },
    },

    plugins: [forms, typography],
};
