export function formatIdr(amount: number | null | undefined): string {
    const val = Number(amount ?? 0);
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(val);
}

export function formatNumber(amount: number | null | undefined): string {
    return new Intl.NumberFormat('id-ID').format(Number(amount ?? 0));
}

export function newIdempotencyKey(): string {
    if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') {
        return crypto.randomUUID();
    }
    return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (c) => {
        const r = (Math.random() * 16) | 0;
        const v = c === 'x' ? r : (r & 0x3) | 0x8;
        return v.toString(16);
    });
}

export function txTypeLabel(type: string): string {
    const map: Record<string, string> = {
        TOPUP: 'Top-Up Saldo',
        ENTRY_CHARGE: 'Tiket Masuk',
        CARD_ISSUANCE: 'Biaya Kartu Baru',
        CARD_REPLACEMENT: 'Ganti Kartu Hilang',
        REFUND: 'Refund',
        REVERSAL: 'Reversal',
        MANUAL_ADJUSTMENT: 'Penyesuaian',
    };
    return map[type] ?? type;
}

export function formatCompactIdr(amount: number | null | undefined): string {
    const val = Number(amount ?? 0);
    if (val >= 1_000_000_000) return `${(val / 1_000_000_000).toFixed(1).replace('.0', '')}M`;
    if (val >= 1_000_000) return `${(val / 1_000_000).toFixed(1).replace('.0', '')}jt`;
    if (val >= 1_000) return `${Math.round(val / 1_000)}rb`;
    return String(val);
}

export function statusBadgeClass(status: string): string {
    switch (status) {
        case 'active':
        case 'open':
        case 'completed':
            return 'bg-emerald-700 text-white';
        case 'pending':
            return 'bg-amber-400 text-slate-950';
        case 'suspended':
        case 'disabled':
            return 'bg-amber-700 text-white';
        case 'lost':
        case 'blocked':
        case 'revoked':
            return 'bg-red-700 text-white';
        case 'closed':
        case 'inactive':
        case 'replaced':
        case 'retired':
            return 'bg-slate-600 text-white';
        default:
            return 'bg-slate-700 text-white';
    }
}
