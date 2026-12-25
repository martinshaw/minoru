import { Head, Link } from '@inertiajs/react';
import JournalSearch from '@/components/journal-search';
import StudioLayout from '@/layouts/studio-layout';
import { MinoruArticleSet } from '@/minoru';
import type { MinoruArticleMeta, MinoruArticleTagRef } from '@/minoru/articles/types';

function searchHref(search: string, tag: string): string {
    const params = new URLSearchParams();

    if (search !== '') {
        params.set('q', search);
    }

    if (tag !== '') {
        params.set('tag', tag);
    }

    const query = params.toString();

    return query === '' ? '/blog/search' : `/blog/search?${query}`;
}

export default function BlogSearch({
    search,
    tag,
    tags,
    articles,
}: {
    search: string;
    tag: string;
    tags: MinoruArticleTagRef[];
    articles: MinoruArticleMeta[];
}) {
    const selected = tags.find((item) => item.slug === tag);
    const summary =
        search === '' && tag === ''
            ? 'Enter a phrase or choose a tag to search published articles.'
            : [
                  search === '' ? null : `Results for “${search}”`,
                  tag === '' ? null : `tagged ${selected?.name ?? tag}`,
              ]
                  .filter(Boolean)
                  .join(', ') + '.';

    return (
        <StudioLayout>
            <Head title="Search the journal" />
            <section className="mx-auto max-w-3xl px-6 py-16">
                <h1 className="font-serif text-5xl">Search</h1>
                <div className="mt-8">
                    <JournalSearch initial={search} tag={tag} />
                </div>
                <div className="mt-6 flex flex-wrap gap-2" aria-label="Filter by tag">
                    <Link
                        href={searchHref(search, '')}
                        className={`rounded-full px-3 py-1 text-sm ${tag === '' ? 'bg-[#1c1915] text-[#f4efe6]' : 'border border-[#1c1915]/20'}`}
                    >
                        All tags
                    </Link>
                    {tags.map((item) => (
                        <Link
                            key={item.slug}
                            href={searchHref(search, item.slug)}
                            className={`rounded-full px-3 py-1 text-sm ${tag === item.slug ? 'bg-[#1c1915] text-[#f4efe6]' : 'border border-[#1c1915]/20'}`}
                        >
                            {item.name}
                        </Link>
                    ))}
                </div>
                <p className="mt-6 text-sm text-[#1c1915]/70">{summary}</p>
                <div className="mt-8">
                    <MinoruArticleSet initial={articles} hrefFor={(article) => `/blog/${article.slug}`} />
                </div>
            </section>
        </StudioLayout>
    );
}
