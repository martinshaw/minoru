# Example application

`apps/example` is a Northline studio site built with the Laravel React starter kit and Minoru only.

It includes five forms:

- `StudioContact` on the contact page
- `ProjectBrief` on the services page, with a file upload
- `NewsletterSignup` in the footer
- `CareerApplication` with its own from address
- `ClientFeedback` for signed-in clients

Seeded users:

- `editor@northline.studio` / `password` can sign in at `/minoru/login` and open `/minoru`
- `client@northline.studio` / `password` can use Client login and then open `/client`

The example panel declaration enables user management and password reset. Editors can open Users in the panel, create accounts, and reset passwords.

## Upcoming

Pages and Articles are planned. This release ships Forms, the panel, and the generated frontend hooks.
