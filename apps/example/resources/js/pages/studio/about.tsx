import { Head } from '@inertiajs/react';
import StudioLayout from '@/layouts/studio-layout';

export default function About() {
    return (
        <StudioLayout>
            <Head title="About" />
            <section className="mx-auto max-w-3xl px-6 py-16">
                <h1 className="font-serif text-5xl">About</h1>
                <p className="mt-6 text-lg leading-8 text-[#1c1915]/80">
                    Northline is a small studio. We write, design, and build for organisations that need a public face and a working product, without separating the two.
                </p>
            </section>
        </StudioLayout>
    );
}
