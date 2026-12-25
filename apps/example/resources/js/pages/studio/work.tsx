import { Head, Link } from '@inertiajs/react';
import StudioLayout from '@/layouts/studio-layout';

const projects = [
    { name: 'Harbour Line', detail: 'A coastal rail identity and booking flow.' },
    { name: 'Field Notes', detail: 'An editorial product for independent researchers.' },
    { name: 'Marrow', detail: 'Packaging and a wholesale site for a neighbourhood bakery.' },
];

export default function Work() {
    return (
        <StudioLayout>
            <Head title="Work" />
            <section className="mx-auto max-w-6xl px-6 py-16">
                <h1 className="font-serif text-5xl">Work</h1>
                <div className="mt-10 grid gap-6">
                    {projects.map((project) => (
                        <article key={project.name} className="border-b border-[#1c1915]/10 pb-6">
                            <h2 className="font-serif text-3xl">{project.name}</h2>
                            <p className="mt-2 text-[#1c1915]/70">{project.detail}</p>
                        </article>
                    ))}
                </div>
                <Link href="/services" className="mt-8 inline-flex text-sm underline">Share a brief for your project</Link>
            </section>
        </StudioLayout>
    );
}
