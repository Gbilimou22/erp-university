import { useEffect, useRef } from 'react';
import { usePage } from '@inertiajs/react';
import toast from 'react-hot-toast';

type FlashProps = {
    flash?: {
        success?: string;
        error?: string;
        warning?: string;
        info?: string;
    };
};

/**
 * Affiche les notifications temporaires envoyées par les réponses serveur.
 */
export default function FlashNotifications() {
    const { flash } = usePage().props as unknown as FlashProps;
    const rendered = useRef({
        success: '',
        error: '',
        warning: '',
        info: '',
    });

    useEffect(() => {
        if (flash?.success && rendered.current.success !== flash.success) {
            rendered.current.success = flash.success;
            toast.success(flash.success);
        }
        if (flash?.error && rendered.current.error !== flash.error) {
            rendered.current.error = flash.error;
            toast.error(flash.error);
        }
        if (flash?.warning && rendered.current.warning !== flash.warning) {
            rendered.current.warning = flash.warning;
            toast(flash.warning, { icon: '!' });
        }
        if (flash?.info && rendered.current.info !== flash.info) {
            rendered.current.info = flash.info;
            toast(flash.info, { icon: 'i' });
        }
    }, [flash]);

    return null;
}
