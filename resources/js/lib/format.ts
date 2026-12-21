export function formatRupiah(value: number | string | null | undefined): string {
    const num = Number(value ?? 0);
    return 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(num));
}

export function formatDate(value: string | null | undefined): string {
    if (!value) return '-';
    const d = new Date(value);
    if (Number.isNaN(d.getTime())) return '-';
    return new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }).format(d);
}
