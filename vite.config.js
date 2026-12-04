import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css', 
                'resources/js/app.js',
                'resources/css/admin.css',
                'resources/css/auth.css',
                'resources/js/auth.js',
                'resources/js/main1.js',
                'resources/js/homepage.js',
                'resources/js/software-solutions.js',
                'resources/js/business-services.js',
                'resources/css/business-services.css',
                'resources/js/service-editor.js',
                'resources/js/admin.js',
                'resources/css/style.css',
                'resources/css/about.css',
                'resources/css/newsroom.css',
                'resources/js/newsroom.js',
                'resources/css/recruitment.css',
                'resources/js/recruitment.js',
                'resources/css/contact-centre.css',
                'resources/js/contact-centre.js',
                'resources/css/recaptcha.css',
                'resources/js/recaptcha.js',
                'resources/js/about.js',
                'resources/js/corporate-profile.js',
            ],
            refresh: true,
        }),
    ],
});
