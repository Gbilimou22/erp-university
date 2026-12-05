import { Link, router, usePage } from '@inertiajs/react';
import { Bell, Check, X } from 'lucide-react';
import { useState } from 'react';
import type { AppNotification, PageProps } from '@/types';

export default function NotificationCenter() {
    const { notifications } = usePage<PageProps>().props;
    const [open, setOpen] = useState(false);
    const items = notifications?.items ?? [];
    const unreadCount = notifications?.unread_count ?? 0;

    const openNotification = (notification: AppNotification) => {
        router.patch(route('notifications.read', notification.id), {}, {
            preserveScroll: true,
            onSuccess: () => {
                setOpen(false);
                router.visit(notification.url);
            },
        });
    };

    return <div className="relative shrink-0">
        <button
            type="button"
            aria-label={`Notifications non lues : ${unreadCount}`}
            aria-expanded={open}
            aria-controls="notification-center-panel"
            onClick={() => setOpen(current => !current)}
            className="relative inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 shadow-sm transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-blue-500"
        >
            <Bell className="h-5 w-5" aria-hidden="true" />
            {unreadCount > 0 && <span className="absolute -right-1 -top-1 inline-flex min-w-5 items-center justify-center rounded-full bg-rose-600 px-1 text-[10px] font-bold leading-5 text-white">{unreadCount > 99 ? '99+' : unreadCount}</span>}
        </button>
        {open && <section id="notification-center-panel" aria-label="Centre de notifications" className="absolute right-0 z-50 mt-2 w-64 max-w-[calc(100vw-2rem)] overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl">
            <div className="flex items-center justify-between border-b border-slate-100 px-4 py-3">
                <div><h2 className="font-bold text-slate-900">Notifications</h2><p className="text-xs text-slate-500">{unreadCount} non lue{unreadCount === 1 ? '' : 's'}</p></div>
                <button type="button" aria-label="Fermer les notifications" onClick={() => setOpen(false)} className="rounded-lg p-2 text-slate-500 hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-blue-500"><X className="h-4 w-4" /></button>
            </div>
            {items.length === 0 ? <p className="px-4 py-6 text-center text-sm text-slate-500">Aucune notification non lue.</p> : <ul className="max-h-[min(70vh,28rem)] divide-y divide-slate-100 overflow-y-auto">{items.map(notification => <li key={notification.id} className="p-3">
                <div className="flex items-start gap-3">
                    <span className="mt-1 rounded-full bg-blue-50 p-1.5 text-blue-700"><Bell className="h-3.5 w-3.5" aria-hidden="true" /></span>
                    <div className="min-w-0 flex-1">
                        <Link href={notification.url} onClick={event => {
                            event.preventDefault();
                            openNotification(notification);
                        }} className="block rounded focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <span className="block text-sm font-semibold text-slate-900">{notification.title}</span>
                            <span className="mt-1 block text-xs leading-5 text-slate-600">{notification.message}</span>
                            {notification.created_at && <time className="mt-1 block text-[11px] text-slate-400">{new Intl.DateTimeFormat('fr-FR', { dateStyle: 'short', timeStyle: 'short' }).format(new Date(notification.created_at))}</time>}
                        </Link>
                        <button type="button" onClick={() => router.patch(route('notifications.read', notification.id), {}, { preserveScroll: true })} className="mt-2 inline-flex items-center gap-1 text-xs font-semibold text-blue-700 hover:text-blue-900 focus:outline-none focus:underline">
                            <Check className="h-3.5 w-3.5" aria-hidden="true" />Marquer comme lue
                        </button>
                    </div>
                </div>
            </li>)}</ul>}
        </section>}
    </div>;
}
