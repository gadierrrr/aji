/** @type {import('tailwindcss').Config} */
module.exports = {
  content: [
    './public/**/*.php',
    './components/**/*.php',
    './public/assets/js/**/*.js',
  ],
  darkMode: ['selector', '[data-theme="dark"]'],
  theme: {
    extend: {
      fontFamily: {
        sans: ['"DM Sans"', 'Inter', 'system-ui', 'sans-serif'],
        serif: ['"DM Serif Display"', '"Playfair Display"', 'Georgia', 'serif'],
      },
      colors: {
        ocean: {
          50:  '#eff8fb', 100: '#d9eef5', 200: '#b5dde9', 300: '#83c4d8',
          400: '#4ea3c0', 500: '#2f85a4', 600: '#246a87', 700: '#20566e',
          800: '#1f485b', 900: '#1d3d4d',
        },
        sand: { 50: '#fbf8f2', 100: '#f3ecdd', 200: '#e6d8b8' },
        coral: { 500: '#ff6b6b' },
      },
    },
  },
  plugins: [],
};
