import { Head, Link } from '@inertiajs/react';
import StudioLayout from '@/layouts/studio-layout';

export default function Home() {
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
        </StudioLayout>
    );
}
