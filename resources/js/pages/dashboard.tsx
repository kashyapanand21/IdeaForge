import { Head, Link } from '@inertiajs/react';
import AppLayout from '@/layouts/AppLayout';

type DeadlineItem = {
    type: 'hackathon' | 'milestone';
    id: number;
    title: string;
    team_name: string;
    date: string;
    is_overdue: boolean;
    url: string;
};

type IdeasByStatus = {
    raw: number;
    in_discussion: number;
    validated: number;
    shelved: number;
};

type IdeasSummary = {
    personal: { total: number; by_status: IdeasByStatus };
    team: { total: number; by_status: IdeasByStatus };
};

type ActivityItem = {
    id: number;
    type: string;
    user_name: string;
    data: Record<string, unknown>;
    created_at: string;
};

type NotificationItem = {
    id: string;
    type: string;
    data: Record<string, unknown>;
    created_at: string;
};

type DashboardProps = {
    upcomingDeadlines: DeadlineItem[];
    ideasSummary: IdeasSummary;
    recentActivity?: ActivityItem[];
    notificationsPreview?: NotificationItem[];
};

export default function Dashboard({
    upcomingDeadlines,
    ideasSummary,
    // These two are deferred, so they are undefined on the first render
    recentActivity = [],
    notificationsPreview = [],
}: DashboardProps) {
    return (
        <AppLayout active="dashboard">
            <Head title="Dashboard | IdeaForge" />
            <div className="max-w-7xl mx-auto px-6 py-8">
                <div className="mb-8">
                    <h2 className="text-4xl font-bold text-[#1c1c1a] mb-2 tracking-tight">Dashboard</h2>
                    <p className="text-lg text-[#554339]">Everything across your teams, at a glance.</p>
                </div>

                <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <DeadlinesWidget items={upcomingDeadlines} />
                    <IdeasWidget summary={ideasSummary} />
                    <NotificationsWidget items={notificationsPreview} />
                    <ActivityWidget items={recentActivity} />
                </div>
            </div>
        </AppLayout>
    );
}

function WidgetCard({ title, children }: { title: string; children: React.ReactNode }) {
    return (
        <div className="bg-white p-6 rounded-xl border border-[#dcc1b4]/30">
            <h3 className="text-lg font-semibold text-[#1c1c1a] mb-4">{title}</h3>
            {children}
        </div>
    );
}

function DeadlinesWidget({ items }: { items: DeadlineItem[] }) {
    return (
        <WidgetCard title="Upcoming Deadlines">
            {items.length === 0 ? (
                <p className="text-sm text-[#554339] opacity-60">No upcoming deadlines.</p>
            ) : (
                <ul className="space-y-3">
                    {items.map((item) => (
                        <li key={`${item.type}-${item.id}`}>
                            <Link href={item.url} className="flex items-center justify-between hover:bg-[#f6f3ef] p-2 -mx-2 rounded-lg transition-colors">
                                <div>
                                    <p className="text-sm font-medium text-[#1c1c1a]">{item.title}</p>
                                    <p className="text-xs text-[#554339] opacity-60">{item.team_name}</p>
                                </div>
                                <span className={`text-xs font-semibold ${item.is_overdue ? 'text-red-600' : 'text-[#554339]'}`}>
                                    {new Date(item.date).toLocaleDateString()}
                                </span>
                            </Link>
                        </li>
                    ))}
                </ul>
            )}
        </WidgetCard>
    );
}

function IdeasWidget({ summary }: { summary: IdeasSummary }) {
    const row = (label: string, s: { total: number; by_status: IdeasByStatus }) => (
        <div className="space-y-1">
            <div className="flex justify-between text-sm font-semibold text-[#1c1c1a]">
                <span>{label}</span>
                <span>{s.total}</span>
            </div>
            <div className="flex gap-3 text-xs text-[#554339] opacity-70">
                <span>Raw: {s.by_status.raw}</span>
                <span>Discussion: {s.by_status.in_discussion}</span>
                <span>Validated: {s.by_status.validated}</span>
                <span>Shelved: {s.by_status.shelved}</span>
            </div>
        </div>
    );

    return (
        <WidgetCard title="Ideas at a Glance">
            <div className="space-y-4">
                {row('Personal Ideas', summary.personal)}
                {row('Team Ideas', summary.team)}
            </div>
        </WidgetCard>
    );
}

function NotificationsWidget({ items }: { items: NotificationItem[] }) {
    return (
        <WidgetCard title="Notifications">
            {items.length === 0 ? (
                <p className="text-sm text-[#554339] opacity-60">You're all caught up.</p>
            ) : (
                <ul className="space-y-3">
                    {items.map((item) => (
                        <li key={item.id} className="text-sm text-[#554339]">
                            <span className="font-medium text-[#1c1c1a]">{item.type}</span>{' '}
                            <span className="text-xs opacity-60">
                                {new Date(item.created_at).toLocaleString()}
                            </span>
                        </li>
                    ))}
                </ul>
            )}
        </WidgetCard>
    );
}

function ActivityWidget({ items }: { items: ActivityItem[] }) {
    return (
        <WidgetCard title="Team Activity">
            {items.length === 0 ? (
                <p className="text-sm text-[#554339] opacity-60">No recent activity.</p>
            ) : (
                <ul className="space-y-3">
                    {items.map((item) => (
                        <li key={item.id} className="text-sm text-[#554339]">
                            <span className="font-medium text-[#1c1c1a]">{item.user_name}</span>{' '}
                            {item.type.replace(/_/g, ' ')}
                            <span className="block text-xs opacity-60">
                                {new Date(item.created_at).toLocaleString()}
                            </span>
                        </li>
                    ))}
                </ul>
            )}
        </WidgetCard>
    );
}