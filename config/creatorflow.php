<?php

return [

    /*
    | Interface languages. "dir" drives the <html dir> attribute.
    | Arabic is the default (APP_LOCALE=ar).
    */
    'ui_locales' => [
        'ar' => ['name' => 'العربية', 'dir' => 'rtl', 'code' => 'AR'],
        'fr' => ['name' => 'Français', 'dir' => 'ltr', 'code' => 'FR'],
        'en' => ['name' => 'English', 'dir' => 'ltr', 'code' => 'EN'],
    ],

    /*
    | Languages available for generated content (independent of UI).
    | "ary" = Moroccan Darija. "script" is the default writing system;
    | Latin-script Darija (Arabizi) is reserved for later ("latn").
    */
    'content_languages' => [
        'ar'  => ['dir' => 'rtl', 'html_lang' => 'ar',    'script' => 'arab'],
        'ary' => ['dir' => 'rtl', 'html_lang' => 'ar-MA', 'script' => 'arab', 'scripts_available' => ['arab']],
        'fr'  => ['dir' => 'ltr', 'html_lang' => 'fr',    'script' => 'latn'],
        'en'  => ['dir' => 'ltr', 'html_lang' => 'en',    'script' => 'latn'],
    ],

    /*
    | Credits (placeholder values, all configurable).
    */
    'credits' => [
        'signup_grant' => (int) env('CREDITS_SIGNUP_GRANT', 10),
        'cost_generate_set' => (int) env('CREDITS_COST_GENERATE_SET', 1),
        'cost_regenerate_one' => (int) env('CREDITS_COST_REGENERATE_ONE', 1),
        'cost_edit_text' => (int) env('CREDITS_COST_EDIT_TEXT', 0),
        'cost_download' => (int) env('CREDITS_COST_DOWNLOAD', 0),
    ],

    /*
    | Output formats per platform (pixels).
    */
    'formats' => [
        'portrait' => ['w' => 1080, 'h' => 1350],
        'square' => ['w' => 1080, 'h' => 1080],
        'story' => ['w' => 1080, 'h' => 1920],
    ],
    'platforms' => [
        'instagram' => ['formats' => ['portrait', 'square', 'story'], 'default' => 'portrait'],
        'facebook' => ['formats' => ['square', 'portrait', 'story'], 'default' => 'square'],
    ],

    /*
    | Phase 2 only: static prototype screens backed by demo data.
    */
    'prototype' => (bool) env('CREATORFLOW_PROTOTYPE', true),
];
