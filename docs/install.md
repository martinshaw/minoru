# Install wizard

`php artisan minoru:install` is an interactive setup command.

It asks for:

- Panel path, default `client`
- Authentication UI: Filament login, or the application's own login route
- Auth guard
- Application login URL, when application authentication is selected
- Site name

The command publishes `config/minoru.php` and the package migrations, creates `app/Minoru/Forms`, migrates, syncs discovered forms, and runs `minoru:generate`. Article tables are included in those migrations, including the article UUID used by import and export. Create the first article type with `minoru:make:article-type` after install. An existing install should run `php artisan migrate` so current articles receive a UUID.

Use `--no-interaction` to accept the defaults.
