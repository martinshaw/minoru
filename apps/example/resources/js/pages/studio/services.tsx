import { Head } from '@inertiajs/react';
import { FormEvent, useState } from 'react';
import StudioLayout from '@/layouts/studio-layout';
import { useMinoruForm } from '@/minoru';

export default function Services() {
    const form = useMinoruForm('project-brief');
    const [sent, setSent] = useState(false);

    async function submit(event: FormEvent) {
        event.preventDefault();
        const result = await form.create(crypto.randomUUID());
        if (result.ok) {
            setSent(true);
        }
    }

    return (
        <StudioLayout>
            <Head title="Services" />
            <section className="mx-auto max-w-6xl px-6 py-16">
                <h1 className="font-serif text-5xl">Services</h1>
                <div className="mt-8 grid gap-6 md:grid-cols-3">
                    {['Brand systems', 'Product interfaces', 'Launch campaigns'].map((item) => (
                        <article key={item} className="rounded-2xl bg-white p-6 shadow-sm">
                            <h2 className="font-serif text-2xl">{item}</h2>
                            <p className="mt-3 text-sm text-[#1c1915]/70">A focused engagement with writing, design, and delivery in one team.</p>
                        </article>
                    ))}
                </div>
                <form onSubmit={submit} className="mt-12 grid max-w-2xl gap-4 rounded-2xl bg-white p-6">
                    <h2 className="font-serif text-3xl">Send a project brief</h2>
                    {sent && <p className="text-sm text-green-800">Brief received. We will reply from the studio.</p>}
                    <label className="grid gap-1 text-sm">
                        Name
                        <input id="brief-name" className="rounded-md border px-3 py-2" value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} />
                    </label>
                    <label className="grid gap-1 text-sm">
                        Email
                        <input id="brief-email" className="rounded-md border px-3 py-2" type="email" value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} />
                    </label>
                    <fieldset className="grid gap-2 text-sm">
                        <legend>Engagement</legend>
                        <div className="flex gap-4">
                            {['brand', 'product', 'campaign'].map((value) => (
                                <label key={value} className="flex items-center gap-2">
                                    <input type="radio" name="brief-engagement" checked={form.data.engagement === value} onChange={() => form.setData('engagement', value)} />
                                    {value}
                                </label>
                            ))}
                        </div>
                    </fieldset>
                    <label className="grid gap-1 text-sm">
                        Budget
                        <select id="brief-budget" className="rounded-md border px-3 py-2" value={form.data.budget} onChange={(e) => form.setData('budget', e.target.value)}>
                            <option value="">Choose a budget</option>
                            <option value="under-10">Under £10k</option>
                            <option value="10-25">£10–25k</option>
                            <option value="25-plus">£25k+</option>
                        </select>
                    </label>
                    <label className="grid gap-1 text-sm">
                        Team size
                        <input id="brief-team-size" className="rounded-md border px-3 py-2" type="number" value={form.data.team_size ?? ''} onChange={(e) => form.setData('team_size', e.target.value === '' ? null : Number(e.target.value))} />
                    </label>
                    <label className="grid gap-1 text-sm">
                        Start date
                        <input id="brief-start-date" className="rounded-md border px-3 py-2" type="date" value={form.data.start_date ?? ''} onChange={(e) => form.setData('start_date', e.target.value)} />
                    </label>
                    <label className="grid gap-1 text-sm">
                        Summary
                        <textarea id="brief-summary" className="rounded-md border px-3 py-2" value={form.data.summary} onChange={(e) => form.setData('summary', e.target.value)} />
                    </label>
                    <label className="grid gap-1 text-sm">
                        Brief
                        <input id="brief-file" className="rounded-md border px-3 py-2" type="file" accept=".pdf,.txt" onChange={(e) => form.setData('brief', e.target.files?.[0] ?? null)} />
                    </label>
                    {Object.values(form.errors).map((error) => (
                        <p key={error} className="text-sm text-red-700">{error}</p>
                    ))}
                    <button className="self-start rounded-full bg-[#c45c26] px-4 py-2 text-white" type="submit">Send brief</button>
                </form>
            </section>
        </StudioLayout>
    );
}
