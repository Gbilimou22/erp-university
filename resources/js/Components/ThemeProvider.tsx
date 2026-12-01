import { createContext, PropsWithChildren, useContext, useEffect, useState } from 'react';

type Theme = 'light' | 'dark';

type ThemeContextValue = {
    theme: Theme;
    ready: boolean;
    toggleTheme: () => void;
};

const ThemeContext = createContext<ThemeContextValue | null>(null);
const storageKey = 'university-erp-theme';

export function ThemeProvider({ children }: PropsWithChildren) {
    const [theme, setTheme] = useState<Theme>('light');
    const [ready, setReady] = useState(false);

    useEffect(() => {
        try {
            const storedTheme = window.localStorage.getItem(storageKey);
            if (storedTheme === 'light' || storedTheme === 'dark') {
                setTheme(storedTheme);
            }
        } catch (error) {
            console.error('Impossible de lire la préférence de thème enregistrée.', error);
        }

        setReady(true);
    }, []);

    useEffect(() => {
        if (!ready) return;

        document.documentElement.dataset.theme = theme === 'dark' ? 'dark' : 'erp';
        document.documentElement.style.colorScheme = theme;

        try {
            window.localStorage.setItem(storageKey, theme);
        } catch (error) {
            console.error('Impossible d’enregistrer la préférence de thème.', error);
        }
    }, [ready, theme]);

    const toggleTheme = () => setTheme((currentTheme) => currentTheme === 'dark' ? 'light' : 'dark');

    return (
        <ThemeContext.Provider value={{ theme, ready, toggleTheme }}>
            {children}
        </ThemeContext.Provider>
    );
}

export function useTheme(): ThemeContextValue {
    const context = useContext(ThemeContext);
    if (!context) {
        throw new Error('useTheme doit être utilisé dans un ThemeProvider.');
    }

    return context;
}
