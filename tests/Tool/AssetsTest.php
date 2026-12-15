<?php

declare(strict_types=1);

use Igne\NovaPermissions\Tests\Fixtures\User;
use Illuminate\Support\Facades\File;
use Laravel\Nova\Nova;

/**
 * @return array<string, string>
 */
function vueTranslations(string $locale): array
{
    return json_decode((string) file_get_contents(dirname(__DIR__, 2)."/lang/vue/{$locale}.json"), true);
}

/**
 * Every key the Vue sources pass to __().
 *
 * @return list<string>
 */
function vueTranslationKeys(): array
{
    $keys = [];

    foreach (File::allFiles(dirname(__DIR__, 2).'/resources/js') as $file) {
        preg_match_all("/__\\(\\s*(['\"])((?:\\\\.|(?!\\1).)*)\\1/s", $file->getContents(), $matches);
        $keys = [...$keys, ...array_map(static fn (string $key): string => stripslashes($key), $matches[2])];
    }

    return array_values(array_unique($keys));
}

afterEach(function (): void {
    File::delete(lang_path('vendor/nova-permissions/nl.json'));
});

it('registers the built script and stylesheet under a name that changes with the build', function (): void {
    $this->serveNova(User::factory()->create());

    $script = collect(Nova::$scripts)->first(static fn ($script): bool => str_starts_with($script->name(), 'nova-permissions-'));
    $style = collect(Nova::$styles)->first(static fn ($style): bool => str_starts_with($style->name(), 'nova-permissions-'));

    expect($script?->path())->toEndWith('/dist/js/nova-permissions.js')->toBeFile()
        ->and($script?->name())->toBe('nova-permissions-'.md5_file($script->path()))
        ->and($style?->path())->toEndWith('/dist/css/nova-permissions.css')->toBeFile()
        ->and($style?->name())->toBe('nova-permissions-'.md5_file($style->path()));
});

it('gives the Vue components the texts in the user\'s language', function (string $locale, string $text): void {
    app()->setLocale($locale);
    $this->serveNova(User::factory()->create());

    expect(Nova::allTranslations()['New role'])->toBe($text);
})->with([
    ['en', 'New role'],
    ['nl', 'Nieuwe rol'],
]);

it('lets the app\'s own Vue texts win over the package\'s', function (): void {
    File::ensureDirectoryExists(lang_path('vendor/nova-permissions'));
    File::put(lang_path('vendor/nova-permissions/nl.json'), json_encode(['New role' => 'Rol toevoegen']));
    app()->setLocale('nl');

    $this->serveNova(User::factory()->create());

    expect(Nova::allTranslations()['New role'])->toBe('Rol toevoegen')
        ->and(Nova::allTranslations()['Save'])->toBe('Opslaan');
});

it('translates every text of the Vue sources', function (string $locale): void {
    expect(vueTranslationKeys())->not->toBeEmpty()
        ->and(array_values(array_diff(vueTranslationKeys(), array_keys(vueTranslations($locale)))))->toBe([]);
})->with(['en', 'nl']);

it('keeps no texts the Vue sources do not use', function (string $locale): void {
    expect(array_values(array_diff(array_keys(vueTranslations($locale)), vueTranslationKeys())))->toBe([]);
})->with(['en', 'nl']);
