import { Download, FileSpreadsheet } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { toast } from 'sonner';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { periodQuery, type Period } from '@/lib/analytics';
import { request } from '@/lib/http';
import { t } from '@/lib/i18n';

interface Status {
    status: 'pending' | 'processing' | 'completed' | 'failed';
    error_message: string | null;
    download_url: string | null;
}

/**
 * Builds the Excel workbook of the period and filters on the queue, follows it, and offers the file.
 */
export function ExportButton({ siteKey, period, filters }: { siteKey: string; period: Period; filters: Record<string, string> }) {
    const [busy, setBusy] = useState(false);
    const timer = useRef<ReturnType<typeof setTimeout> | null>(null);

    useEffect(() => () => {
        if (timer.current) {
            clearTimeout(timer.current);
        }
    }, []);

    const follow = (url: string, toastId: string | number, attempt = 0) => {
        timer.current = setTimeout(async () => {
            try {
                const status = await request<Status>(url);
                if (status.status === 'completed' && status.download_url) {
                    setBusy(false);
                    toast.success(t('The export is ready.'), {
                        id: toastId,
                        duration: 20000,
                        icon: <FileSpreadsheet className="size-4" />,
                        action: { label: t('Download'), onClick: () => window.location.assign(status.download_url!) },
                    });
                    window.location.assign(status.download_url);

                    return;
                }
                if (status.status === 'failed') {
                    setBusy(false);
                    toast.error(status.error_message ?? t('The export failed.'), { id: toastId });

                    return;
                }
                if (attempt > 150) {
                    setBusy(false);
                    toast.warning(t('The export is taking long: is a queue worker running?'), { id: toastId });

                    return;
                }
                follow(url, toastId, attempt + 1);
            } catch {
                setBusy(false);
                toast.error(t('The export failed.'), { id: toastId });
            }
        }, attempt < 5 ? 1000 : 2000);
    };

    const start = async () => {
        setBusy(true);
        const toastId = toast.loading(t('Preparing the Excel file…'));
        try {
            const answer = await request<{ status_url: string }>(`/sites/${siteKey}/exports`, { method: 'POST', body: periodQuery(period, filters) });
            follow(answer.status_url, toastId);
        } catch (error) {
            setBusy(false);
            toast.error((error as Error).message || t('The export failed.'), { id: toastId });
        }
    };

    return (
        <Button variant="outline" onClick={start} disabled={busy}>
            {busy ? <Spinner /> : <Download className="size-4" />}
            <span className="hidden sm:inline">{t('Export')}</span>
        </Button>
    );
}
