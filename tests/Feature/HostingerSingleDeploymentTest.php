<?php

use Illuminate\Support\Facades\Storage;

test('public uploads can use the web root without changing private storage', function () {
    $originalPublicPath = app()->publicPath();
    $publicPath = storage_path('framework/testing/hostinger-public');

    try {
        app()->usePublicPath($publicPath);
        putenv('PUBLIC_UPLOADS_IN_WEBROOT=true');
        $_ENV['PUBLIC_UPLOADS_IN_WEBROOT'] = 'true';
        $configuration = require base_path('config/filesystems.php');

        expect($configuration['disks']['public']['root'])->toBe($publicPath.DIRECTORY_SEPARATOR.'storage')
            ->and($configuration['disks']['local']['root'])->toBe(storage_path('app/private'));
    } finally {
        app()->usePublicPath($originalPublicPath);
        putenv('PUBLIC_UPLOADS_IN_WEBROOT');
        unset($_ENV['PUBLIC_UPLOADS_IN_WEBROOT']);
        Storage::forgetDisk('public');
    }
});
