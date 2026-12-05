import { AuditLogView, type AuditLogProps } from '@/components/audit-log-view';
import { Page } from '@/components/page';
import { t } from '@/lib/i18n';

export default function AuditIndex(props: AuditLogProps) {
    return (
        <Page title={t('Audit log')} description={t('Who signed in, who tried, and who changed what.')} width="full">
            <AuditLogView {...props} t={t} />
        </Page>
    );
}
