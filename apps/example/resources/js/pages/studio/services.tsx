import { Head } from '@inertiajs/react';
import { FormEvent, useState } from 'react';
import StudioLayout from '@/layouts/studio-layout';
import { useProjectBriefForm } from '@/minoru';

export default function Services() {
    const form = useProjectBriefForm();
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
                    <input className="rounded-md border px-3 py-2" placeholder="Name" value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} />
                    <input className="rounded-md border px-3 py-2" placeholder="Email" value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} />
                    <fieldset className="flex gap-4 text-sm">
                        {['brand', 'product', 'campaign'].map((value) => (
                            <label key={value} className="flex items-center gap-2">
                                <input type="radio" checked={form.data.engagement === value} onChange={() => form.setData('engagement', value)} />
                                {value}
                            </label>
                        ))}
                    </fieldset>
                    <select className="rounded-md border px-3 py-2" value={form.data.budget} onChange={(e) => form.setData('budget', e.target.value)}>
                        <option value="">Budget</option>
                        <option value="under-10">Under £10k</option>
                        <option value="10-25">£10–25k</option>
                        <option value="25-plus">£25k+</option>
                    </select>
                    <input className="rounded-md border px-3 py-2" type="number" placeholder="Team size" value={form.data.team_size ?? ''} onChange={(e) => form.setData('team_size', e.target.value === '' ? null : Number(e.target.value))} />
                    <input className="rounded-md border px-3 py-2" type="date" value={form.data.start_date ?? ''} onChange={(e) => form.setData('start_date', e.target.value)} />
                    <textarea className="rounded-md border px-3 py-2" placeholder="What are you making?" value={form.data.summary} onChange={(e) => form.setData('summary', e.target.value)} />
                    <input type="file" accept=".pdf,.txt" onChange={(e) => form.setData('brief', e.target.files?.[0] ?? null)} />
                    {Object.values(form.errors).map((error) => (
                        <p key={error} className="text-sm text-red-700">{error}</p>
                    ))}
                    <button className="self-start rounded-full bg-[#c45c26] px-4 py-2 text-white" type="submit">Send brief</button>
                </form>
            </section>
        </StudioLayout>
    );
}
