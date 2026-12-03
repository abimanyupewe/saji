const currency = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    minimumFractionDigits: 0,
    maximumFractionDigits: 0,
});

const dateFormatter = new Intl.DateTimeFormat('id-ID', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
});

const dateTimeFormatter = new Intl.DateTimeFormat('id-ID', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
});

export function formatMoney(value: string | number | null | undefined): string {
    return currency.format(Number(value ?? 0));
}

export function formatDate(value: string | null | undefined): string {
    if (!value) {
        return '-';
    }

    return dateFormatter.format(new Date(value));
}

export function formatDateTime(value: string | null | undefined): string {
    if (!value) {
        return '-';
    }

    return dateTimeFormatter.format(new Date(value));
}

export function formatNumber(
    value: number | string | null | undefined,
): string {
    return new Intl.NumberFormat('id-ID').format(Number(value ?? 0));
}

export function today(): string {
    return new Date().toISOString().slice(0, 10);
}

export function startOfMonth(): string {
    const now = new Date();

    return new Date(now.getFullYear(), now.getMonth(), 1)
        .toISOString()
        .slice(0, 10);
}

export function orderTypeLabel(type: string): string {
    return type === 'dine_in' ? 'Dine-in' : 'Takeaway';
}

export function transactionStatusLabel(status: string): string {
    return status === 'completed' ? 'Selesai' : status;
}
