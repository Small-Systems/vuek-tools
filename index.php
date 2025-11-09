<?php

load([
    'SmallSystems\\Vuek\\VuekTools' => 'classes/Tools.php',
], __DIR__);

\Kirby\Cms\App::plugin('smallsystems/vuek-tools', [
    'blueprints' => [
        'fields/vuek-menu' => __DIR__ . '/blueprints/menu.yml',
    ],
    'snippets' => [
        'vuek-tools/seo' => __DIR__ . '/snippets/seo.php',
        'vuek-tools/menu' => __DIR__ . '/snippets/menu.php',
    ]
]);

if (!function_exists('vuekTools')) {
    /**
     * Returns the Vue instance
     */
    function vuekTools(): \SmallSystems\Vuek\VuekTools {
        return \SmallSystems\Vuek\VuekTools::instance();
    }
}
