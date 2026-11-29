/**
 * Tailwind de la web pública (landing, marketing, blog, registro, pre-alta, legales).
 * Antes se generaba en el navegador con cdn.tailwindcss.com (desaconsejado en producción).
 * Compilar tras cambiar clases en las vistas: scripts/build-landing-css.sh
 */
module.exports = {
    content: [
        './resources/views/**/*.blade.php',
        './resources/js/landing/**/*.{js,jsx}',
        './app/**/*.php',
        './config/**/*.php',
        './public/js/landing-preview.js',
        './public/js/marketing-shell.js',
        './public/js/webnu-public-url-preview.js',
    ],
    plugins: [require('@tailwindcss/forms'), require('@tailwindcss/container-queries')],

    darkMode: "class",
    theme: {
        extend: {
            colors: {
                // Webnu brand manual
                "primary": "#003594",
                "primary-container": "#004AC6",
                "primary-fixed": "#dbe1ff",
                "primary-fixed-dim": "#b4c5ff",
                "on-primary": "#ffffff",
                "on-primary-container": "#ffffff",
                "secondary": "#a73a00",
                "secondary-container": "#fd651e",
                "on-secondary": "#ffffff",
                "on-secondary-container": "#ffffff",
                "tertiary": "#363d4f",
                "tertiary-container": "#4d5467",
                "text-main": "#141B2B",
                "text-muted": "#64748B",
                "on-surface": "#141B2B",
                "on-surface-variant": "#434654",
                "surface": "#f9f9ff",
                "background": "#f9f9ff",
                "surface-bright": "#f9f9ff",
                "surface-card": "#ffffff",
                "surface-alt": "#f9fafb",
                "surface-container-lowest": "#ffffff",
                "surface-container-low": "#f3f3f9",
                "surface-container": "#ededf3",
                "surface-container-high": "#e7e8ee",
                "surface-container-highest": "#e2e2e8",
                "outline": "#737685",
                "outline-variant": "#c3c6d6",
                "border-subtle": "#e5e7eb",
                "success-green": "#10B981",
                "error": "#ba1a1a",
            },
            borderRadius: {
                DEFAULT: "0.25rem",
                lg: "0.5rem",
                xl: "0.75rem",
                full: "9999px",
            },
            spacing: {
                "container-max": "1200px",
                "margin-mobile": "16px",
                "gutter": "24px",
                "section-gap": "48px",
            },
            fontFamily: {
                display: ["'Plus Jakarta Sans'", "system-ui", "sans-serif"],
                headline: ["'Plus Jakarta Sans'", "system-ui", "sans-serif"],
                body: ["Inter", "system-ui", "sans-serif"],
            },
            fontSize: {
                "headline-xl": ["clamp(2rem,5vw,3rem)", { lineHeight: "1.12", letterSpacing: "-0.02em", fontWeight: "800" }],
                "headline-lg": ["2rem", { lineHeight: "1.2", letterSpacing: "-0.01em", fontWeight: "700" }],
                "headline-md": ["1.5rem", { lineHeight: "1.3", fontWeight: "700" }],
                "headline-sm": ["1.25rem", { lineHeight: "1.4", fontWeight: "700" }],
                "body-lg": ["1.125rem", { lineHeight: "1.65", fontWeight: "400" }],
                "body-md": ["1rem", { lineHeight: "1.5", fontWeight: "400" }],
                "label-md": ["0.875rem", { lineHeight: "1.4", fontWeight: "500" }],
                "label-sm": ["0.75rem", { lineHeight: "1.3", fontWeight: "600" }],
            },
        },
    },
};
