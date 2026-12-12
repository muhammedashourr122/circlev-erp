import { type SharedData } from '@/types';
import { usePage } from '@inertiajs/react';

export function Flash() {
    const { flash } = usePage<SharedData>().props;
    if (!flash?.status && !flash?.error) return null;

    return (
        <div
            className={`rounded-lg border px-4 py-3 text-sm ${
                flash.error ? 'border-red-200 bg-red-50 text-red-800' : 'border-green-200 bg-green-50 text-green-800'
            }`}
        >
            {flash.error ?? flash.status}
        </div>
    );
}
