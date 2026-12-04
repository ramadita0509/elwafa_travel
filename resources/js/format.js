const rupiahFormatter = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 });

export function formatRupiah(amount) {
    if (amount === null || amount === undefined) {
        return '-';
    }

    return rupiahFormatter.format(amount).replace(/\s/g, '');
}

function toDate(value) {
    if (!value) {
        return null;
    }

    // Plain dates ("2027-02-10") are calendar dates, not instants: read them in local time.
    return /^\d{4}-\d{2}-\d{2}$/.test(value) ? new Date(`${value}T00:00:00`) : new Date(value);
}

export function formatDate(value, options = { day: 'numeric', month: 'long', year: 'numeric' }) {
    const date = toDate(value);

    return date ? date.toLocaleDateString('id-ID', options) : '-';
}

export function formatDateShort(value) {
    return formatDate(value, { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' });
}

export function formatDateTime(value) {
    const date = toDate(value);

    return date
        ? date.toLocaleString('id-ID', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' })
        : '-';
}

export function formatRupiahShort(amount) {
    if (amount === null || amount === undefined) {
        return '-';
    }

    if (amount >= 1_000_000) {
        return `Rp${(amount / 1_000_000).toLocaleString('id-ID', { maximumFractionDigits: 1 })} jt`;
    }

    return formatRupiah(amount);
}

export function toIsoDate(date) {
    const pad = (value) => String(value).padStart(2, '0');

    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
}
