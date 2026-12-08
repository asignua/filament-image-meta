<?php

declare(strict_types=1);

namespace Asignua\FilamentImageMeta\Tests;

use Asignua\FilamentImageMeta\ImageMetaServiceProvider;
use BladeUI\Heroicons\BladeHeroiconsServiceProvider;
use BladeUI\Icons\BladeIconsServiceProvider;
use Carbon\CarbonImmutable;
use Filament\Actions\ActionsServiceProvider;
use Filament\Facades\Filament;
use Filament\FilamentServiceProvider;
use Filament\Forms\FormsServiceProvider;
use Filament\Infolists\InfolistsServiceProvider;
use Filament\Notifications\NotificationsServiceProvider;
use Filament\Schemas\SchemasServiceProvider;
use Filament\Support\SupportServiceProvider;
use Filament\Tables\TablesServiceProvider;
use Filament\Widgets\WidgetsServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use RyanChandler\BladeCaptureDirective\BladeCaptureDirectiveServiceProvider;
use Spatie\MediaLibrary\MediaLibraryServiceProvider;
use Workbench\App\Models\User;
use Workbench\App\Providers\AdminPanelProvider;

abstract class TestCase extends Orchestra
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        parent::tearDown();

        Date::useDefault();
    }

    protected function setUp(): void
    {
        // Apps may opt into immutable dates; CI runs the suite that way too.
        if (getenv('FILAMENT_TEST_IMMUTABLE_DATES') === '1') {
            Date::use(CarbonImmutable::class);
        }

        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->actingAs(User::factory()->create());
    }

    protected function getPackageProviders($app): array
    {
        return [
            ActionsServiceProvider::class,
            BladeCaptureDirectiveServiceProvider::class,
            BladeHeroiconsServiceProvider::class,
            BladeIconsServiceProvider::class,
            FilamentServiceProvider::class,
            FormsServiceProvider::class,
            InfolistsServiceProvider::class,
            LivewireServiceProvider::class,
            // spatie/laravel-medialibrary is only suggested: one CI job runs without it.
            ...(self::hasMediaLibrary() ? [MediaLibraryServiceProvider::class] : []),
            NotificationsServiceProvider::class,
            SchemasServiceProvider::class,
            SupportServiceProvider::class,
            TablesServiceProvider::class,
            WidgetsServiceProvider::class,
            ImageMetaServiceProvider::class,
            AdminPanelProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
        $app['config']->set('app.url', 'https://site.test');
        $app['config']->set('database.default', 'testing');
        $app['config']->set('auth.providers.users.model', User::class);
        $app['config']->set('view.paths', [...(array) $app['config']->get('view.paths'), __DIR__.'/../workbench/resources/views']);
        $app['config']->set('filesystems.disks.public.root', sys_get_temp_dir().'/image-meta-tests/public');
        $app['config']->set('filament.default_filesystem_disk', 'public');
        $app['config']->set('media-library.disk_name', 'public');
    }

    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../workbench/database/migrations');

        if (self::hasMediaLibrary()) {
            (include __DIR__.'/../vendor/spatie/laravel-medialibrary/database/migrations/create_media_table.php.stub')->up();
        }
    }

    public static function hasMediaLibrary(): bool
    {
        return class_exists(MediaLibraryServiceProvider::class);
    }

    protected function requireMediaLibrary(): void
    {
        if (!self::hasMediaLibrary()) {
            $this->markTestSkipped('spatie/laravel-medialibrary is not installed.');
        }
    }
}
