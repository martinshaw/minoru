<?php

use Illuminate\Support\Facades\File;
use Minoru\Laravel\Forms\FormDefinition;
use Minoru\Laravel\Tests\Fixtures\Forms\ContactForm;

it('generates typed hooks for discovered forms', function () {
    $output = sys_get_temp_dir().'/minoru-frontend-'.uniqid();
    config(['minoru.frontend.output' => $output]);

    $this->artisan('minoru:generate')->assertSuccessful();

    expect(File::exists($output.'/hooks/useContactForm.ts'))->toBeFalse()
        ->and(File::get($output.'/hooks/useMinoruForm.ts'))
        ->toContain('export function useMinoruForm')
        ->toContain("'contact': ContactData")
        ->toContain("export function useMinoruForm(slug: 'contact'")
        ->toContain("from '@inertiajs/react'")
        ->and(File::get($output.'/forms/career-application.ts'))
        ->toContain('resume: File | null')
        ->toContain('MinoruStoredFile')
        ->toContain("slug: 'career-application'")
        ->and(File::get($output.'/hooks/useMinoruForm.ts'))
        ->toContain("bindForm('career-application'")
        ->toContain(', true)')
        ->toContain('clearErrors: form.clearErrors')
        ->and(File::get($output.'/runtime.ts'))
        ->toContain('options.clearErrors?.()')
        ->and(File::get($output.'/hooks/useMinoruSetting.ts'))
        ->toContain('export function useMinoruSetting')
        ->toContain("'site-name'")
        ->toContain("'public-tagline'")
        ->and(File::get($output.'/index.ts'))
        ->toContain('useMinoruSetting');

    File::deleteDirectory($output);
});

it('scaffolds a form class', function () {
    $directory = sys_get_temp_dir().'/minoru-forms-'.uniqid();
    config([
        'minoru.forms.discover_in' => $directory,
        'minoru.forms.discover_namespace' => 'Minoru\\Laravel\\Tests\\Generated',
        'minoru.forms.classes' => [],
        'minoru.frontend.output' => $directory.'/js',
    ]);

    $this->artisan('minoru:make:form', ['name' => 'StudioContact'])->assertSuccessful();

    expect(File::get($directory.'/StudioContact.php'))
        ->toContain('class StudioContact extends Form')
        ->toContain('function slug()')
        ->toContain("return 'studio-contact'");

    File::deleteDirectory($directory);
});

it('reports discovered forms', function () {
    $this->artisan('minoru:info')
        ->expectsOutputToContain('contact')
        ->assertSuccessful();
});

it('keeps contact defaults available to commands', function () {
    $definition = FormDefinition::forClass(ContactForm::class);

    expect(ContactForm::slug())->toBe('contact')
        ->and($definition->name())->toBe('Contact')
        ->and($definition->singularName())->toBe('Contact')
        ->and($definition->pluralName())->toBe('Contacts');
});
