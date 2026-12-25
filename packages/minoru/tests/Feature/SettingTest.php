<?php

use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use Minoru\Laravel\Facades\MinoruSetting;
use Minoru\Laravel\Filament\Resources\Settings\Pages\EditSetting;
use Minoru\Laravel\Filament\Resources\Settings\Pages\ListSettings;
use Minoru\Laravel\Filament\Resources\Settings\SettingResource;
use Minoru\Laravel\Models\SettingRecord;
use Minoru\Laravel\Models\SettingValue;
use Minoru\Laravel\Settings\SettingRegistry;
use Minoru\Laravel\Tests\Fixtures\User;

function settingEditor(): User
{
    return User::query()->create([
        'name' => 'Editor',
        'email' => 'editor@example.test',
        'password' => 'password',
        'panel' => true,
    ]);
}

it('discovers configured setting classes and syncs them', function () {
    expect(app(SettingRegistry::class)->hasSettings())->toBeTrue()
        ->and(SettingRecord::query()->pluck('slug')->all())->toContain('site-name', 'public-tagline');
});

it('hides the settings navigation when no setting classes exist', function () {
    config(['minoru.settings.classes' => []]);
    app()->forgetInstance(SettingRegistry::class);

    expect(app(SettingRegistry::class)->hasSettings())->toBeFalse()
        ->and(SettingResource::shouldRegisterNavigation())->toBeFalse();
});

it('reads the class default until an override is saved', function () {
    expect(MinoruSetting::get('site-name'))->toBe('Northline')
        ->and(MinoruSetting::has('site-name'))->toBeTrue()
        ->and(MinoruSetting::all())->toHaveKeys(['site-name', 'public-tagline']);

    $definition = app(SettingRegistry::class)->definition('site-name');
    $definition->saveOverride('Studio', false);

    expect(MinoruSetting::get('site-name'))->toBe('Studio')
        ->and($definition->overridden())->toBeTrue()
        ->and($definition->isPrivate())->toBeFalse();

    $definition->reset();

    expect(MinoruSetting::get('site-name'))->toBe('Northline')
        ->and(app(SettingRegistry::class)->definition('site-name')->isPrivate())->toBeTrue()
        ->and(SettingValue::query()->where('slug', 'site-name')->exists())->toBeFalse();
});

it('omits private settings from the public api', function () {
    $this->getJson('/minoru/settings')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.slug', 'public-tagline')
        ->assertJsonPath('data.0.value', 'Quiet studio');

    $this->getJson('/minoru/settings/site-name')->assertNotFound();
    $this->getJson('/minoru/settings/public-tagline')
        ->assertOk()
        ->assertJsonPath('slug', 'public-tagline')
        ->assertJsonPath('name', 'Public tagline')
        ->assertJsonPath('value', 'Quiet studio');

    app(SettingRegistry::class)->definition('site-name')->saveOverride('Studio', false);

    $this->getJson('/minoru/settings/site-name')
        ->assertOk()
        ->assertJsonPath('value', 'Studio');
});

it('saves a panel override and resets it to the class default', function () {
    $editor = settingEditor();
    $this->actingAs($editor);

    $record = SettingRecord::query()->where('slug', 'site-name')->firstOrFail();

    Livewire::test(EditSetting::class, ['record' => $record->getRouteKey()])
        ->assertFormSet([
            'name' => 'Site name',
            'slug' => 'site-name',
            'value_string' => 'Northline',
            'is_private' => true,
        ])
        ->fillForm([
            'value_string' => 'Harbour',
            'is_private' => false,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(MinoruSetting::get('site-name'))->toBe('Harbour');

    $this->getJson('/minoru/settings/site-name')
        ->assertOk()
        ->assertJsonPath('value', 'Harbour');

    Livewire::test(ListSettings::class)
        ->assertSee('Reset to default')
        ->callAction(TestAction::make('reset')->table($record));

    expect(MinoruSetting::get('site-name'))->toBe('Northline')
        ->and(app(SettingRegistry::class)->definition('site-name')->isPrivate())->toBeTrue();

    $this->getJson('/minoru/settings/site-name')->assertNotFound();
});

it('lists settings for a panel user', function () {
    $this->actingAs(settingEditor())
        ->get('/client/settings')
        ->assertOk()
        ->assertSee('Settings')
        ->assertSee('Site name')
        ->assertSee('site-name');
});

it('scaffolds a setting class', function () {
    $directory = sys_get_temp_dir().'/minoru-settings-'.uniqid();
    config([
        'minoru.settings.discover_in' => $directory,
        'minoru.settings.discover_namespace' => 'Minoru\\Laravel\\Tests\\GeneratedSettings',
        'minoru.settings.classes' => [],
        'minoru.frontend.output' => $directory.'/js',
    ]);
    app()->forgetInstance(SettingRegistry::class);

    $this->artisan('minoru:make:setting', ['name' => 'SiteName'])->assertSuccessful();

    expect(File::get($directory.'/SiteName.php'))
        ->toContain('class SiteName extends Setting')
        ->toContain("return 'site-name'");

    File::deleteDirectory($directory);
});
