import { BackupBanner } from '@/pages/shop/backups';
import AppLayout from '@/layouts/app-layout';
import { Head } from '@inertiajs/react';

export default function Dashboard({ backup }: { backup: React.ComponentProps<typeof BackupBanner>['health'] }) {
    return (
        <AppLayout breadcrumbs={[{ title: 'الرئيسية', href: '/dashboard' }]}>
            <Head title="الرئيسية" />
            <div className="flex max-w-3xl flex-col gap-4 p-4">
                <BackupBanner health={backup} />
                <p className="text-muted-foreground text-sm">الشاشات الأساسية (الأصناف، الأوردرات، المخزن) هتتضاف في المراحل الجاية.</p>
            </div>
        </AppLayout>
    );
}
