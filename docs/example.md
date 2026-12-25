# Example application

`apps/example` is a Northline studio site built with the Laravel React starter kit and Minoru only.

It includes five forms:

- `StudioContact` on the contact page
- `ProjectBrief` on the services page, with a file upload
- `NewsletterSignup` in the footer
- `CareerApplication` with its own from address
- `ClientFeedback` for signed-in clients

The journal lives at `/blog`. The homepage shows a short article set. An article page shows the article, related articles, and articles that share tags. Clicking a tag opens `/blog/search` with that tag selected. Search is at `/blog/search` and can filter by phrase, tag, or both. Seeded articles include one draft, which returns 404 on the public site.

Article types are `Journal` and `StudioNotes` under `app/Minoru/ArticleTypes`. The example setting `SiteTagline` lives under `app/Minoru/Settings` and stays private until the panel turns **Is private** off.

Seeded users:

- `editor@northline.studio` / `password` can sign in at `/client/login` and open `/client`. After signing in on the studio site, editors also get a Panel link in the header.
- `client@northline.studio` / `password` can use Client login and then open `/feedback`

The studio site is an Inertia app with an SSR entry. The Panel link is a normal hyperlink, so the browser loads the Filament panel as a full page.

The example panel declaration enables user management and password reset. The sidebar groups Forms, Articles, Settings, and System. Editors can open Users, settings, article types, articles, and tags in the panel.

## Upcoming

Pages are planned. This release ships Forms, Settings, Articles, the panel, and the generated frontend hooks.
