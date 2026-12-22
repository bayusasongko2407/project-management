import { Link } from '@inertiajs/react';
import { Workflow } from 'lucide-react';
import { home } from '@/routes';
import type { AuthLayoutProps } from '@/types';

export default function AuthLayout({
    children,
    title = '',
    description = '',
}: AuthLayoutProps) {
    return (
        <div className="flex min-h-svh flex-col bg-muted/40 px-4 py-8 sm:px-6">
            <div className="mx-auto flex w-full max-w-md flex-1 flex-col justify-center">
                <div className="overflow-hidden rounded-lg border bg-card text-card-foreground shadow-xs">
                    <div className="border-b bg-muted/35 px-6 py-6 sm:px-8">
                        <Link
                            href={home()}
                            className="inline-flex items-center gap-2 rounded-md font-medium focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-ring"
                        >
                            <span className="grid size-9 place-items-center rounded-md bg-primary text-primary-foreground">
                                <Workflow
                                    className="size-5"
                                    aria-hidden="true"
                                />
                            </span>
                            <span className="text-xl font-semibold tracking-tight">
                                Engiboard
                            </span>
                        </Link>
                        <div className="mt-6 space-y-2">
                            <h1 className="text-2xl font-semibold tracking-tight">
                                {title}
                            </h1>
                            <p className="text-sm leading-relaxed text-muted-foreground">
                                {description}
                            </p>
                        </div>
                    </div>
                    <div className="px-6 py-6 sm:px-8">{children}</div>
                </div>
            </div>
        </div>
    );
}
