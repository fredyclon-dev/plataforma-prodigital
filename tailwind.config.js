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
                cream: {
                    50: '#FDFBF7',
                    100: '#F7F1E9',
                    200: '#EFE5D8',
                },
                nude: {
                    50: '#FCF6F4',
                    100: '#F8EBE8',
                    200: '#EBD1CB',
                    300: '#DEB3AA',
                    400: '#CF9388',
                    500: '#BA776C',
                    600: '#9E5E54',
                },
                champagne: {
                    200: '#EFE3CE',
                    400: '#D5B47D',
                    500: '#C29B5F',
                    600: '#A47E45',
                },
                espresso: {
                    900: '#2C2224',
                    800: '#3F3134',
                    600: '#6B5A5E',
                },
                charcoal: {
                    950: '#0D0D0F',
                    900: '#141417',
                    800: '#1E1E22',
                    700: '#2A2A30',
                },
                bone: {
                    50: '#FAF8F3',
                    100: '#F2EDE2',
                    200: '#E6DECB',
                },
                gold: {
                    300: '#EBD4A3',
                    400: '#DFC184',
                    500: '#C8A45E',
                    600: '#A6823F',
                },
                graphite: {
                    950: '#16191D',
                    900: '#1F2328',
                    800: '#2D333B',
                    700: '#424A53',
                    500: '#656D76',
                },
                sand: {
                    50: '#FAF7F3',
                    100: '#F5EFE6',
                    200: '#E8DCCB',
                    300: '#D7C2A6',
                    500: '#B89166',
                    600: '#967149',
                    700: '#765736',
                },
                petrol: {
                    950: '#0A1C26',
                    900: '#0F2937',
                    700: '#2E4E5E',
                    500: '#5A7785',
                },
                aqua: {
                    50: '#F0F9FF',
                    100: '#E0F2FE',
                    200: '#BAE6FD',
                    500: '#0EA5E9',
                    600: '#0284C7',
                    700: '#0369A1',
                },
                mint: {
                    50: '#ECFDF5',
                    100: '#D1FAE5',
                    300: '#6EE7B7',
                    400: '#34D399',
                    500: '#10B981',
                    600: '#059669',
                },
            },
        },
    },
    plugins: [],
};
