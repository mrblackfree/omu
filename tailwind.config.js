module.exports = {
  content: [
    "./public/**/*.php",
    "./studio/**/*.php",
    "./app/**/*.php",
    "./js/**/*.js",
    "./*.js"
  ],
  theme: {
    extend: {
      fontFamily: {
        sans: ["Inter", "sans-serif"]
      },
      colors: {
        dark: {
          900: "#0a0a0f",
          800: "#12121a",
          700: "#1a1a24",
          600: "#242430"
        },
        accent: {
          purple: "#8b5cf6",
          pink: "#ec4899",
          blue: "#3b82f6",
          cyan: "#06b6d4"
        }
      }
    }
  },
  plugins: []
};
