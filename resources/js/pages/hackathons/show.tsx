import { Head, Link, router } from '@inertiajs/react';
import AppLayout from '@/layouts/AppLayout';

type MilestoneStatus = 'pending' | 'in_progress' | 'done';

type Milestone = {
    id: number;
    title: string;
    description: string | null;
    status: MilestoneStatus;
    due_date: string | null;
    assigned_to: number | null;
    assignedTo: { id: number; name: string } | null;
};

type Idea = { id: number; title: string; problem: string } | null;

type Team = { id: number; name: string };

type HackathonDetail = {
    id: number;
    name: string;
    organizer: string | null;
    website: string | null;
    mode: string;
    location: string | null;
    team_size: number | null;
    status: string;
    starts_at: string | null;
    ends_at: string | null;
    team: Team;
    idea: Idea;
    createdBy: { id: number; name: string };
    milestones: Milestone[];
    progress: number | null;
};

type HackathonShowProps = {
    hackathon: HackathonDetail;
};

function formatDate(dateStr: string | null): string {
    if (!dateStr) return '—';
    return new Date(dateStr).toLocaleDateString(undefined, { month: 'short', day: 'numeric' });
}

function daysRemaining(endsAt: string | null): string {
    if (!endsAt) return '—';
    const days = Math.ceil((new Date(endsAt).getTime() - Date.now()) / 86_400_000);
    return days > 0 ? `${days} Days` : 'Ended';
}

export default function HackathonShow({ hackathon }: HackathonShowProps) {
    const milestones = hackathon.milestones;
    const completedCount = milestones.filter((m) => m.status === 'done').length;
    const progressPercent = milestones.length > 0
        ? Math.round((completedCount / milestones.length) * 100)
        : 0;

    function toggleMilestone(m: Milestone) {
        if (m.status === 'done') {
            router.patch(route('hackathon-milestones.update', m.id), { status: 'pending' });
        } else {
            router.post(route('hackathon-milestones.mark-done', m.id));
        }
    }

    return (
        <AppLayout active="ideas">
            <Head title={`${hackathon.name} | IdeaForge`} />
            <div className="max-w-7xl mx-auto px-6 py-8 space-y-6">

                <div className="grid grid-cols-1 md:grid-cols-3 gap-6">

                    <div className="md:col-span-2 bg-white rounded-xl p-8 shadow-sm border border-outline-variant/30">
                        <div className="flex justify-between items-start mb-4">
                            <div>
                                <div className="flex items-center gap-3 mb-2">
                                    <span className="px-3 py-1 rounded-full bg-secondary-container text-on-secondary-container text-xs font-bold uppercase tracking-wider">
                                        {hackathon.status}
                                    </span>
                                    <span className="text-on-surface-variant text-sm">Hackathon Detail</span>
                                </div>
                                <h1 className="text-4xl font-bold text-on-surface">{hackathon.name}</h1>
                                <p className="text-on-surface-variant text-lg mt-1">
                                    Organized by <span className="font-semibold text-primary">{hackathon.organizer ?? hackathon.team.name}</span>
                                </p>
                            </div>
                            {hackathon.website && (
                                <a href={hackathon.website} target="_blank" rel="noreferrer" className="flex items-center gap-1 text-primary text-sm font-medium hover:underline">
                                    <span>Visit Site</span>
                                    <span className="material-symbols-outlined text-sm">open_in_new</span>
                                </a>
                            )}
                        </div>

                        <div className="grid grid-cols-2 md:grid-cols-4 gap-4 mt-8 pt-6 border-t border-outline-variant/20">
                            {[
                                { icon: 'cloud', label: 'Mode', value: hackathon.mode },
                                { icon: 'location_on', label: 'Location', value: hackathon.location ?? '—' },
                                { icon: 'groups', label: 'Team Size', value: hackathon.team_size ? `${hackathon.team_size} Members` : '—' },
                                { icon: 'calendar_month', label: 'Dates', value: `${formatDate(hackathon.starts_at)}–${formatDate(hackathon.ends_at)}` },
                            ].map((info) => (
                                <div key={info.label} className="flex flex-col">
                                    <span className="text-on-surface-variant text-xs font-semibold uppercase">{info.label}</span>
                                    <div className="flex items-center gap-2 mt-1">
                                        <span className="material-symbols-outlined text-primary text-lg">{info.icon}</span>
                                        <span className="text-sm font-medium">{info.value}</span>
                                    </div>
                                </div>
                            ))}
                        </div>
                    </div>

                    <div className="bg-surface-container rounded-xl p-6 shadow-sm flex flex-col justify-between border border-outline-variant/50">
                        {hackathon.idea ? (
                            <>
                                <div>
                                    <span className="text-on-surface-variant text-xs font-semibold uppercase">Linked Idea</span>
                                    <h3 className="text-2xl font-semibold text-primary mt-2">{hackathon.idea.title}</h3>
                                    <p className="text-on-surface-variant text-sm mt-2 line-clamp-3">{hackathon.idea.problem}</p>
                                </div>
                                <Link href={route('ideas.show', hackathon.idea.id)} className="text-primary text-sm font-semibold hover:underline mt-4 block">
                                    View Idea →
                                </Link>
                            </>
                        ) : (
                            <div>
                                <span className="text-on-surface-variant text-xs font-semibold uppercase">Linked Idea</span>
                                <p className="text-on-surface-variant text-sm mt-3">No idea linked yet.</p>
                            </div>
                        )}
                    </div>
                </div>

                <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">

                    <div className="lg:col-span-2">
                        <div className="bg-white rounded-xl shadow-sm border border-outline-variant/30 overflow-hidden">
                            <div className="px-8 py-5 flex justify-between items-center border-b border-outline-variant/20">
                                <h2 className="text-xl font-semibold text-on-surface">Development Milestones</h2>
                                <div className="flex items-center gap-2">
                                    <a
                                        href={route('hackathons.export-milestones', hackathon.id)}
                                        className="flex items-center gap-2 border border-outline-variant px-4 py-2 text-on-surface-variant rounded-lg text-sm font-semibold hover:bg-surface-container-low transition-all"
                                    >
                                        <span className="material-symbols-outlined text-sm">download</span>
                                        Export CSV
                                    </a>
                                    <button className="flex items-center gap-2 bg-primary px-4 py-2 text-white rounded-lg text-sm font-semibold hover:opacity-90 transition-all">
                                        <span className="material-symbols-outlined text-sm">add_task</span>
                                        Add Milestone
                                    </button>
                                </div>
                            </div>
                            <div className="divide-y divide-outline-variant/10">
                                {milestones.length === 0 && (
                                    <p className="px-8 py-6 text-sm text-on-surface-variant">No milestones yet.</p>
                                )}
                                {milestones.map((m) => (
                                    <div key={m.id} className="group flex items-center gap-4 px-8 py-4 hover:bg-surface-container-low transition-colors">
                                        <button onClick={() => toggleMilestone(m)} className="shrink-0 transition-opacity">
                                            <span className={`material-symbols-outlined text-2xl ${m.status === 'done' ? 'text-secondary' : 'text-outline-variant'}`}>
                                                {m.status === 'done' ? 'check_circle' : 'radio_button_unchecked'}
                                            </span>
                                        </button>
                                        <div className="flex-1">
                                            <div className="flex items-center gap-3">
                                                <h4 className={`text-sm font-semibold ${m.status === 'done' ? 'line-through text-on-surface-variant' : 'text-on-surface'}`}>
                                                    {m.title}
                                                </h4>
                                                <span className={`px-2 py-0.5 rounded text-[10px] font-bold uppercase
                                                    ${m.status === 'done' ? 'bg-secondary/10 text-secondary' :
                                                      m.status === 'in_progress' ? 'bg-primary-container/20 text-primary' :
                                                      'bg-surface-variant text-on-surface-variant'}`}>
                                                    {m.status === 'done' ? 'Done' : m.status === 'in_progress' ? 'In Progress' : 'Pending'}
                                                </span>
                                            </div>
                                            <div className="flex items-center gap-4 mt-1 text-xs text-on-surface-variant">
                                                <span className="flex items-center gap-1">
                                                    <span className="material-symbols-outlined text-sm">person</span>
                                                    {m.assignedTo?.name ?? 'Unassigned'}
                                                </span>
                                                <span className="flex items-center gap-1">
                                                    <span className="material-symbols-outlined text-sm">calendar_today</span>
                                                    {formatDate(m.due_date)}
                                                </span>
                                            </div>
                                        </div>
                                        <button className="opacity-0 group-hover:opacity-100 p-2 text-on-surface-variant hover:text-primary transition-all">
                                            <span className="material-symbols-outlined">more_vert</span>
                                        </button>
                                    </div>
                                ))}
                            </div>
                        </div>
                    </div>

                    <div className="space-y-6">

                        <div className="bg-white rounded-xl p-6 shadow-sm border border-outline-variant/30">
                            <div className="flex justify-between items-end mb-4">
                                <h4 className="text-sm font-semibold text-on-surface">Overall Progress</h4>
                                <span className="text-2xl font-bold text-primary">{progressPercent}%</span>
                            </div>
                            <div className="w-full bg-surface-container rounded-full h-3 mb-4">
                                <div className="bg-primary h-3 rounded-full transition-all duration-700" style={{ width: `${progressPercent}%` }} />
                            </div>
                            <div className="space-y-2 text-xs text-on-surface-variant">
                                <div className="flex justify-between">
                                    <span>Milestones Completed</span>
                                    <span className="font-bold">{completedCount} / {milestones.length}</span>
                                </div>
                                <div className="flex justify-between">
                                    <span>Days Remaining</span>
                                    <span className="font-bold">{daysRemaining(hackathon.ends_at)}</span>
                                </div>
                            </div>
                        </div>

                        {/* Project Assets: no backing data model yet (no repo/deployment/deck URL columns on Hackathon) — placeholder only, not wired */}
                        <div className="bg-white rounded-xl p-6 shadow-sm border border-outline-variant/30 opacity-60">
                            <h4 className="text-sm font-semibold text-on-surface mb-1">Project Assets</h4>
                            <p className="text-xs text-on-surface-variant">Coming soon — repo/deployment/deck links aren't tracked yet.</p>
                        </div>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
