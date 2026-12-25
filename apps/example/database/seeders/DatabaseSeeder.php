<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Minoru\Laravel\Articles\ArticleTypeRegistry;
use Minoru\Laravel\Forms\FormRegistry;
use Minoru\Laravel\Models\Article;
use Minoru\Laravel\Models\ArticleTag;
use Minoru\Laravel\Models\ArticleType;
use Minoru\Laravel\Models\FormResponse;
use Minoru\Laravel\Settings\SettingRegistry;
use Minoru\Laravel\Support\ArticleScaffolder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'editor@northline.studio'],
            [
                'name' => 'Northline Editor',
                'password' => 'password',
                'is_panel' => true,
                'email_verified_at' => now(),
            ],
        );

        $client = User::query()->updateOrCreate(
            ['email' => 'client@northline.studio'],
            [
                'name' => 'Harbour Client',
                'password' => 'password',
                'is_panel' => false,
                'email_verified_at' => now(),
            ],
        );

        app(FormRegistry::class)->sync();
        app(SettingRegistry::class)->sync();
        app(ArticleTypeRegistry::class)->sync();

        FormResponse::query()->firstOrCreate(
            ['form_name' => 'studio-contact', 'idempotency_key' => 'seed-contact'],
            [
                'data' => [
                    'name' => 'Priya Shah',
                    'email' => 'priya@harbour.example',
                    'topic' => 'new-project',
                    'message' => 'We need a booking flow for the spring timetable.',
                    'subscribe' => true,
                ],
            ],
        );

        $this->seedJournal();

        FormResponse::query()->firstOrCreate(
            ['form_name' => 'client-feedback', 'idempotency_key' => 'seed-feedback'],
            [
                'user_id' => $client->id,
                'data' => [
                    'rating' => 'good',
                    'comment' => 'The identity is landing well with the station teams.',
                    'follow_up' => false,
                ],
            ],
        );
    }

    protected function seedJournal(): void
    {
        $scaffolder = app(ArticleScaffolder::class);
        $editor = User::query()->where('email', 'editor@northline.studio')->first();

        $journal = ArticleType::query()->where('slug', 'journal')->firstOrFail();
        $notes = ArticleType::query()->where('slug', 'studio-notes')->firstOrFail();

        $scaffolder->scaffoldTypeTheme($journal);
        $scaffolder->scaffoldTypeTheme($notes);

        $tags = collect([
            'brand' => 'Brand',
            'product' => 'Product',
            'process' => 'Process',
            'writing' => 'Writing',
        ])->map(fn (string $name, string $slug) => ArticleTag::query()->firstOrCreate(
            ['slug' => $slug],
            ['name' => $name],
        ));

        $articles = [
            [
                'type' => $journal,
                'name' => 'The booking flow that finally felt local',
                'slug' => 'booking-flow-that-felt-local',
                'published_at' => now()->subDays(12),
                'tags' => ['product', 'process'],
                'theme' => true,
                'html' => '<p>Harbour Line asked for a booking flow that sounded like the stations, not like a generic ticket shop. We started with the words people already use on the platform, then drew the screens around those sentences.</p><p>The first prototype kept the timetable visible while a passenger chose a seat. That single decision removed most of the support questions from the pilot week.</p>',
                'seo' => [
                    'title' => 'A booking flow that felt local',
                    'description' => 'How Northline rebuilt the Harbour Line booking flow around the language of the stations.',
                    'keywords' => 'booking, product, harbour line',
                ],
            ],
            [
                'type' => $journal,
                'name' => 'Why the identity needed a quieter mark',
                'slug' => 'quieter-identity-mark',
                'published_at' => now()->subDays(20),
                'tags' => ['brand', 'writing'],
                'theme' => false,
                'html' => '<p>The previous mark shouted from every carriage door. The new one sits still, so the station name can do the work.</p><p>We tested it at night, in rain, and on a cracked phone screen. Quiet survived all three.</p>',
                'seo' => [
                    'title' => 'A quieter identity mark',
                    'description' => 'Northline on replacing a loud rail mark with one that lets the station name lead.',
                    'keywords' => 'identity, brand, rail',
                ],
            ],
            [
                'type' => $notes,
                'name' => 'A short note on writing interface copy',
                'slug' => 'writing-interface-copy',
                'published_at' => now()->subDays(4),
                'tags' => ['writing', 'product'],
                'theme' => false,
                'html' => '<p>Interface copy should sound like a person who has already done the task. If a label needs a second sentence, the screen is usually asking for too much.</p>',
                'seo' => [
                    'title' => 'Writing interface copy',
                    'description' => 'A studio note on labels that sound like someone who has already finished the task.',
                    'keywords' => 'copy, writing, product',
                ],
            ],
            [
                'type' => $notes,
                'name' => 'How we run a one-week critique',
                'slug' => 'one-week-critique',
                'published_at' => now()->subDays(8),
                'tags' => ['process'],
                'theme' => false,
                'html' => '<p>Every Thursday the studio pins the week’s work and asks one question: what would a passenger misunderstand? The answers become Monday’s list.</p>',
                'seo' => [
                    'title' => 'A one-week critique',
                    'description' => 'The Thursday critique Northline uses to catch misunderstandings before a launch.',
                    'keywords' => 'critique, process, studio',
                ],
            ],
            [
                'type' => $journal,
                'name' => 'Unpublished notes from the winter residency',
                'slug' => 'winter-residency-notes',
                'published_at' => null,
                'tags' => ['process', 'writing'],
                'theme' => false,
                'html' => '<p>These notes are still being edited and should not appear in the public journal.</p>',
                'seo' => [
                    'title' => 'Winter residency notes',
                    'description' => 'Draft notes from the winter residency.',
                    'keywords' => 'residency, draft',
                ],
            ],
        ];

        foreach ($articles as $item) {
            $article = Article::query()->updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'article_type_id' => $item['type']->id,
                    'name' => $item['name'],
                    'published_at' => $item['published_at'],
                    'author_id' => $editor?->id,
                    'seo' => $item['seo'],
                    'content' => $item['html'],
                ],
            );

            $article->tags()->sync($tags->only($item['tags'])->pluck('id'));

            if ($item['theme']) {
                $scaffolder->scaffoldArticleTheme($article->fresh(['type']));
            }
        }
    }
}
