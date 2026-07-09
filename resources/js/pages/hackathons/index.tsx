import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import AppLayout from '@/layouts/AppLayout';

type HackathonStatus = 'interested' | 'registered' | 'building' | 'submitted' | 'results';

type Milestone = {
    id: number;
    title: string;
    status: string;
    due_date: string | null;
};

type Idea = { id: number; title: string } | null;

type Team = { id: number; name: string };

type HackathonItem = {
    id: number;
    name: string;
    organizer: string | null;
    status: HackathonStatus;
    team: Team;
    idea: Idea;
    milestones: Milestone[];
    progress: number | null;
    registration_deadline: string | null;
    starts_at: string | null;
    ends_at: string | null;
};

type HackathonIndexProps = {
    hackathons: HackathonItem[];
};

const TABS: Array<'All' | HackathonStatus> = ['All', 'interested', 'registered', 'building', 'submitted', 'results'];

const STATUS_LABELS: Record<HackathonStatus, string> = {
    interested: 'Interested',
    registered: 'Registered',
    building: 'Building',
    submitted: 'Submitted',
    results: 'Results',
};

const STATUS_STYLES: Record<HackathonStatus, string> = {
    interested: 'bg-surface-variant/40 text-on-surface-variant',
    registered: 'bg-primary-container/20 text-on-primary-fixed-variant',
    building: 'bg-secondary-container/30 text-on-secondary-fixed-variant',
    submitted: 'bg-secondary-fixed/30 text-on-secondary-fixed-variant',
    results: 'bg-primary/20 text-primary',
};

const STATUS_ICONS: Record<HackathonStatus, string> = {
    interested: 'neurology',
    registered: 'terminal',
    building: 'cloud_done',
    submitted: 'grid_view',
    results: 'trophy',
};

function getDeadlineInfo(h: HackathonItem): { label: string; value: string; urgent: boolean } | null {
    const now = new Date();
    const daysUntil = (dateStr: string) => Math.ceil((new Date(dateStr).getTime() - now.getTime()) / 86_400_000);

    if (h.status === 'interested' && h.registration_deadline) {
        const days = daysUntil(h.registration_deadline);
        return {
            label: 'Deadline',
            value: days < 0 ? 'Deadline passed' : `${days} Day${days === 1 ? '' : 's'} Left`,
            urgent: days <= 3,
        };
    }

    if (h.status === 'registered' && h.starts_at) {
        const days = daysUntil(h.starts_at);
        return { label: 'Starts in', value: days > 0 ? `${days} Days` : 'Starting soon', urgent: false };
    }

    if (h.status === 'building' && h.ends_at) {
        const days = daysUntil(h.ends_at);
        return { label: 'Ends in', value: days > 0 ? `${days} Days` : 'Ending soon', urgent: days <= 1 };
    }

    if (h.status === 'submitted' && h.ends_at) {
        return { label: 'Results in', value: 'Pending', urgent: false };
    }

    if (h.status === 'results') {
        return { label: 'Results', value: 'Available', urgent: false };
    }

    return null;
}

export default function HackathonIndex({ hackathons }: HackathonIndexProps) {
    const [activeTab, setActiveTab] = useState<'All' | HackathonStatus>('All');

    const filtered = activeTab === 'All'
        ? hackathons
        : hackathons.filter((h) => h.status === activeTab);

    function handleRegister(h: HackathonItem) {
        router.post(route('hackathons.status', h.id), { status: 'registered' });
    }

    return (
        <AppLayout active="teams">
            <Head title="Hackathon Hub | IdeaForge" />
            <div className="max-w-7xl mx-auto px-6 py-8">

                <div className="flex flex-col md:flex-row md:items-end justify-between mb-8 gap-4">
                    <div>
                        <h1 className="text-4xl font-bold text-on-background mb-2">Hackathon Hub</h1>
                        <p className="text-on-surface-variant text-lg max-w-2xl">Track participation, manage deadlines, and build with your team.</p>
                    </div>
                    <button className="bg-primary text-on-primary text-sm font-semibold px-6 py-3 rounded-xl flex items-center gap-2 hover:opacity-90 transition-all shadow-sm active:scale-95">
                        <span className="material-symbols-outlined">rocket_launch</span>
                        Add Hackathon
                    </button>
                </div>

                <div className="flex items-center gap-1 p-1 bg-surface-container-low rounded-2xl w-fit mb-8 overflow-x-auto">
                    {TABS.map((tab) => (
                        <button
                            key={tab}
                            onClick={() => setActiveTab(tab)}
                            className={`px-6 py-2 rounded-xl text-sm font-semibold transition-colors whitespace-nowrap
                                ${activeTab === tab
                                    ? 'bg-surface-container-lowest text-primary shadow-sm'
                                    : 'text-on-surface-variant hover:bg-surface-variant/20'
                                }`}
                        >
                            {tab === 'All' ? 'All' : STATUS_LABELS[tab]}
                        </button>
                    ))}
                </div>

                <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
                    {filtered.map((h) => {
                        const deadline = getDeadlineInfo(h);

                        return (
                            <div key={h.id} className="bg-surface-container-lowest p-6 rounded-xl border border-outline-variant/30 flex flex-col gap-5 relative hover:-translate-y-1 hover:shadow-md transition-all duration-150">

                                <div className="absolute top-0 right-0 p-4">
                                    <span className={`${STATUS_STYLES[h.status]} text-xs font-bold px-3 py-1 rounded-full uppercase tracking-wider`}>
                                        {STATUS_LABELS[h.status]}
                                    </span>
                                </div>

                                <div className="flex items-start gap-4 pr-24">
                                    <div className="w-12 h-12 bg-surface-container-high rounded-lg flex items-center justify-center shrink-0">
                                        <span className="material-symbols-outlined text-primary text-3xl">{STATUS_ICONS[h.status]}</span>
                                    </div>
                                    <div>
                                        <h3 className="text-xl font-semibold text-on-surface leading-tight">{h.name}</h3>
                                        <p className="text-sm text-on-surface-variant opacity-60">{h.organizer ?? h.team.name}</p>
                                    </div>
                                </div>

                                <div className="space-y-2">
                                    <div className="flex justify-between text-xs font-semibold text-on-surface-variant uppercase">
                                        <span>Linked Idea</span>
                                        <span className="text-primary cursor-pointer">{h.idea ? 'View Details' : 'Assign Idea'}</span>
                                    </div>
                                    {h.idea ? (
                                        <div className="p-3 bg-surface-container-low rounded-lg flex items-center gap-3">
                                            <span className="material-symbols-outlined text-outline">psychology</span>
                                            <span className="text-sm font-medium">{h.idea.title}</span>
                                        </div>
                                    ) : (
                                        <button className="w-full border border-dashed border-outline-variant p-3 rounded-lg flex items-center justify-center gap-2 text-on-surface-variant hover:bg-surface-container-low transition-colors text-sm">
                                            <span className="material-symbols-outlined text-sm">add_circle</span>
                                            Link an Idea to start building
                                        </button>
                                    )}
                                </div>

                                {h.milestones.length > 0 && h.progress !== null && (
                                    <div className="space-y-2">
                                        <div className="flex justify-between text-xs font-semibold text-on-surface-variant">
                                            <span>Milestone Progress</span>
                                            <span>{h.progress}%</span>
                                        </div>
                                        <div className="w-full bg-surface-container-high h-2 rounded-full overflow-hidden">
                                            <div
                                                className="bg-primary h-full rounded-full transition-all duration-700"
                                                style={{ width: `${h.progress}%` }}
                                            />
                                        </div>
                                    </div>
                                )}

                                <div className="mt-auto pt-4 border-t border-outline-variant/20 flex items-center justify-between">
                                    {deadline ? (
                                        <div className="flex flex-col">
                                            <span className="text-xs text-on-surface-variant uppercase opacity-60">{deadline.label}</span>
                                            <span className={`text-sm font-bold flex items-center gap-1 ${deadline.urgent ? 'text-error' : 'text-on-surface'}`}>
                                                <span className="material-symbols-outlined text-sm">timer</span>
                                                {deadline.value}
                                            </span>
                                        </div>
                                    ) : (
                                        <div />
                                    )}
                                    {h.status === 'interested' ? (
                                        <button
                                            onClick={() => handleRegister(h)}
                                            className="flex-grow ml-4 py-2 bg-primary-container text-on-primary-container rounded-lg text-sm font-semibold hover:opacity-90 transition-all"
                                        >
                                            Register Now
                                        </button>
                                    ) : (
                                        <Link
                                            href={route('hackathons.show', h.id)}
                                            className="p-2 rounded-full bg-surface-container-low text-on-surface-variant hover:bg-primary hover:text-on-primary transition-all"
                                        >
                                            <span className="material-symbols-outlined">arrow_forward</span>
                                        </Link>
                                    )}
                                </div>
                            </div>
                        );
                    })}

                    <div className="border-2 border-dashed border-outline-variant/40 rounded-xl flex flex-col items-center justify-center p-8 gap-4 text-center hover:bg-surface-container-low/50 transition-colors cursor-pointer group">
                        <div className="w-16 h-16 bg-surface-container-high rounded-full flex items-center justify-center group-hover:scale-110 transition-transform">
                            <span className="material-symbols-outlined text-primary text-4xl">explore</span>
                        </div>
                        <div>
                            <h4 className="text-xl font-semibold text-on-surface">Find your next challenge</h4>
                            <p className="text-sm text-on-surface-variant mt-1">Browse active hackathons on the IdeaForge network.</p>
                        </div>
                        <button className="text-sm font-semibold text-primary border-b-2 border-primary/20 hover:border-primary transition-all">
                            Explore Marketplace
                        </button>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}