/** Build: npm install && npm run build   (watch: npm run dev) */
module.exports = {
  content: ['./templates/**/*.twig', './public_html/assets/js/**/*.js', './src/**/*.php'],
  theme: {
    extend: {
      colors: {
        teal: { DEFAULT: '#078B9A', 700: '#066F7B', 800: '#04545D', 50: '#E8F5F6', 100: '#CDEBEE' },
        amber: { DEFAULT: '#F7B93E', 600: '#E5A21F', 50: '#FEF6E6', 700: '#A9740E' },
        ink: { DEFAULT: '#172126', 700: '#26343B', 500: '#4F6169', 300: '#8A9AA1' },
        mist: '#F5F8F8',
        line: '#E2E9EB',
      },
      fontFamily: {
        display: ['Poppins', 'system-ui', 'sans-serif'],
        sans: ['system-ui', '-apple-system', 'Segoe UI', 'Roboto', 'Helvetica Neue', 'Arial', 'sans-serif'],
      },
    },
  },
  plugins: [],
};
