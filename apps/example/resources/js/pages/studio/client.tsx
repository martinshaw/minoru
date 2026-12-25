import { Head } from '@inertiajs/react';
import { FormEvent, useState } from 'react';
import StudioLayout from '@/layouts/studio-layout';
import { useMinoruForm } from '@/minoru';

export default function Client() {
    const form = useMinoruForm('client-feedback');
    const [responseId, setResponseId] = useState<number | null>(null);
    const [saved, setSaved] = useState(false);

    async function submit(event: FormEvent) {
        event.preventDefault();
        const result = responseId ? await form.update(responseId) : await form.create();
        if (result.ok) {
            setSaved(true);
            if (!responseId && result.data && typeof result.data === 'object' && 'id' in result.data) {
                setResponseId(Number(result.data.id));
            }
        }
    }

    return (
        <StudioLayout>
            <Head title="Client area" />
            <section className="mx-auto max-w-2xl px-6 py-16">
                <h1 className="font-serif text-5xl">Client feedback</h1>
                <p className="mt-4 text-[#1c1915]/75">Tell the studio how the current engagement feels. You can update this note after sending it.</p>
                <form onSubmit={submit} className="mt-8 grid gap-4">
                    {saved && <p className="text-sm text-green-800">Feedback saved.</p>}
                    <fieldset className="grid gap-2 text-sm">
                        <legend>Rating</legend>
                        <div className="flex gap-4">
                            {[
                                { value: 'great', caption: 'Great' },
                                { value: 'good', caption: 'Good' },
                                { value: 'mixed', caption: 'Mixed' },
                            ].map(({ value, caption }) => (
                                <label key={value} className="flex items-center gap-2">
                                    <input type="radio" name="client-rating" checked={form.data.rating === value} onChange={() => form.setData('rating', value)} />
                                    {caption}
                                </label>
                            ))}
                        </div>
                    </fieldset>
                    <label className="grid gap-1 text-sm">
                        Comment
                        <textarea id="client-comment" className="rounded-md border bg-white px-3 py-2" value={form.data.comment} onChange={(e) => form.setData('comment', e.target.value)} />
                    </label>
                    <label className="flex items-center gap-2 text-sm">
                        <input type="checkbox" checked={form.data.follow_up ?? false} onChange={(e) => form.setData('follow_up', e.target.checked)} />
                        Please follow up
                    </label>
                    {Object.values(form.errors).map((error) => (
                        <p key={error} className="text-sm text-red-700">{error}</p>
                    ))}
                    <button className="self-start rounded-full bg-[#1c1915] px-4 py-2 text-white" type="submit">
                        {responseId ? 'Update feedback' : 'Send feedback'}
                    </button>
                </form>
            </section>
        </StudioLayout>
    );
}
