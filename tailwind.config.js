import preset from './vendor/filament/support/tailwind.config.preset'
import colors from 'tailwindcss/colors'

export default {
    presets: [preset],
    content: [
        './app/Filament/**/*.php',
        './resources/views/**/*.blade.php',
        './vendor/filament/**/*.blade.php',
        "./resources/**/*.blade.php",
        "./resources/**/*.js",
        "./resources/**/*.vue",
        'node_modules/preline/dist/*.js',
    ],
    theme: {
        extend: {
            colors: {
                sidebar: {
                    DEFAULT: colors.yellow['500'], // Warna kuning utama sidebar
                    hover: colors.yellow['400'],  // Warna kuning saat hover
                },
                danger: colors.red,
                gray: colors.zinc,
                info: colors.blue,
                primary: colors.indigo,
                success: colors.emerald,
                warning: colors.orange,
            },
        },
    },
    plugins: [
        require('@tailwindcss/forms'),
        require('@tailwindcss/typography'),
        require('preline/plugin'),
    ],
}
