/** @type {import('tailwindcss').Config} */
module.exports = {
    /**
     * Sibling packages render into this theme, so their views are scanned too:
     * a utility used only by a package view (a passport tab, an import screen)
     * is otherwise never generated and the class silently does nothing.
     */
    content: [
        "./src/Resources/**/*.blade.php",
        "./src/Resources/**/*.css",
        "./src/Resources/**/*.js",
        "../*/src/Resources/**/*.blade.php",
        "../*/src/Resources/**/*.js",
        // Our feature packages (pim-hub, symlinked in via the composer path repo).
        // DataGrid closures (PHP) emit markup with classes too.
        "../../../vendor/dekordom/*/src/**/*.php",
    ],

    theme: {
        container: {
            center: true,

            screens: {
                "2xl": "1920px",
            },

            padding: {
                DEFAULT: "16px",
            },
        },

        screens: {
            sm: "525px",
            md: "768px",
            lg: "1024px",
            xl: "1240px",
            "2xl": "1920px",
        },

        extend: {
            colors: {
                // Dekordom theme (UI.1): graphite surfaces + slate ramp (was violet).
                cherry: {
                    600: '#3A3D46',
                    700: '#2A2C33',
                    800: '#1C1D22',
                    900: '#24262C',
                },
                sky: {
                    500: '#0C8CE9',
                },
                unopim: {
                    'primary-50': '#F0F4F7',
                    'primary-100': '#E3EAEF',
                    'primary-200': '#CBD6DE',
                    'primary-400': '#8CA0B0',
                    'primary-500': '#5E7488',
                    'primary-600': '#2D4156',
                    'primary-700': '#233447',
                    'primary-900': '#141D27',
                    primary: '#2D4156',
                    'primary-base': '#2D4156',
                    'primary-hover': '#233447',
                    'primary-soft': '#F0F4F7',
                    'primary-page': '#F6F8FA',
                    'primary-muted': '#E3EAEF',
                    'primary-border': '#CBD6DE',
                    avatar: '#8CA0B0',
                    accent: '#EA2929',
                },

                /*
                 * Semantic design tokens. Values come from CSS custom properties
                 * (see assets/css/app.css :root / .dark) in `R G B` form so the
                 * `<alpha-value>` placeholder still lets `/opacity` modifiers work
                 * (e.g. `bg-success/10`). Prefer these over raw palette shades for
                 * intent-carrying UI (status, primary action, charts) — they are
                 * dark-mode aware and overridable by third parties via one CSS var.
                 */
                primary: {
                    DEFAULT: 'rgb(var(--c-primary-600) / <alpha-value>)',
                    50: 'rgb(var(--c-primary-50) / <alpha-value>)',
                    100: 'rgb(var(--c-primary-100) / <alpha-value>)',
                    200: 'rgb(var(--c-primary-200) / <alpha-value>)',
                    300: 'rgb(var(--c-primary-300) / <alpha-value>)',
                    400: 'rgb(var(--c-primary-400) / <alpha-value>)',
                    500: 'rgb(var(--c-primary-500) / <alpha-value>)',
                    600: 'rgb(var(--c-primary-600) / <alpha-value>)',
                    700: 'rgb(var(--c-primary-700) / <alpha-value>)',
                    800: 'rgb(var(--c-primary-800) / <alpha-value>)',
                    900: 'rgb(var(--c-primary-900) / <alpha-value>)',
                },
                'primary-hover': 'rgb(var(--c-primary-700) / <alpha-value>)',
                success: 'rgb(var(--c-success) / <alpha-value>)',
                warning: 'rgb(var(--c-warning) / <alpha-value>)',
                danger: 'rgb(var(--c-danger) / <alpha-value>)',
                info: 'rgb(var(--c-info) / <alpha-value>)',
            },

            fontFamily: {
                inter: ['Inter', 'system-ui', 'sans-serif'],
                icon: ['icomoon']
            }
        },
    },

    darkMode: 'class',

    plugins: [],

    safelist: [
        {
            pattern: /icon-/,
        }
    ]
};
