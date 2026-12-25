import { Head, Link } from '@inertiajs/react';
import StudioLayout from '@/layouts/studio-layout';
import { MinoruArticleSet } from '@/minoru';
import type { MinoruArticleMeta } from '@/minoru/articles/types';

export default function Home({ articles = [] }: { articles?: MinoruArticleMeta[] }) {
    return (
        <StudioLayout>
            <Head title="Northline" />
            <section className="mx-auto grid max-w-6xl gap-10 px-6 py-20 md:grid-cols-2 md:items-end">
                <div>
                    <p className="text-sm uppercase tracking-[0.2em] text-[#c45c26]">Independent studio</p>
                    <h1 className="mt-4 font-serif text-5xl leading-tight md:text-6xl">Brand and product work with a clear point of view.</h1>
                </div>
                <div className="space-y-6 text-lg text-[#1c1915]/80">
                    <p>Northline partners with teams who want the story and the interface to feel like the same decision.</p>
                    <Link href="/contact" className="inline-flex rounded-full bg-[#1c1915] px-5 py-3 text-sm text-[#f4efe6]">
                        Start a conversation
                    </Link>
                </div>
            </section>
            {articles.length > 0 ? (
                <section className="mx-auto max-w-6xl px-6 pb-20">
                    <div className="flex items-end justify-between gap-4">
                        <h2 className="font-serif text-4xl">From the journal</h2>
                        <Link href="/blog" className="text-sm hover:underline">
                            All articles
                        </Link>
                    </div>
                    <div className="mt-8">
                        <MinoruArticleSet initial={articles} hrefFor={(article) => `/blog/${article.slug}`} />
                    </div>
                </section>
            ) : null}
        </StudioLayout>
    );
}
