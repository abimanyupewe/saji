<script setup lang="ts">
import { Head, Link, setLayoutProps } from '@inertiajs/vue3';
import { ArrowLeft, Printer, ReceiptText } from '@lucide/vue';
import PageHeader from '@/components/PageHeader.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import {
    formatDateTime,
    formatMoney,
    orderTypeLabel,
    transactionStatusLabel,
} from '@/lib/format';
import { dashboard } from '@/routes';
import { index } from '@/routes/transactions';
import type { Transaction } from '@/types';

const props = defineProps<{
    transaction: Transaction;
}>();

setLayoutProps({
    breadcrumbs: [
        { title: 'Dashboard', href: dashboard() },
        { title: 'Transaksi', href: index() },
        { title: props.transaction.invoice_number, href: index() },
    ],
});

function printReceipt(): void {
    window.print();
}
</script>

<template>
    <Head :title="`Invoice ${transaction.invoice_number}`" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6 print:p-0">
        <PageHeader
            title="Detail Transaksi"
            :description="`Invoice ${transaction.invoice_number}`"
            class="print:hidden"
        >
            <template #actions>
                <Button variant="outline" as-child>
                    <Link :href="index()">
                        <ArrowLeft class="size-4" />
                        Kembali
                    </Link>
                </Button>
                <Button @click="printReceipt">
                    <Printer class="size-4" />
                    Cetak Struk
                </Button>
            </template>
        </PageHeader>

        <Card class="max-w-2xl gap-0 py-0 print:border-0">
            <CardContent class="p-6 md:p-8">
                <div
                    class="flex items-start justify-between gap-4 border-b border-dashed border-border pb-5"
                >
                    <div>
                        <div class="mb-2 flex items-center gap-2">
                            <div
                                class="rounded-lg border border-border bg-primary-soft p-2 text-primary"
                            >
                                <ReceiptText class="size-5" />
                            </div>
                            <span class="text-lg font-bold">Saji</span>
                        </div>
                        <p class="text-sm text-muted-foreground">
                            {{ transaction.branch?.name ?? '-' }}
                        </p>
                        <p class="text-xs text-muted-foreground">
                            {{
                                transaction.branch?.address ||
                                'Alamat cabang belum diisi'
                            }}
                        </p>
                    </div>
                    <div class="text-right">
                        <p
                            class="text-xs tracking-wide text-muted-foreground uppercase"
                        >
                            Invoice
                        </p>
                        <p class="text-sm font-semibold">
                            {{ transaction.invoice_number }}
                        </p>
                        <StatusBadge
                            class="mt-2"
                            :label="transactionStatusLabel(transaction.status)"
                            tone="success"
                        />
                    </div>
                </div>

                <div
                    class="grid gap-3 border-b border-dashed border-border py-5 text-sm sm:grid-cols-2"
                >
                    <div>
                        <p
                            class="text-xs tracking-wide text-muted-foreground uppercase"
                        >
                            Waktu
                        </p>
                        <p class="font-medium">
                            {{ formatDateTime(transaction.created_at) }}
                        </p>
                    </div>
                    <div>
                        <p
                            class="text-xs tracking-wide text-muted-foreground uppercase"
                        >
                            Kasir
                        </p>
                        <p class="font-medium">
                            {{ transaction.cashier?.name ?? '-' }}
                        </p>
                    </div>
                    <div>
                        <p
                            class="text-xs tracking-wide text-muted-foreground uppercase"
                        >
                            Tipe Pesanan
                        </p>
                        <p class="font-medium">
                            {{ orderTypeLabel(transaction.order_type) }}
                        </p>
                    </div>
                    <div>
                        <p
                            class="text-xs tracking-wide text-muted-foreground uppercase"
                        >
                            Meja
                        </p>
                        <p class="font-medium">
                            {{
                                transaction.dining_table?.name ??
                                (transaction.order_type === 'takeaway'
                                    ? '-'
                                    : 'Tidak ada')
                            }}
                        </p>
                    </div>
                </div>

                <div class="py-5">
                    <p
                        class="mb-3 text-xs tracking-wide text-muted-foreground uppercase"
                    >
                        Item Pesanan
                    </p>
                    <div
                        class="flex flex-col divide-y divide-border rounded-lg border border-border"
                    >
                        <div
                            v-for="item in transaction.items"
                            :key="item.id"
                            class="flex items-start justify-between gap-4 p-3 text-sm"
                        >
                            <div>
                                <p class="font-medium">
                                    {{ item.product_name }}
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    {{ item.quantity }} ×
                                    {{ formatMoney(item.price) }}
                                </p>
                            </div>
                            <p class="font-semibold">
                                {{ formatMoney(item.subtotal) }}
                            </p>
                        </div>
                    </div>
                </div>

                <div
                    class="space-y-2 border-t border-dashed border-border pt-5 text-sm"
                >
                    <div class="flex justify-between">
                        <span class="text-muted-foreground">Subtotal</span>
                        <span>{{ formatMoney(transaction.subtotal) }}</span>
                    </div>
                    <div class="flex justify-between text-base font-bold">
                        <span>Total</span>
                        <span>{{ formatMoney(transaction.total) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-muted-foreground">Dibayar</span>
                        <span>{{
                            formatMoney(
                                transaction.payment?.amount_received ?? 0,
                            )
                        }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-muted-foreground">Kembalian</span>
                        <span>{{
                            formatMoney(transaction.payment?.change_amount ?? 0)
                        }}</span>
                    </div>
                    <div
                        class="flex justify-between text-xs text-muted-foreground"
                    >
                        <span>Metode pembayaran</span>
                        <span class="uppercase">{{
                            transaction.payment?.payment_method ?? 'cash'
                        }}</span>
                    </div>
                </div>

                <p class="mt-6 text-center text-xs text-muted-foreground">
                    Terima kasih telah berkunjung.
                </p>
            </CardContent>
        </Card>
    </div>
</template>
