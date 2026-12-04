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
                brand: {
                    50: '#ecfdf6',
                    100: '#d1faea',
                    200: '#a7f2d7',
                    300: '#6de4bf',
                    400: '#33cda2',
                    500: '#10b38a',
                    600: '#059071',
                    700: '#06735d',
                    800: '#095b4b',
                    900: '#0a4b3f',
                    950: '#032a24',
                },
                gold: {
                    50: '#fdf9ec',
                    100: '#f9efc9',
                    200: '#f3dd8f',
                    300: '#ecc654',
                    400: '#e6b12f',
                    500: '#d6951c',
                    600: '#b97315',
                    700: '#945215',
                    800: '#7a4218',
                    900: '#673718',
                },
            },
        },
    },

    plugins: [forms, typography],
};
