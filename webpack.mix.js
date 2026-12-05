const mix = require('laravel-mix');

mix
    //Global
    .sass('src/scss/admin.scss', 'css')
    .sass('src/scss/frontend.scss', 'css')
    .sass('src/scss/slider.scss', 'css')
    .js('src/js/app.js', 'js')
    .js('src/js/slider.js', 'js')
    .js('src/js/show-more.js', 'js')
    .js('src/js/admin.js', 'js')
    .js('src/js/widget-editor.js', 'js')
    .js('src/js/categories.js', 'js')
    .js('src/js/manage-reviews.js', 'js')
    .setPublicPath('assets');
