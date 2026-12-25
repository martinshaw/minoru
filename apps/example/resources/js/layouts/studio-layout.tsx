import { Link, usePage } from '@inertiajs/react';
import { FormEvent, type ReactNode, useState } from 'react';
import { useMinoruForm } from '@/minoru';

const links = [
    { href: '/services', label: 'Services' },
    { href: '/work', label: 'Work' },
    { href: '/careers', label: 'Careers' },
    { href: '/about', label: 'About' },
    { href: '/blog', label: 'Journal' },
    { href: '/contact', label: 'Contact' },
];

export default function StudioLayout({ children }: { children: ReactNode }) {
    const { auth } = usePage<{ auth: { user: { name: string; is_panel?: boolean } | null } }>().props;
    const newsletter = useMinoruForm('newsletter-signup');
    const [joined, setJoined] = useState(false);

    async function subscribe(event: FormEvent) {
        event.preventDefault();
        const result = await newsletter.create();
        if (result.ok) {
            setJoined(true);
            newsletter.reset();
        }
    }

    return (
        <div className="min-h-screen bg-[#f4efe6] text-[#1c1915]">
            <header className="border-b border-[#1c1915]/10">
                <div className="mx-auto flex max-w-6xl items-center justify-between px-6 py-5">
                    <Link href="/" className="font-serif text-2xl tracking-tight">
                        Northline
                    </Link>
                    <nav className="flex flex-wrap items-center gap-5 text-sm">
                        {links.map((link) => (
                            <Link key={link.href} href={link.href} className="hover:underline">
                                {link.label}
                            </Link>
                        ))}
                        {auth.user?.is_panel ? (
                            <a href="/client" className="hover:underline">
                                Panel
                            </a>
                        ) : null}
                        {auth.user ? (
                            <a href="/feedback" className="rounded-full bg-[#1c1915] px-4 py-2 text-[#f4efe6]">
                                Client area
                            </a>
                        ) : (
                            <Link href="/login" className="rounded-full bg-[#1c1915] px-4 py-2 text-[#f4efe6]">
                                Client login
                            </Link>
                        )}
                    </nav>
                </div>
            </header>
            <main>{children}</main>
            <footer className="mt-16 border-t border-[#1c1915]/10">
                <div className="mx-auto grid max-w-6xl gap-8 px-6 py-10 md:grid-cols-2">
                    <div>
                        <p className="font-serif text-2xl">Notes from the studio</p>
                        <p className="mt-2 max-w-md text-sm text-[#1c1915]/70">
                            Occasional writing on brand, product, and the work in between.
                        </p>
                    </div>
                    <form onSubmit={subscribe} className="flex flex-col gap-3">
                        <label className="text-sm">
                            Email
                            <input
                                className="mt-1 w-full rounded-md border border-[#1c1915]/20 bg-white px-3 py-2"
                                type="email"
                                value={newsletter.data.email}
                                onChange={(event) => newsletter.setData('email', event.target.value)}
                            />
                        </label>
                        {newsletter.errors.email && <p className="text-sm text-red-700">{newsletter.errors.email}</p>}
                        <label className="text-sm">
                            Topic
                            <select
                                className="mt-1 w-full rounded-md border border-[#1c1915]/20 bg-white px-3 py-2"
                                value={newsletter.data.topic}
                                onChange={(event) => newsletter.setData('topic', event.target.value)}
                            >
                                <option value="">Choose</option>
                                <option value="studio">Studio notes</option>
                                <option value="openings">Open roles</option>
                            </select>
                        </label>
                        <button className="self-start rounded-full bg-[#c45c26] px-4 py-2 text-sm text-white" type="submit">
                            {joined ? 'You are on the list' : 'Subscribe'}
                        </button>
                    </form>
                </div>
            </footer>
        </div>
    );
}
