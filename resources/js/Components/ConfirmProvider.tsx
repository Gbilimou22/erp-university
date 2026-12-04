import { createContext, ReactNode, useCallback, useContext, useRef, useState } from 'react';
import ConfirmDialog from '@/Components/ConfirmDialog';

type ConfirmOptions = {
    title: string;
    description: ReactNode;
    confirmLabel?: string;
    cancelLabel?: string;
    tone?: 'danger' | 'warning' | 'primary';
};

type ConfirmContextValue = (options: ConfirmOptions) => Promise<boolean>;

const ConfirmContext = createContext<ConfirmContextValue | null>(null);

/**
 * Expose une fonction permettant aux composants d’ouvrir une confirmation et d’attendre sa décision.
 */
export function useConfirm() {
    const confirm = useContext(ConfirmContext);
    if (!confirm) {
        throw new Error('useConfirm doit être utilisé dans ConfirmProvider.');
    }
    return confirm;
}

/**
 * Fournit le gestionnaire de confirmation partagé à toute l’application.
 */
export default function ConfirmProvider({ children }: { children: ReactNode }) {
    const [options, setOptions] = useState<ConfirmOptions | null>(null);
    const resolver = useRef<(confirmed: boolean) => void>(() => undefined);

    const confirm = useCallback((nextOptions: ConfirmOptions) => {
        setOptions(nextOptions);
        return new Promise<boolean>((resolve) => {
            resolver.current = resolve;
        });
    }, []);

    const close = (confirmed: boolean) => {
        resolver.current(confirmed);
        setOptions(null);
    };

    return (
        <ConfirmContext.Provider value={confirm}>
            {children}
            <ConfirmDialog
                show={options !== null}
                title={options?.title ?? ''}
                description={options?.description ?? null}
                confirmLabel={options?.confirmLabel}
                cancelLabel={options?.cancelLabel}
                tone={options?.tone}
                onConfirm={() => close(true)}
                onClose={() => close(false)}
            />
        </ConfirmContext.Provider>
    );
}
