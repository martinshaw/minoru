import { Head } from '@inertiajs/react';
import { FormEvent, useState } from 'react';
import StudioLayout from '@/layouts/studio-layout';
import { useMinoruForm } from '@/minoru';

export default function Contact() {
    const form = useMinoruForm('studio-contact');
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
                    <label className="grid gap-1 text-sm">
                        Name
                        <input id="contact-name" className="rounded-md border bg-white px-3 py-2" value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} />
                    </label>
                    {form.errors.name && <p className="text-sm text-red-700">{form.errors.name}</p>}
                    <label className="grid gap-1 text-sm">
                        Email
                        <input id="contact-email" className="rounded-md border bg-white px-3 py-2" type="email" value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} />
                    </label>
                    {form.errors.email && <p className="text-sm text-red-700">{form.errors.email}</p>}
                    <label className="grid gap-1 text-sm">
                        Topic
                        <select id="contact-topic" className="rounded-md border bg-white px-3 py-2" value={form.data.topic} onChange={(e) => form.setData('topic', e.target.value)}>
                            <option value="">Choose a topic</option>
                            <option value="new-project">New project</option>
                            <option value="press">Press</option>
                            <option value="general">General</option>
                        </select>
                    </label>
                    <label className="grid gap-1 text-sm">
                        Message
                        <textarea id="contact-message" className="rounded-md border bg-white px-3 py-2" value={form.data.message} onChange={(e) => form.setData('message', e.target.value)} />
                    </label>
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
