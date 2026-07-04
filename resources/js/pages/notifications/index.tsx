import { Head, router, usePage } from '@inertiajs/react';
import AppLayout from '@/layouts/AppLayout';

interface NotificationData {
    idea_id?: number;
    comment_id?: number;
    commenter_id?: number;
    is_reply?: boolean;
    voter_id?: number;
    vote?: 'up' | 'down';
    old_status?: string;
    new_status?: string;
    changed_by?: number;
    team_id?: number;
    team_invite_id?: number;
    invited_by?: number;
    role?: string;
}

interface DatabaseNotification {
    id: string;
    type: string;
    data: NotificationData;
    read_at: string | null;
    created_at: string;
}

interface PaginatedNotifications {
    data: DatabaseNotification[];
    current_page: number;
    last_page: number;
}

interface Props {
    notifications: PaginatedNotifications;
    [key: string]: unknown;
}

const typeConfig: Record<string, { label: string; icon: string }> = {
    'App\\Notifications\\IdeaStatusChangedNotification': { label: 'Status Changed', icon: 'sync_alt' },
    'App\\Notifications\\CommentPostedNotification': { label: 'New Comment', icon: 'chat_bubble' },
    'App\\Notifications\\IdeaVotedNotification': { label: 'New Vote', icon: 'thumb_up' },
    'App\\Notifications\\TeamInviteNotification': { label: 'Team Invitation', icon: 'group_add' },
};

function timeAgo(dateString: string): string {
    const seconds = Math.floor((Date.now() - new Date(dateString).getTime()) / 1000);

    if (seconds < 60) return 'just now';

    const minutes = Math.floor(seconds / 60);

    if (minutes < 60) return `${minutes} min${minutes === 1 ? '' : 's'} ago`;

    const hours = Math.floor(minutes / 60);

    if (hours < 24) return `${hours} hour${hours === 1 ? '' : 's'} ago`;

    const days = Math.floor(hours / 24);

    return `${days} day${days === 1 ? '' : 's'} ago`;
}

export default function NotificationsIndex() {
    const { notifications } = usePage<Props>().props;
    const items = notifications.data;
    const hasUnread = items.some((n) => n.read_at === null);

    const markAllRead = () => {
        router.post(route('notifications.read-all'), {}, { preserveScroll: true });
    };

    const markOneRead = (id: string) => {
        router.patch(route('notifications.read', id), {}, { preserveScroll: true });
    };

    return (
        <AppLayout active="notifications">
            <Head title="Notifications | IdeaForge" />
            <div className="max-w-3xl mx-auto px-6 py-8">
                <div className="flex items-end justify-between mb-6">
                    <div>
                        <h1 className="text-3xl font-bold text-on-surface">Notifications</h1>
                        <p className="text-on-surface-variant mt-1">Stay updated with your active ideas and team movements.</p>
                    </div>
                    <button
                        onClick={markAllRead}
                        disabled={!hasUnread}
                        className="flex items-center gap-2 px-4 py-2 border border-outline-variant text-on-surface-variant text-sm font-medium rounded-lg hover:bg-surface-container transition-all disabled:opacity-50 disabled:cursor-not-allowed"
                    >
                        <span className="material-symbols-outlined text-lg">{hasUnread ? 'done_all' : 'check_circle'}</span>
                        {hasUnread ? 'Mark all as read' : 'All Read'}
                    </button>
                </div>

                <div className="space-y-1">
                    {items.length === 0 && (
                        <p className="text-on-surface-variant text-sm px-2 py-8 text-center">No notifications yet.</p>
                    )}
                    {items.map((n) => (
                        <NotificationItem key={n.id} notification={n} onRead={markOneRead} />
                    ))}
                </div>
            </div>
        </AppLayout>
    );
}

function NotificationItem({ notification: n, onRead }: { notification: DatabaseNotification; onRead: (id: string) => void }) {
    const config = typeConfig[n.type] ?? { label: 'Notification', icon: 'notifications' };
    const unread = n.read_at === null;

    return (
        <div
            onClick={() => unread && onRead(n.id)}
            className={`group flex items-start gap-4 p-4 rounded-xl relative transition-all cursor-pointer
                ${unread
                    ? 'bg-white border border-outline-variant/30 hover:shadow-sm'
                    : 'bg-surface-container-lowest/50 border border-transparent hover:bg-surface-container-low'
                }`}
        >
            {unread && (
                <div className="absolute right-6 top-1/2 -translate-y-1/2 w-2 h-2 rounded-full bg-primary" />
            )}

            <div className="w-12 h-12 rounded-lg bg-surface-container border border-outline-variant/20 flex items-center justify-center shrink-0 text-primary">
                <span className="material-symbols-outlined">{config.icon}</span>
            </div>

            <div className="flex-1 pr-6">
                <p className="text-sm text-on-surface">
                    {config.label === 'New Comment'
                        ? (n.data.is_reply ? 'Someone replied to a comment on your idea.' : 'Someone commented on your idea.')
                        : config.label === 'New Vote'
                        ? `Someone voted ${n.data.vote} on your idea.`
                        : config.label === 'Status Changed'
                        ? `Status changed from ${n.data.old_status} to ${n.data.new_status}.`
                        : `You've been invited to join a team as ${n.data.role}.`}
                </p>
                <div className="flex items-center gap-2 mt-1 text-on-surface-variant text-xs">
                    <span>{config.label}</span>
                    <span>•</span>
                    <span>{timeAgo(n.created_at)}</span>
                </div>
            </div>
        </div>
    );
}