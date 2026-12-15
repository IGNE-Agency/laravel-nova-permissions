<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Tests;

use Igne\NovaPermissions\NovaPermissionsServiceProvider;
use Igne\NovaPermissions\Permissions\ManagePermission;
use Igne\NovaPermissions\Roles\Contracts\RoleStore;
use Igne\NovaPermissions\Roles\StoredRole;
use Igne\NovaPermissions\Tests\Fixtures\Enums\Space;
use Igne\NovaPermissions\Tests\Fixtures\Nova\NovaServiceProvider;
use Igne\NovaPermissions\Tests\Fixtures\Post;
use Igne\NovaPermissions\Tests\Fixtures\User;
use Igne\Permissions\PermissionsServiceProvider;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use Inertia\ServiceProvider as InertiaServiceProvider;
use Laravel\Nova\Events\ServingNova;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Nova;
use Laravel\Nova\NovaCoreServiceProvider;
use Laravel\Nova\Testing\Concerns\InteractsWithNova;
use Orchestra\Testbench\TestCase as Orchestra;
use ReflectionClass;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Spatie\Permission\PermissionServiceProvider as SpatiePermissionServiceProvider;

/**
 * Runs the package on a bare Testbench app with Nova, laravel-permissions,
 * spatie/laravel-permission and a fixture Nova setup, in the provider order of
 * a real app: the packages register first, the app's Nova setup last.
 */
abstract class TestCase extends Orchestra
{
    use InteractsWithNova;

    /**
     * The group of tests that run as an app without spatie/laravel-permission.
     */
    public const string WITHOUT_SPATIE = 'without-spatie';

    protected function setUp(): void
    {
        parent::setUp();

        // Nova's assets are not built in the package, so the layout renders without them.
        $this->withoutMix();
    }

    /**
     * Nova keeps its registrations in static properties, which outlive the
     * test's app. Only Octane flushes them in a real app.
     */
    protected function tearDown(): void
    {
        Nova::flushState();
        Nova::$translations = [];

        parent::tearDown();
    }

    /**
     * @param  Application  $app
     * @return list<class-string<ServiceProvider>>
     */
    protected function getPackageProviders($app): array
    {
        return array_values(array_filter([
            PermissionsServiceProvider::class,
            \in_array(self::WITHOUT_SPATIE, $this->groups(), true) ? null : SpatiePermissionServiceProvider::class,
            NovaPermissionsServiceProvider::class,
            InertiaServiceProvider::class,
            NovaCoreServiceProvider::class,
            NovaServiceProvider::class,
        ]));
    }

    /**
     * @param  Application  $app
     */
    protected function defineEnvironment($app): void
    {
        tap($app->make(Repository::class), static function (Repository $config): void {
            $config->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
            $config->set('app.locale', 'en');
            $config->set('app.fallback_locale', 'en');
            $config->set('app.timezone', 'UTC');
            $config->set('auth.providers.users.model', User::class);
            $config->set('cache.default', 'array');
            $config->set('database.default', 'testing');
            $config->set('database.connections.testing', [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ]);
            $config->set('hashing.bcrypt.rounds', 4);
            $config->set('permissions.discover', []);
            $config->set('permissions.subjects', [...(array) $config->get('permissions.subjects', []), Post::class]);
            $config->set('permissions.spaces', Space::class);
            $config->set('session.driver', 'array');
        });
    }

    protected function defineDatabaseMigrations(): void
    {
        $this->loadLaravelMigrations();
        $this->loadMigrationsFrom(\dirname((string) (new ReflectionClass(Nova::class))->getFileName(), 2).'/database/migrations');

        if (! \in_array(self::WITHOUT_SPATIE, $this->groups(), true)) {
            $this->migrateSpatieTables();
        }
    }

    /**
     * Store every permission name for the web guard, as an app's seeder does.
     */
    protected function seedPermissions(): void
    {
        foreach (permissions()->all() as $name) {
            Permission::findOrCreate($name, 'web');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * A role in the store with the given permissions; seed the permissions first.
     */
    protected function role(string $name, string ...$permissionNames): StoredRole
    {
        $roleStore = $this->app->make(RoleStore::class);
        $role = $roleStore->create($name);
        $roleStore->grant($role, array_values($permissionNames));

        return $role;
    }

    /**
     * A role that may manage roles in the admin space.
     */
    protected function managerRole(string $name = 'Managers'): StoredRole
    {
        return $this->role($name, permission()->in(Space::ADMIN)->access(), $this->app->make(ManagePermission::class)->name(Space::ADMIN));
    }

    /**
     * A user that holds the roles.
     */
    protected function userWith(StoredRole ...$roles): User
    {
        $user = User::factory()->create();

        foreach ($roles as $role) {
            $this->app->make(RoleStore::class)->assign($user, $role);
        }

        return $user->fresh() ?? $user;
    }

    /**
     * Boot one of the package's providers again, after the test changed a binding or its config.
     *
     * @param  class-string<ServiceProvider>  $provider
     */
    protected function rebootProvider(string $provider): void
    {
        $instance = $this->app->getProvider($provider);

        if ($instance === null) {
            throw new \LogicException(\sprintf('The provider [%s] is not registered.', $provider));
        }

        $this->app->call([$instance, 'boot']);
    }

    /**
     * Dispatch Nova's serving event for a request by the user.
     */
    protected function serveNova(?User $user = null): NovaRequest
    {
        $request = NovaRequest::create('/nova');
        $request->setUserResolver(static fn (): ?User => $user);
        $this->app->instance(NovaRequest::class, $request);

        if ($user !== null) {
            $this->actingAs($user);
        }

        event(new ServingNova($this->app, $request));

        return $request;
    }

    private function migrateSpatieTables(): void
    {
        $migration = require \dirname(__DIR__).'/vendor/spatie/laravel-permission/database/migrations/create_permission_tables.php.stub';

        if (! $migration instanceof Migration || ! method_exists($migration, 'up')) {
            throw new RuntimeException('The spatie migration stub did not return a migration with an up() method.');
        }

        $migration->up();
    }
}
