<?php

namespace BrunosCode\FilamentLivePreview\Tests;

use BrunosCode\FilamentLivePreview\FilamentLivePreviewServiceProvider;
use BrunosCode\FilamentLivePreview\Tests\Fixtures\Filament\AdminPanelProvider;
use BrunosCode\FilamentLivePreview\Tests\Fixtures\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Orchestra\Testbench\TestCase as Orchestra;

class TestCase extends Orchestra
{
    protected $enablesPackageDiscoveries = true;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(self::user('admin@example.com'));
    }

    public static function user(string $email): User
    {
        return User::query()->create(['name' => 'Admin', 'email' => $email, 'password' => 'secret']);
    }

    /**
     * @return list<class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [FilamentLivePreviewServiceProvider::class, AdminPanelProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
        $app['config']->set('database.default', 'testing');
        $app['config']->set('cache.default', 'array');
        $app['config']->set('view.paths', [__DIR__.'/Fixtures/views']);
        $app['config']->set('filament-live-preview.locales', ['en' => 'English', 'it' => 'Italiano']);
        $app['view']->addNamespace('fixtures', __DIR__.'/Fixtures/views');
    }

    protected function defineDatabaseMigrations(): void
    {
        self::createTables();
    }

    public static function createTables(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('body')->nullable();
            $table->string('image')->nullable();
            $table->timestamps();
        });

        Schema::create('sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('page_id');
            $table->string('title');
            $table->timestamps();
        });
    }
}
