import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',

    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './vendor/livewire/livewire/src/Features/SupportPagination/views/*.blade.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
    ],

    theme: {
        extend: {
            colors: {
                ink: '#070b12',
                deck: '#0c131e',
                panel: '#111a28',
                raised: '#182336',
                line: '#22304a',
                mist: '#93a4bd',
                frost: '#e8eff8',
                signal: { DEFAULT: '#3df5a6', dim: '#1fae74' },
                critical: '#ff4d5e',
                high: '#ff9447',
                medium: '#ffd24a',
                low: '#4cc3ff',
            },
            fontFamily: {
                sans: ['Instrument Sans Variable', ...defaultTheme.fontFamily.sans],
                display: ['Chakra Petch', ...defaultTheme.fontFamily.sans],
            },
        },
    },

    plugins: [forms],
};
