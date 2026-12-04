import { cn } from '@/lib/utils';

/** The IndieStats mark: a rising line on navy, as in the favicon. */
export function LogoMark({ className }: { className?: string }) {
    return (
        <svg viewBox="0 0 32 32" aria-hidden="true" className={cn('size-8 shrink-0', className)}>
            <rect width="32" height="32" rx="7" fill="#0C1929" />
            <path d="M7.5 21.5 L12.5 14.5 L17 18.5 L24.5 9.5" stroke="#2DD4BF" strokeWidth="2.2" strokeLinecap="round" strokeLinejoin="round" fill="none" />
            <circle cx="24.5" cy="9.5" r="1.6" fill="#2DD4BF" />
        </svg>
    );
}
