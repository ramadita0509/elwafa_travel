<script setup>
const benefits = [
    'Harga khusus grup dari maskapai',
    'Kursi rombongan diusahakan berdekatan',
    'Satu PIC untuk seluruh rombongan',
    'Data penumpang bisa menyusul',
];

const rules = [
    'Deposit 30% (NONREFUNDABLE & NONTRANSFERABLE to other PNR or switch DATE)',
    'Deposit will be NONREFUNDABLE & NONTRANSFERABLE to other PNR or switch DATE',
    'Deadline Submit FULL PAYMENT as per original total seats confirmed 31D before departure',
    'Deposit Time limit extension will be not allowed',
    'CHD Fare not applicable',
    'INF Fare will be 20% from FIT market fare available',
    'Group materialization 80% apply from total seats confirm held for 31days before departure',
    'Materialization penalty will be applied as per deposit payment finalized',
    'Ticket conditions FIX DATE/FIX FLIGHT/NONREBOOK/NONREROUTE/NONREFUND',
];
</script>

<template>
    <div class="space-y-6">
        <section class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-ink-200">
            <h2 class="font-bold text-ink-900">Keuntungan Tiket Grup</h2>
            <ul class="mt-3 grid gap-2 sm:grid-cols-2">
                <li v-for="benefit in benefits" :key="benefit" class="flex gap-2 text-ink-700"><span class="text-emerald-600">✓</span>{{ benefit }}</li>
            </ul>
        </section>

        <section class="rounded-2xl bg-ink-50 p-4 ring-1 ring-ink-200">
            <h2 class="text-xs font-bold uppercase tracking-wide text-ink-600">Rule</h2>
            <ul class="mt-2 list-disc space-y-0.5 ps-4 text-[11px] leading-relaxed text-ink-600">
                <li v-for="rule in rules" :key="rule">{{ rule }}</li>
            </ul>
        </section>
    </div>
</template>
