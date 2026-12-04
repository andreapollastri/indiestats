import { t } from '@/lib/i18n';

export function roleName(role: string | null | undefined): string {
    return role === 'admin' ? t('Administrator') : t('Base user');
}
