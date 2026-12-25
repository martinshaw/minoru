import { Head } from '@inertiajs/react';
import JournalSearch from '@/components/journal-search';
import StudioLayout from '@/layouts/studio-layout';
import { MinoruArticleSet } from '@/minoru';
import type { MinoruArticleMeta } from '@/minoru/articles/types';

export default function BlogSearch({ search, articles }: { search: string; articles: MinoruArticleMeta[] }) {
    return (
        <StudioLayout>
            <Head title="Search the journal" />
            <section className="mx-auto max-w-3xl px-6 py-16">
                <h1 className="font-serif text-5xl">Search</h1>
                <div className="mt-8">
                    <JournalSearch initial={search} />
                </div>
                <p className="mt-6 text-sm text-[#1c1915]/70">
                    {search === '' ? 'Enter a phrase to search published articles.' : `Results for “${search}”.`}
                </p>
                <div className="mt-8">
                    <MinoruArticleSet initial={articles} hrefFor={(article) => `/blog/${article.slug}`} />
                </div>
            </section>
        </StudioLayout>
    );
}
