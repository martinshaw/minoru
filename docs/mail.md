# Email forwarding

When a response is created, Minoru can forward it by email. Forwarding is queued by default.

Defaults come from `config/minoru.php` and the form base class:

- Recipients: `minoru.forms.mail.to`, then the application mail from address
- From address and name: package config, then Laravel `mail.from`
- Reply-to: the first email field on the response
- Template: `minoru::mail.forms.response-created`

A form class can override the addresses:

```php
public static function mailFrom(): string|array|null
{
    return 'careers@northline.studio';
}

public static function mailFromName(): ?string
{
    return 'Northline Careers';
}

public static function mailTo(): string|array|null
{
    return ['hello@northline.studio', 'jobs@northline.studio'];
}

public static function shouldForwardResponse(FormResponse $response): bool
{
    return true;
}
```

You can also override the subject, markdown view, or mailable. Mail failures are logged and do not roll back the stored response.

Publish the view with `php artisan vendor:publish --tag=minoru-views`.
