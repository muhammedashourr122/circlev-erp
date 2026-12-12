import { Flash } from '@/components/flash';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/app-layout';
import { Head, router } from '@inertiajs/react';

type Health = { state: 'ok' | 'stale' | 'none'; last_ok_at: string | null; hours_ago: number | null; copy_configured: boolean; last_error: string | null };
type Run = { id: number; status: string; file: string | null; size_bytes: number | null; error: string | null; finished_at: string | null };

export function BackupBanner({ health }: { health: Health }) {
    const bad = health.state !== 'ok';
    const text =
        health.state === 'none'
            ? 'مفيش نسخة احتياطية لحد دلوقتي!'
            : health.state === 'stale'
              ? `آخر نسخة ناجحة من ${health.hours_ago} ساعة. افحص إن اللاب شغّال.`
              : `آخر نسخة ناجحة من ${health.hours_ago} ساعة`;

    return (
        <div className={`rounded-lg border px-4 py-3 text-sm ${bad ? 'border-red-200 bg-red-50 text-red-800' : 'border-green-200 bg-green-50 text-green-800'}`}>
            <div className="font-medium">{bad ? '⚠ ' : '✓ '}{text}</div>
            {!health.copy_configured && <div className="mt-1">مفيش مكان لنسخة تانية برا اللاب. لو اللاب باظ، النسخة هتضيع معاه.</div>}
            {health.last_error && <div className="mt-1">آخر محاولة فشلت: {health.last_error}</div>}
        </div>
    );
}

const kb = (n: number | null) => (n === null ? '—' : n > 1048576 ? `${(n / 1048576).toFixed(1)} MB` : `${Math.max(1, Math.round(n / 1024))} KB`);

export default function Backups({ health, runs }: { health: Health; runs: Run[] }) {
    return (
        <AppLayout breadcrumbs={[{ title: 'النسخ الاحتياطي', href: '/backups' }]}>
            <Head title="النسخ الاحتياطي" />
            <div className="flex max-w-3xl flex-col gap-4 p-4">
                <Flash />
                <BackupBanner health={health} />
                <div>
                    <Button onClick={() => router.post('/backups/run')}>اعمل نسخة دلوقتي</Button>
                    <p className="text-muted-foreground mt-2 text-sm">بتتعمل لوحدها كل ليلة الساعة 3 الفجر طول ما اللاب شغّال. النسخة مشفّرة.</p>
                </div>
                <Card>
                    <CardHeader>
                        <CardTitle>آخر المحاولات</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <table className="w-full text-sm">
                            <thead>
                                <tr className="text-muted-foreground text-start">
                                    <th className="py-2 text-start">الوقت</th>
                                    <th className="text-start">النتيجة</th>
                                    <th className="text-start">الحجم</th>
                                    <th className="text-start">الملف</th>
                                </tr>
                            </thead>
                            <tbody>
                                {runs.length === 0 && (
                                    <tr>
                                        <td colSpan={4} className="text-muted-foreground py-4">
                                            لسه مفيش نسخ.
                                        </td>
                                    </tr>
                                )}
                                {runs.map((r) => (
                                    <tr key={r.id} className="border-t">
                                        <td className="py-2">{r.finished_at}</td>
                                        <td className={r.status === 'ok' ? 'text-green-700' : 'text-red-700'}>{r.status === 'ok' ? 'تمت' : 'فشلت'}</td>
                                        <td dir="ltr" className="text-start">{kb(r.size_bytes)}</td>
                                        <td className="text-muted-foreground" dir="ltr">{r.file ?? r.error}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}
