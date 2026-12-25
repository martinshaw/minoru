import { FormEvent, useState } from 'react';
import { router } from '@inertiajs/react';

export default function JournalSearch({ initial = '' }: { initial?: string }) {
    const [query, setQuery] = useState(initial);

    function submit(event: FormEvent) {
        event.preventDefault();
        router.get('/blog/search', { q: query });
    }

    return (
        <form onSubmit={submit} className="flex gap-3">
            <label className="sr-only" htmlFor="journal-search">
                Search the journal
            </label>
            <input
                id="journal-search"
                className="w-full rounded-md border border-[#1c1915]/20 bg-white px-3 py-2"
                value={query}
                onChange={(event) => setQuery(event.target.value)}
                placeholder="Search the journal"
            />
            <button className="rounded-full bg-[#1c1915] px-4 py-2 text-sm text-[#f4efe6]" type="submit">
                Search
            </button>
        </form>
    );
}
