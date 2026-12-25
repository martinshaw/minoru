import { Head, Link } from '@inertiajs/react';
import JournalSearch from '@/components/journal-search';
import StudioLayout from '@/layouts/studio-layout';
import { MinoruArticleSet } from '@/minoru';
import type { MinoruArticleMeta } from '@/minoru/articles/types';

export default function Blog({ articles }: { articles: MinoruArticleMeta[] }) {
    return (
        <StudioLayout>
            <Head title="Journal" />
            <section className="mx-auto max-w-3xl px-6 py-16">
                <p className="text-sm uppercase tracking-[0.2em] text-[#c45c26]">Journal</p>
                <h1 className="mt-3 font-serif text-5xl">Notes from the studio floor.</h1>
                <div className="mt-8">
                    <JournalSearch />
                </div>
                <div className="mt-10">
                    <MinoruArticleSet initial={articles}>
                        {(article) => (
                            <article>
                                <h2 className="minoru-article-set__title">
                                    <Link className="minoru-article-set__link" href={`/blog/${article.slug}`}>
                                        {article.name}
                                    </Link>
                                </h2>
                                {article.seo.description ? <p className="minoru-article-set__description">{article.seo.description}</p> : null}
                                {article.tags.length > 0 ? (
                                    <p className="minoru-article-set__tags">{article.tags.map((tag) => tag.name).join(', ')}</p>
                                ) : null}
                            </article>
                        )}
                    </MinoruArticleSet>
                </div>
            </section>
        </StudioLayout>
    );
}
