const standard = new Intl.NumberFormat('fr-BE', { maximumFractionDigits: 4 });
const small = new Intl.NumberFormat('fr-BE', { maximumSignificantDigits: 3 });
const currencyAmount = new Intl.NumberFormat('fr-BE', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
});

export function formatAiCost(value: string | number, currency: string) {
    const number = Number(value);
    const formatter =
        number !== 0 && Math.abs(number) < 0.01 ? small : standard;
    return `${formatter.format(number)} ${currency}`;
}

export function formatAiPrice(value: number) {
    return `${currencyAmount.format(value)} EUR`;
}
