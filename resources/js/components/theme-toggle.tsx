import { Moon, Sun } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { useAppearance } from '@/hooks/use-appearance';
import { cn } from '@/lib/utils';

/**
 * One-click light/dark switch. The icon shows the current mode (sun = light,
 * moon = dark); clicking flips it and stores the choice like the Appearance
 * settings page does.
 */
export function ThemeToggle({ className }: { className?: string }) {
    const { resolvedAppearance, updateAppearance } = useAppearance();
    const dark = resolvedAppearance === 'dark';

    return (
        <Button
            type="button"
            variant="ghost"
            size="icon"
            className={cn('size-9', className)}
            onClick={() => updateAppearance(dark ? 'light' : 'dark')}
            aria-label={dark ? 'Switch to light mode' : 'Switch to dark mode'}
            title={dark ? 'Dark mode' : 'Light mode'}
        >
            {dark ? <Moon className="size-5" /> : <Sun className="size-5" />}
        </Button>
    );
}
