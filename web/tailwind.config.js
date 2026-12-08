/** @type {import('tailwindcss').Config} */
export default {
    content: ['./resources/views/**/*.blade.php', './resources/js/**/*.js'],
    theme: {
        extend: {
            colors: {
                red: {
                    50: '#fff5f3', 100: '#ffe7e3', 200: '#ffc9c1', 300: '#ec9d94', 400: '#dc7065', 500: '#bf140f',
                    600: '#ad0909', 700: '#990000', 800: '#800000', 900: '#690000', 950: '#450000',
                },
            },
            fontFamily: { sans: ['"Be Vietnam Pro"', 'ui-sans-serif', 'system-ui', 'sans-serif'] },
        },
    },
    plugins: [],
};
