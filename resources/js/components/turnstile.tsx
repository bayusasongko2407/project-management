import { useEffect, useRef, useState } from 'react';
import { Button } from '@/components/ui/button';

type TurnstileApi = {
    render: (
        container: HTMLElement,
        options: {
            sitekey: string;
            action: string;
            size: 'flexible';
            'response-field': false;
            callback: (token: string) => void;
            'expired-callback': () => void;
            'error-callback': () => void;
            'timeout-callback': () => void;
        },
    ) => string;
    remove: (widgetId: string) => void;
};

declare global {
    interface Window {
        turnstile?: TurnstileApi;
    }
}

let loading: Promise<TurnstileApi> | undefined;

function loadTurnstile(): Promise<TurnstileApi> {
    if (window.turnstile) return Promise.resolve(window.turnstile);
    if (loading) return loading;
    loading = new Promise<TurnstileApi>((resolve, reject) => {
        const script = document.createElement('script');
        script.src =
            'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';
        script.async = true;
        const failed = () => {
            script.remove();
            loading = undefined;
            reject(new Error('Turnstile unavailable'));
        };
        script.onload = () => {
            if (window.turnstile) resolve(window.turnstile);
            else failed();
        };
        script.onerror = failed;
        document.head.appendChild(script);
    });
    return loading;
}

export default function Turnstile({
    siteKey,
    action,
    token,
    onToken,
}: {
    siteKey: string;
    action: 'login' | 'password_reset';
    token: string;
    onToken: (token: string) => void;
}) {
    const container = useRef<HTMLDivElement>(null);
    const [retry, setRetry] = useState(0);
    const [failed, setFailed] = useState(false);

    useEffect(() => {
        if (!siteKey) return;
        let live = true;
        let api: TurnstileApi | undefined;
        let widgetId: string | undefined;
        const unavailable = () => {
            if (live) {
                onToken('');
                setFailed(true);
            }
        };
        loadTurnstile()
            .then((loaded) => {
                if (!live || !container.current) return;
                api = loaded;
                widgetId = loaded.render(container.current, {
                    sitekey: siteKey,
                    action,
                    size: 'flexible',
                    'response-field': false,
                    callback: (value) => {
                        if (live) {
                            setFailed(false);
                            onToken(value);
                        }
                    },
                    'expired-callback': unavailable,
                    'error-callback': unavailable,
                    'timeout-callback': unavailable,
                });
            })
            .catch(unavailable);
        return () => {
            live = false;
            if (widgetId !== undefined) api?.remove(widgetId);
        };
    }, [siteKey, action, onToken, retry]);

    return (
        <div className="grid gap-2">
            <input type="hidden" name="cf-turnstile-response" value={token} />
            {siteKey ? (
                <>
                    <div
                        ref={container}
                        className="min-h-[65px] min-w-0"
                        aria-label="Verifikasi keamanan Cloudflare"
                    />
                    {failed && (
                        <div className="flex flex-wrap items-center gap-2">
                            <p
                                role="alert"
                                className="text-sm text-destructive"
                            >
                                Verifikasi belum berhasil.
                            </p>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={() => {
                                    onToken('');
                                    setFailed(false);
                                    setRetry((value) => value + 1);
                                }}
                            >
                                Ulangi verifikasi
                            </Button>
                        </div>
                    )}
                    {!failed && !token && (
                        <p
                            role="status"
                            className="text-xs text-muted-foreground"
                        >
                            Menunggu verifikasi keamanan…
                        </p>
                    )}
                </>
            ) : (
                <p role="alert" className="text-sm text-destructive">
                    Verifikasi keamanan belum tersedia. Hubungi Administrator.
                </p>
            )}
        </div>
    );
}
