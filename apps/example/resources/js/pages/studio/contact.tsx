import { Head } from '@inertiajs/react';
import { FormEvent, useState } from 'react';
import StudioLayout from '@/layouts/studio-layout';
import { useStudioContactForm } from '@/minoru';

export default function Contact() {
    const form = useStudioContactForm();
    const [sent, setSent] = useState(false);

    async function submit(event: FormEvent) {
        event.preventDefault();
        await form.validate();
        const result = await form.create();
        if (result.ok) {
            setSent(true);
            form.reset();
        }
    }

    return (
        <StudioLayout>
            <Head title="Contact" />
            <section className="mx-auto max-w-2xl px-6 py-16">
                <h1 className="font-serif text-5xl">Contact</h1>
                <form onSubmit={submit} className="mt-8 grid gap-4">
                    {sent && <p className="text-sm text-green-800">Thanks. The studio has your note.</p>}
                    <input className="rounded-md border bg-white px-3 py-2" placeholder="Name" value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} />
                    {form.errors.name && <p className="text-sm text-red-700">{form.errors.name}</p>}
                    <input className="rounded-md border bg-white px-3 py-2" placeholder="Email" value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} />
                    {form.errors.email && <p className="text-sm text-red-700">{form.errors.email}</p>}
                    <select className="rounded-md border bg-white px-3 py-2" value={form.data.topic} onChange={(e) => form.setData('topic', e.target.value)}>
                        <option value="">Topic</option>
                        <option value="new-project">New project</option>
                        <option value="press">Press</option>
                        <option value="general">General</option>
                    </select>
                    <textarea className="rounded-md border bg-white px-3 py-2" placeholder="Message" value={form.data.message} onChange={(e) => form.setData('message', e.target.value)} />
                    <label className="flex items-center gap-2 text-sm">
                        <input type="checkbox" checked={form.data.subscribe ?? false} onChange={(e) => form.setData('subscribe', e.target.checked)} />
                        Send me studio notes
                    </label>
                    <button className="self-start rounded-full bg-[#1c1915] px-4 py-2 text-white" type="submit">Send message</button>
                </form>
            </section>
        </StudioLayout>
    );
}
