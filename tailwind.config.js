/** @type {import('tailwindcss').Config} */
module.exports = {
  content: [
    "./resources/**/*.blade.php",
    "./resources/**/*.js",
    "./resources/**/*.vue",
  ],
  theme: {
    extend: {
      colors: {
        cyber: {
          bg: '#060913',      // Dark space background
          sidebar: '#0d111c', // Sleek dark sidebar
          accent: '#8b5cf6',  // Neon violet
          secondary: '#06b6d4', // Cyber cyan
          surface: '#111827',  // Card background
          border: '#1f2937',   // Borders
          darkText: '#f3f4f6', // Light text
          lightText: '#9ca3af',// Subdued text
        }
      },
      fontFamily: {
        sans: ['Outfit', 'Inter', 'sans-serif'],
      }
    },
  },
  plugins: [],
}
