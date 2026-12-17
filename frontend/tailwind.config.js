/** @type {import('tailwindcss').Config} */
export default {
  content: [
    './index.html',
    './src/**/*.{js,jsx}'
  ],
  theme: {
    extend: {
      fontFamily: {
        sans: ['"Inter"', '"Plus Jakarta Sans"', 'system-ui', 'sans-serif'],
        display: ['"Plus Jakarta Sans"', '"Inter"', 'system-ui', 'sans-serif'],
        mono: ['"JetBrains Mono"', 'monospace']
      },
      colors: {
        navy: {
          950: '#030712',
          900: '#060d1f',
          800: '#0b1633',
          700: '#12224a'
        },
        electric: {
          400: '#38bdf8',
          500: '#0ea5e9',
          600: '#0284c7'
        },
        cyanpulse: {
          300: '#67e8f9',
          400: '#22d3ee',
          500: '#06b6d4'
        }
      }
    }
  },
  plugins: []
};
