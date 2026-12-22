import { createContext, useContext } from 'react';
import type { CurrencyDisplay } from '@/api/engineering';

export const CurrencySymbolsContext = createContext<{
    symbols: Record<string, string>;
    formats: Record<string, CurrencyDisplay>;
    quantityFormat?: CurrencyDisplay;
}>({ symbols: { IDR: 'Rp' }, formats: {} });

const separators = { comma: ',', dot: '.', space: '\u00a0', none: '' };

function formatDecimal(
    value: string,
    format: CurrencyDisplay,
    minimumDecimals: number,
    trimZeros: boolean,
): string {
    const [whole, fraction = ''] = value.split('.');
    const negative = whole.startsWith('-');
    let integer = negative ? whole.slice(1) : whole;
    let decimal = (trimZeros ? fraction.replace(/0+$/, '') : fraction).padEnd(
        minimumDecimals,
        '0',
    );
    const places = format.decimal_places;
    // Round display values with integer arithmetic to retain precision for large amounts.
    if (places != null) {
        const digits = fraction.padEnd(places, '0');
        const units = BigInt(integer + digits.slice(0, places));
        const rounded = (
            units + (Number(fraction[places] ?? '0') >= 5 ? 1n : 0n)
        )
            .toString()
            .padStart(places + 1, '0');
        integer = places === 0 ? rounded : rounded.slice(0, -places);
        decimal = places === 0 ? '' : rounded.slice(-places);
    }
    integer = integer.replace(
        /\B(?=(\d{3})+(?!\d))/g,
        separators[format.group_separator ?? 'dot'],
    );
    const decimals =
        decimal === ''
            ? ''
            : separators[format.decimal_separator ?? 'comma'] + decimal;
    const sign = negative && /[1-9]/.test(integer + decimal) ? '-' : '';
    return `${sign}${integer}${decimals}`;
}

export function formatMoney(
    value: string | null | undefined,
    currency: string,
    symbols: Record<string, string>,
    empty = '—',
    format: CurrencyDisplay = {},
): string {
    if (value == null || value === '') return empty;
    const number = formatDecimal(
        value,
        format,
        currency === 'IDR' ? 0 : 2,
        currency === 'IDR' && !/[1-9]/.test(value.split('.')[1] ?? ''),
    );
    const symbol = symbols[currency] ?? (currency === 'IDR' ? 'Rp' : currency);
    return number.startsWith('-')
        ? `-${symbol} ${number.slice(1)}`
        : `${symbol} ${number}`;
}

export function formatQuantity(
    value: string | null | undefined,
    format: CurrencyDisplay = {},
    empty = '—',
): string {
    return value == null || value === ''
        ? empty
        : formatDecimal(value, format, 0, true);
}

// Native numeric inputs use an ungrouped decimal value regardless of display preferences.
export function quantityInputValue(value: string | null | undefined): string {
    return formatQuantity(
        value,
        { decimal_separator: 'dot', group_separator: 'none' },
        '',
    );
}

export function useQuantityFormat() {
    const { quantityFormat } = useContext(CurrencySymbolsContext);
    return (value: string | null | undefined, empty = '—') =>
        formatQuantity(value, quantityFormat, empty);
}

export function useCurrencyFormat() {
    const { symbols, formats } = useContext(CurrencySymbolsContext);
    return (value: string | null | undefined, currency = 'IDR', empty = '—') =>
        formatMoney(value, currency, symbols, empty, formats[currency]);
}
