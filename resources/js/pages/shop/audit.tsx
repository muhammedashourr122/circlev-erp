import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/app-layout';
import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';

type Log = {
    id: number;
    action: string;
    user: string | null;
    subject: string | null;
    before: Record<string, unknown> | null;
    after: Record<string, unknown> | null;
    meta: Record<string, unknown> | null;
    ip: string | null;
    created_at: string;
};
type Paginated = { data: Log[]; links: { url: string | null; label: string; active: boolean }[]; total: number };

export default function Audit({ logs, filter }: { logs: Paginated; filter: string }) {
    const [q, setQ] = useState(filter);

    return (
        <AppLayout breadcrumbs={[{ title: 'سجل العمليات', href: '/audit' }]}>
            <Head title="سجل العمليات" />
            <div className="flex flex-col gap-4 p-4">
                <form
                    className="flex max-w-md gap-2"
                    onSubmit={(e) => {
                        e.preventDefault();
                        router.get('/audit', { action: q }, { preserveState: true });
                    }}
                >
                    <Input value={q} onChange={(e) => setQ(e.target.value)} placeholder="فلتر بنوع العملية (مثلًا auth أو backup)" dir="ltr" />
                    <Button type="submit">بحث</Button>
                </form>
                <p className="text-muted-foreground text-sm">السجل للقراءة فقط. مفيش حد يقدر يعدّل فيه أو يمسح منه ({logs.total} سجل).</p>
                <div className="overflow-x-auto rounded-lg border">
                    <table className="w-full text-sm">
                        <thead className="bg-muted/50">
                            <tr>
                                <th className="p-2 text-start">الوقت</th>
                                <th className="p-2 text-start">العملية</th>
                                <th className="p-2 text-start">المستخدم</th>
                                <th className="p-2 text-start">على إيه</th>
                                <th className="p-2 text-start">التفاصيل</th>
                            </tr>
                        </thead>
                        <tbody>
                            {logs.data.map((l) => (
                                <tr key={l.id} className="border-t align-top">
                                    <td className="p-2 whitespace-nowrap">{l.created_at}</td>
                                    <td className="p-2" dir="ltr">{l.action}</td>
                                    <td className="p-2">{l.user ?? '—'}</td>
                                    <td className="p-2" dir="ltr">{l.subject ?? '—'}</td>
                                    <td className="text-muted-foreground p-2 text-xs" dir="ltr">
                                        {[l.before && `before: ${JSON.stringify(l.before)}`, l.after && `after: ${JSON.stringify(l.after)}`, l.meta && JSON.stringify(l.meta)]
                                            .filter(Boolean)
                                            .join('  ')}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
                <div className="flex flex-wrap gap-1">
                    {logs.links.map((link, i) =>
                        link.url ? (
                            <Link key={i} href={link.url} className={`rounded border px-3 py-1 text-sm ${link.active ? 'bg-primary text-primary-foreground' : ''}`} dangerouslySetInnerHTML={{ __html: link.label }} />
                        ) : null,
                    )}
                </div>
            </div>
        </AppLayout>
    );
}
