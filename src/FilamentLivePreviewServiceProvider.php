<?php

namespace BrunosCode\FilamentLivePreview;

use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class FilamentLivePreviewServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('filament-live-preview')
            ->hasConfigFile()
            ->hasViews()
            ->hasTranslations();
    }
}
