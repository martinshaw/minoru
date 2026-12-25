import { Head } from '@inertiajs/react';
import { FormEvent, useState } from 'react';
import StudioLayout from '@/layouts/studio-layout';
import { useCareerApplicationForm } from '@/minoru';

export default function Careers() {
    const form = useCareerApplicationForm();
    const [sent, setSent] = useState(false);

    async function submit(event: FormEvent) {
        event.preventDefault();
        const result = await form.create();
        if (result.ok) {
            setSent(true);
        }
    }

    return (
        <StudioLayout>
            <Head title="Careers" />
            <section className="mx-auto max-w-2xl px-6 py-16">
                <h1 className="font-serif text-5xl">Careers</h1>
                <p className="mt-4 text-[#1c1915]/75">We hire slowly, for designers, engineers, and producers who like finished work.</p>
                <form onSubmit={submit} className="mt-8 grid gap-4">
                    {sent && <p className="text-sm text-green-800">Application received.</p>}
                    <label className="grid gap-1 text-sm">
                        Name
                        <input id="career-name" className="rounded-md border bg-white px-3 py-2" value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} />
                    </label>
                    <label className="grid gap-1 text-sm">
                        Email
                        <input id="career-email" className="rounded-md border bg-white px-3 py-2" type="email" value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} />
                    </label>
                    <label className="grid gap-1 text-sm">
                        Role
                        <select id="career-role" className="rounded-md border bg-white px-3 py-2" value={form.data.role} onChange={(e) => form.setData('role', e.target.value)}>
                            <option value="">Choose a role</option>
                            <option value="designer">Designer</option>
                            <option value="engineer">Engineer</option>
                            <option value="producer">Producer</option>
                        </select>
                    </label>
                    <label className="grid gap-1 text-sm">
                        Note
                        <textarea id="career-note" className="rounded-md border bg-white px-3 py-2" value={form.data.note} onChange={(e) => form.setData('note', e.target.value)} />
                    </label>
                    <label className="grid gap-1 text-sm">
                        CV
                        <input id="career-cv" className="rounded-md border bg-white px-3 py-2" type="file" accept=".pdf,.txt" onChange={(e) => form.setData('cv', e.target.files?.[0] ?? null)} />
                    </label>
                    {Object.values(form.errors).map((error) => (
                        <p key={error} className="text-sm text-red-700">{error}</p>
                    ))}
                    <button className="self-start rounded-full bg-[#c45c26] px-4 py-2 text-white" type="submit">Apply</button>
                </form>
            </section>
        </StudioLayout>
    );
}
