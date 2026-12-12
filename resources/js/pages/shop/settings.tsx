import { Flash } from '@/components/flash';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import InputError from '@/components/input-error';
import AppLayout from '@/layouts/app-layout';
import { Head, useForm } from '@inertiajs/react';

type Props = {
    settings: { shop_name: string; label_width_mm: number; label_height_mm: number };
    limits: { width_mm: [number, number]; height_mm: [number, number] };
};

export default function ShopSettings({ settings, limits }: Props) {
    const form = useForm({
        shop_name: settings.shop_name,
        label_width_mm: settings.label_width_mm,
        label_height_mm: settings.label_height_mm,
    });

    return (
        <AppLayout breadcrumbs={[{ title: 'إعدادات المحل', href: '/shop/settings' }]}>
            <Head title="إعدادات المحل" />
            <div className="flex max-w-2xl flex-col gap-4 p-4">
                <Flash />
                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        form.put('/shop/settings', { preserveScroll: true });
                    }}
                >
                    <Card>
                        <CardHeader>
                            <CardTitle>إعدادات المحل</CardTitle>
                            <CardDescription>ممكن تغيّرها في أي وقت، وبتتطبق على الطباعة الجاية.</CardDescription>
                        </CardHeader>
                        <CardContent className="grid gap-5">
                            <div className="grid gap-2">
                                <Label htmlFor="shop_name">اسم المحل</Label>
                                <Input id="shop_name" value={form.data.shop_name} onChange={(e) => form.setData('shop_name', e.target.value)} />
                                <InputError message={form.errors.shop_name} />
                            </div>

                            <div>
                                <div className="mb-2 text-sm font-medium">مقاس ملصق الصنف (بالمليمتر)</div>
                                <div className="grid grid-cols-2 gap-4">
                                    <div className="grid gap-2">
                                        <Label htmlFor="w">العرض ({limits.width_mm[0]}–{limits.width_mm[1]})</Label>
                                        <Input
                                            id="w"
                                            type="number"
                                            inputMode="numeric"
                                            value={form.data.label_width_mm}
                                            onChange={(e) => form.setData('label_width_mm', Number(e.target.value))}
                                        />
                                        <InputError message={form.errors.label_width_mm} />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="h">الارتفاع ({limits.height_mm[0]}–{limits.height_mm[1]})</Label>
                                        <Input
                                            id="h"
                                            type="number"
                                            inputMode="numeric"
                                            value={form.data.label_height_mm}
                                            onChange={(e) => form.setData('label_height_mm', Number(e.target.value))}
                                        />
                                        <InputError message={form.errors.label_height_mm} />
                                    </div>
                                </div>
                                <p className="text-muted-foreground mt-2 text-sm">
                                    الطابعة بتطبع لحد 10 سم عرض. بوالص بوسطة (10×15 سم) بتفضل بتتطبع من النظام الحالي.
                                </p>
                            </div>

                            <div>
                                <Button type="submit" disabled={form.processing}>
                                    حفظ
                                </Button>
                            </div>
                        </CardContent>
                    </Card>
                </form>
            </div>
        </AppLayout>
    );
}
