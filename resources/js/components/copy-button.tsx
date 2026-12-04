import { Check, Copy } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import { Button } from '@/components/ui/button';
import { t } from '@/lib/i18n';

export async function copy(text: string): Promise<boolean> {
    try {
        await navigator.clipboard.writeText(text);

        return true;
    } catch {
        return false;
    }
}

export function CopyButton({ text, label, variant = 'outline', size = 'sm' }: { text: string; label?: string; variant?: 'outline' | 'ghost' | 'default' | 'secondary'; size?: 'sm' | 'xs' | 'icon-sm' }) {
    const [done, setDone] = useState(false);

    return (
        <Button
            type="button"
            variant={variant}
            size={size}
            onClick={async () => {
                if (await copy(text)) {
                    setDone(true);
                    setTimeout(() => setDone(false), 1600);
                } else {
                    toast.error(t('Copy it by hand: the browser did not allow copying.'));
                }
            }}
            aria-label={label ?? t('Copy')}
        >
            {done ? <Check className="text-success" /> : <Copy />}
            {size !== 'icon-sm' && (done ? t('Copied') : (label ?? t('Copy')))}
        </Button>
    );
}

/** A block of code to copy: the tracking snippet, an API call. */
export function CodeBlock({ code, label }: { code: string; label?: string }) {
    return (
        <div className="group relative">
            <pre className="overflow-x-auto rounded-lg border bg-muted/50 p-4 pr-24 font-mono text-xs leading-relaxed whitespace-pre-wrap break-all">{code}</pre>
            <div className="absolute top-2 right-2">
                <CopyButton text={code} label={label} size="xs" />
            </div>
        </div>
    );
}
