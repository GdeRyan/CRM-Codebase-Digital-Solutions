import { useEffect, useRef } from 'react';
import { usePage } from '@inertiajs/react';
import { toast } from 'sonner';

/**
 * Menghubungkan flash message Laravel ke Sonner toast.
 */
export function FlashToaster() {
    const { flash = {} } = usePage().props;
    const lastKey = useRef(null);

    const success = flash.success || null;
    const error = flash.error || null;
    const toastPayload = flash.toast || null;
    const key = JSON.stringify([success, error, toastPayload]);

    useEffect(() => {
        if (key === lastKey.current) {
            return;
        }

        lastKey.current = key;

        if (toastPayload?.message) {
            const type = toastPayload.type === 'error' ? 'error' : 'success';
            toast[type](toastPayload.message);
        }

        if (success) {
            toast.success(success);
        }

        if (error) {
            toast.error(error);
        }
    }, [key, success, error, toastPayload]);

    return null;
}
