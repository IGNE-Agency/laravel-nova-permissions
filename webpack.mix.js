let mix = require('laravel-mix')
let NovaExtension = require('laravel-nova-devtool')

mix.extend('nova', new NovaExtension())

mix
  .setPublicPath('dist')
  .disableNotifications()
  .js('resources/js/nova-permissions.js', 'js')
  .css('resources/css/nova-permissions.css', 'css')
  .vue({ version: 3 })
  .nova('igne-agency/laravel-nova-permissions')
