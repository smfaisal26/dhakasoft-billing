/** Tailwind 3, the version the pages were designed with. `npm run css` reads this file. */
export default {
    content: [
        './resources/views/**/*.blade.php',
        './app/**/*.php',
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/tailwind.blade.php',
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/simple-tailwind.blade.php',
    ],
    theme: {
        extend: {
            colors: {
                indigo: {
                    600: 'rgb(var(--indigo-600) / <alpha-value>)',
                    700: 'rgb(var(--indigo-700) / <alpha-value>)',
                },
            },
        },
    },
};
