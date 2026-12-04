import { Moon, Sun } from 'lucide-react';
import { useTheme } from '@/Components/ThemeProvider';

/**
 * Permet à l’utilisateur de basculer entre les thèmes clair et sombre.
 */
export default function ThemeToggle({ compact = false }: { compact?: boolean }) {
    const { theme, ready, toggleTheme } = useTheme();
    const nextTheme = theme === 'dark' ? 'light' : 'dark';
    const label = nextTheme === 'dark' ? 'Mode sombre' : 'Mode clair';
    const Icon = nextTheme === 'dark' ? Moon : Sun;

    return (
        <button
            type="button"
            onClick={toggleTheme}
            aria-label={ready ? `Activer le ${label.toLowerCase()}` : 'Changer de thème'}
            aria-pressed={ready && theme === 'dark'}
            title={ready ? `Activer le ${label.toLowerCase()}` : 'Changer de thème'}
            className={`inline-flex min-h-10 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 ${compact ? 'shrink-0' : 'w-full'}`}
        >
            <Icon className="h-4 w-4 shrink-0" aria-hidden="true" />
            <span className={compact ? 'hidden sm:inline' : ''}>{ready ? label : 'Thème'}</span>
        </button>
    );
}
