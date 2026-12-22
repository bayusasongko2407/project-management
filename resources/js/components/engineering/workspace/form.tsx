import {
    Children,
    cloneElement,
    createContext,
    isValidElement,
    useContext,
    useEffect,
    useId,
    useRef,
    useState,
} from 'react';
import type { FormHTMLAttributes, ReactElement, ReactNode } from 'react';

type ValidationErrors = Record<string, string[]>;
export const FormErrorsContext = createContext<ValidationErrors>({});
let submittingForm: HTMLFormElement | null = null;

export function currentForm(): HTMLFormElement | null {
    if (submittingForm) return submittingForm;
    if (typeof document === 'undefined') return null;
    return document.activeElement?.closest('form') ?? null;
}
export function reportValidation(
    form: HTMLFormElement | null,
    errors: ValidationErrors,
) {
    if (form?.isConnected)
        form.dispatchEvent(
            new CustomEvent('engineering:validation', { detail: errors }),
        );
}

export function ValidatedForm({
    children,
    onSubmit,
    ...props
}: FormHTMLAttributes<HTMLFormElement>) {
    const ref = useRef<HTMLFormElement>(null);
    const summary = useRef<HTMLDivElement>(null);
    const [errors, setErrors] = useState<ValidationErrors>({});
    const [labels, setLabels] = useState<Record<string, string>>({});
    useEffect(() => {
        const form = ref.current;
        const receive = (event: Event) => {
            const next = (event as CustomEvent<ValidationErrors>).detail;
            const names: Record<string, string> = {};
            for (const name of Object.keys(next)) {
                const field = form?.elements.namedItem(name);
                if (field instanceof HTMLElement) {
                    const label = field
                        .closest('label')
                        ?.querySelector('[data-field-label]')?.textContent;
                    if (label) names[name] = label;
                }
            }
            setLabels(names);
            setErrors(next);
            requestAnimationFrame(() => summary.current?.focus());
        };
        form?.addEventListener('engineering:validation', receive);
        return () =>
            form?.removeEventListener('engineering:validation', receive);
    }, []);
    const submit: NonNullable<
        FormHTMLAttributes<HTMLFormElement>['onSubmit']
    > = (event) => {
        setErrors({});
        const previous = submittingForm;
        submittingForm = event.currentTarget;
        try {
            onSubmit?.(event);
        } finally {
            submittingForm = previous;
        }
    };
    return (
        <FormErrorsContext value={errors}>
            <form {...props} ref={ref} onSubmit={submit}>
                {Object.keys(errors).length > 0 && (
                    <div
                        ref={summary}
                        tabIndex={-1}
                        role="alert"
                        className="rounded-lg border border-destructive/40 bg-destructive/5 p-4 text-sm text-destructive outline-none focus-visible:ring-2 focus-visible:ring-ring dark:bg-destructive/10"
                    >
                        <p className="font-semibold">
                            Periksa kembali isian berikut
                        </p>
                        <ul className="mt-2 list-inside list-disc space-y-1">
                            {Object.entries(errors).map(([name, messages]) => (
                                <li key={name}>
                                    <button
                                        type="button"
                                        className="text-left underline underline-offset-4"
                                        onClick={() => {
                                            const field =
                                                ref.current?.elements.namedItem(
                                                    name,
                                                );
                                            const control =
                                                field instanceof RadioNodeList
                                                    ? field[0]
                                                    : field;
                                            if (
                                                control instanceof HTMLElement
                                            ) {
                                                let disclosure =
                                                    control.closest('details');
                                                while (disclosure) {
                                                    disclosure.open = true;
                                                    disclosure =
                                                        disclosure.parentElement?.closest(
                                                            'details',
                                                        ) ?? null;
                                                }
                                                control.focus();
                                            }
                                        }}
                                    >
                                        {labels[name] && (
                                            <strong>{labels[name]} · </strong>
                                        )}
                                        {messages.join(' ')}
                                    </button>
                                </li>
                            ))}
                        </ul>
                    </div>
                )}
                {children}
            </form>
        </FormErrorsContext>
    );
}

export function FormField({
    label,
    children,
    hideLabel = false,
}: {
    label: string;
    hideLabel?: boolean;
    children: ReactNode;
}) {
    const errors = useContext(FormErrorsContext);
    const id = useId();
    let messages: string[] = [];
    const controls = Children.map(children, (child) => {
        if (!isValidElement(child)) return child;
        const element = child as ReactElement<{
            name?: string;
            'aria-describedby'?: string;
            'aria-invalid'?: boolean;
        }>;
        const name = element.props.name;
        if (!name || !errors[name]) return child;
        messages = errors[name];
        return cloneElement(element, {
            'aria-invalid': true,
            'aria-describedby': [element.props['aria-describedby'], id]
                .filter(Boolean)
                .join(' '),
        });
    });
    return (
        <label className="relative grid min-w-0 content-start gap-1.5 text-sm font-medium">
            <span
                data-field-label=""
                className={hideLabel ? 'sr-only' : undefined}
            >
                {label}
            </span>
            {controls}
            {messages.length > 0 && (
                <span id={id} className="text-xs font-normal text-destructive">
                    {messages.join(' ')}
                </span>
            )}
        </label>
    );
}
