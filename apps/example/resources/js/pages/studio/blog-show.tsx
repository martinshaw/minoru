import { Head } from '@inertiajs/react';
import StudioLayout from '@/layouts/studio-layout';
import { MinoruArticle, MinoruArticleSet } from '@/minoru';
import type { MinoruArticle as MinoruArticleData, MinoruArticleMeta } from '@/minoru/articles/types';

export default function BlogShow({
    article,
    related,
    tagged,
}: {
    article: MinoruArticleData;
    related: MinoruArticleMeta[];
    tagged: MinoruArticleMeta[];
}) {
    return (
        <StudioLayout>
            <Head title={article.seo.title || article.name}>
                {article.seo.description ? <meta name="description" content={article.seo.description} /> : null}
            </Head>
            <section className="mx-auto max-w-3xl px-6 py-16">
                <MinoruArticle
                    slug={article.slug}
                    initial={article}
                    tagHref={(tag) => `/blog/search?tag=${encodeURIComponent(tag.slug)}`}
                />
                {related.length > 0 ? (
                    <div className="mt-16">
                        <h2 className="font-serif text-3xl">Related articles</h2>
                        <div className="mt-6">
                            <MinoruArticleSet initial={related} hrefFor={(item) => `/blog/${item.slug}`} />
                        </div>
                    </div>
                ) : null}
                {tagged.length > 0 ? (
                    <div className="mt-12">
                        <h2 className="font-serif text-3xl">Articles with the same tags</h2>
                        <div className="mt-6">
                            <MinoruArticleSet initial={tagged} hrefFor={(item) => `/blog/${item.slug}`} />
                        </div>
                    </div>
                ) : null}
            </section>
        </StudioLayout>
    );
}
