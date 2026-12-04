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
                    50: '#EBF1FA',
                    100: '#DCE7F6',
                    200: '#B9CEEB',
                    300: '#86A8D8',
                    400: '#4F7EC0',
                    500: '#2559A8',
                    600: '#123F8A',
                    700: '#0C3070',
                    800: '#09285B',
                    900: '#071F4A',
                    950: '#071F4A',
                },
                gold: {
                    50: '#FFF4E8',
                    100: '#FFE8D1',
                    200: '#FFD0A0',
                    300: '#FFA03A',
                    400: '#FFA03A',
                    500: '#F4821F',
                    600: '#E06A0A',
                    700: '#B8530A',
                    800: '#8F3F06',
                    900: '#5E2A04',
                    950: '#3F1B02',
                },
                ink: {
                    50: '#F6F7FA',
                    100: '#F1F3F8',
                    150: '#EDF0F6',
                    200: '#E1E6EF',
                    300: '#CBD3E1',
                    400: '#8791A6',
                    500: '#525E75',
                    600: '#3B4559',
                    700: '#2A3345',
                    800: '#1E2636',
                    900: '#121A2B',
                },
            },
        },
    },

    plugins: [forms, typography],
};
