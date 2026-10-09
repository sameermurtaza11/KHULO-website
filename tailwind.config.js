import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';
import typography from '@tailwindcss/typography';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './resources/**/*.blade.php',
        './resources/**/*.js',
        './app/Filament/**/*.php',
    ],
    theme: {
        extend: {
            colors: {
                kraft: { DEFAULT: '#C8935A', dark: '#A4733C', 100: '#F3E5D3', 200: '#E8CDA9', 900: '#5E4122' },
                ink: { DEFAULT: '#1B1713', soft: '#4A4036' },
                spark: { DEFAULT: '#F25C2A', dark: '#C4411A' },
                paper: '#FAF6F0',
            },
            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
                display: ['Poppins', 'Inter', ...defaultTheme.fontFamily.sans],
            },
            boxShadow: { card: '0 1px 2px rgba(27,23,19,.06), 0 4px 16px rgba(27,23,19,.06)' },
        },
    },
    plugins: [forms, typography],
};
