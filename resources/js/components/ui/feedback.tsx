import { AlertCircle, LoaderCircle } from 'lucide-react';
import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

type FeedbackProps = {
    children: ReactNode;
    className?: string;
};

export function ErrorNotice({ children, className }: FeedbackProps) {
    return (
        <div
            role="alert"
            className={cn(
                'flex items-start gap-3 rounded-lg border border-destructive/40 bg-destructive/5 p-3 text-sm text-destructive dark:bg-destructive/10',
                className,
            )}
        >
            <AlertCircle
                className="mt-0.5 size-4 shrink-0"
                aria-hidden="true"
            />
            <div className="min-w-0">{children}</div>
        </div>
    );
}

export function LoadingNotice({ children, className }: FeedbackProps) {
    return (
        <div
            role="status"
            className={cn(
                'flex min-h-11 items-center gap-2 rounded-lg border border-dashed bg-muted/35 px-3 py-2 text-sm text-muted-foreground',
                className,
            )}
        >
            <LoaderCircle
                className="size-4 shrink-0 animate-spin motion-reduce:animate-none"
                aria-hidden="true"
            />
            <span>{children}</span>
        </div>
    );
}

export function EmptyNotice({ children, className }: FeedbackProps) {
    return (
        <div
            className={cn(
                'rounded-lg border border-dashed bg-muted/20 px-4 py-6 text-center text-sm text-muted-foreground',
                className,
            )}
        >
            {children}
        </div>
    );
}
