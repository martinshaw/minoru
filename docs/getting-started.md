# Getting started

Minoru adds a Filament panel, code-defined forms, and articles to a Laravel application.

## Requirements

- PHP 8.3 or newer
- Laravel 13
- Filament 5
- Laravel AI, when article SEO generation is enabled

## Install

```bash
composer require martinshaw/minoru
php artisan minoru:install
```

The install command publishes configuration and migrations, asks for the panel path and authentication mode, runs migrations, and generates frontend types when form classes already exist.

Create a panel user:

```bash
php artisan make:filament-user
```

Then open `/client`.

To let panel users manage accounts, declare the panel with `MinoruPlugin::make()->users()->passwordReset()`. See [Panel and authentication](panel.md).

## Next steps

- [Install wizard](install.md)
- [Panel and authentication](panel.md)
- [Forms](forms.md)
- [Response lifecycle](lifecycle.md)
- [Email forwarding](mail.md)
- [File uploads](files.md)
- [Articles](articles.md)
- [Frontend hooks](frontend.md), including the `MinoruArticle` and `MinoruForm` facades
- [Example application](example.md)
