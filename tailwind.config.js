import defaultTheme from 'tailwindcss/defaultTheme';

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
                sans: ['"Plus Jakarta Sans"', ...defaultTheme.fontFamily.sans],
                display: ['"Space Grotesk"', ...defaultTheme.fontFamily.sans],
                serif: ['"Playfair Display"', ...defaultTheme.fontFamily.serif],
            },
            colors: {
                editorial: {
                    bg: '#F8F7F4',
                    surface: '#FFFFFF',
                    border: '#E5E5E0',
                    ink: '#121212',
                    muted: '#57534E',
                    forest: '#1B4332',
                    slate: '#1E293B',
                    success: '#15803D',
                    warning: '#B45309',
                    danger: '#B91C1C',
                },
                matte: {
                    950: '#09090B',
                    900: '#111114',
                    800: '#19191E',
                    700: '#25252D',
                    600: '#34343F',
                },
            },
        },
    },
    plugins: [],
};
