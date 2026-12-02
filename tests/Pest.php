<?php

use Filament\Facades\Filament;
use Filament\Grafite\Tests\Support\TestUser;
use Filament\Grafite\Tests\TestCase;
use Filament\Grafite\Themes\ThemeValues;

uses(TestCase::class)->in(__DIR__.'/Feature');

function signIn(string $name = 'Helena Macuácua'): TestUser
{
    $user = TestUser::query()->create(['name' => $name, 'email' => fake()->unique()->safeEmail()]);

    auth()->login($user);
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    return $user;
}

/**
 * The editor's state for a navy theme that passes every check.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function navyState(array $overrides = []): array
{
    $light = ['primary' => '#1e3a5f', 'secondary' => '#0e7490', 'bar' => '#0f2a4a', 'page' => '#ffffff', 'cards' => 'raised'];

    $state = array_replace_recursive([
        'name' => 'Marinho',
        'in_appearance' => true,
        'light' => $light,
        'dark' => ThemeValues::deriveDark($light),
        'panels' => ['admin'],
        'background' => null,
        'logos' => ['light' => null, 'dark' => null],
    ], $overrides);

    // A list replaces the list it overrides, empty ones included.
    foreach ($overrides as $key => $value) {
        if (is_array($value) && array_is_list($value)) {
            $state[$key] = $value;
        }
    }

    return $state;
}
