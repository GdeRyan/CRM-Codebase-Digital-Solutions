import { useEffect, useState } from 'react';
import { Toaster as Sonner } from 'sonner';

function Toaster(props) {
    const [theme, setTheme] = useState('dark');

    useEffect(() => {
        const root = document.documentElement;
        const sync = () => setTheme(root.classList.contains('dark') ? 'dark' : 'light');
        sync();

        const observer = new MutationObserver(sync);
        observer.observe(root, { attributes: true, attributeFilter: ['class'] });

        return () => observer.disconnect();
    }, []);

    return (
        <Sonner
            theme={theme}
            position="bottom-right"
            closeButton
            toastOptions={{
                classNames: {
                    toast: 'border border-border bg-card text-card-foreground rounded-xl',
                    description: 'text-muted-foreground',
                    actionButton: 'bg-primary text-primary-foreground',
                    cancelButton: 'bg-muted text-muted-foreground',
                    closeButton: 'border-border bg-card text-muted-foreground',
                },
            }}
            {...props}
        />
    );
}

export { Toaster };
