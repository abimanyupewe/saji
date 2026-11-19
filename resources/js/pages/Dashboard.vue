<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowRight,
    CircleDollarSign,
    Plus,
    ReceiptText,
    ShoppingCart,
    TrendingUp,
} from '@lucide/vue';
import { ref } from 'vue';
import PageHeader from '@/components/PageHeader.vue';
import StatCard from '@/components/StatCard.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import {
    formatDateTime,
    formatMoney,
    formatNumber,
    orderTypeLabel,
} from '@/lib/format';
import { dashboard } from '@/routes';
import { index as posIndex } from '@/routes/pos';
import { index as reportsIndex } from '@/routes/reports';
import {
    index as transactionsIndex,
    show as transactionShow,
} from '@/routes/transactions';
import type { BranchSummary, ReportSummary, Transaction } from '@/types';

const props = defineProps<{
    branches: BranchSummary[];
    filters: { branch_id: number | null };
    today: ReportSummary;
    month: ReportSummary;
    recentTransactions: Transaction[];
}>();

const branchFilter = ref(
    props.filters.branch_id ? String(props.filters.branch_id) : 'all',
);

function onBranchChange(value: unknown): void {
    const branchId = String(value);
    branchFilter.value = branchId;

    router.get(
        dashboard.url(),
        branchId === 'all' ? {} : { branch_id: branchId },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: dashboard(),
            },
        ],
    },
});
</script>

<template>
    <Head title="Dashboard" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <PageHeader
            title="Dashboard"
            description="Ringkasan penjualan dan aktivitas cabang."
        >
            <template #actions>
                <Select
                    :model-value="branchFilter"
                    @update:model-value="onBranchChange"
                >
                    <SelectTrigger class="w-[190px] bg-card">
                        <SelectValue placeholder="Semua cabang" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">Semua cabang</SelectItem>
                        <SelectItem
                            v-for="branch in branches"
                            :key="branch.id"
                            :value="String(branch.id)"
                        >
                            {{ branch.name }}
                        </SelectItem>
                    </SelectContent>
                </Select>
                <Button as-child>
                    <Link :href="posIndex()">
                        <Plus class="size-4" />
                        Transaksi Baru
                    </Link>
                </Button>
            </template>
        </PageHeader>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <StatCard
                label="Penjualan Hari Ini"
                :value="formatMoney(today.total_sales)"
                :hint="`${formatNumber(today.transaction_count)} transaksi`"
                :icon="CircleDollarSign"
            />
            <StatCard
                label="Transaksi Hari Ini"
                :value="formatNumber(today.transaction_count)"
                hint="Transaksi selesai hari ini"
                :icon="ReceiptText"
            />
            <StatCard
                label="Penjualan Bulan Ini"
                :value="formatMoney(month.total_sales)"
                :hint="`${formatNumber(month.transaction_count)} transaksi`"
                :icon="TrendingUp"
            />
            <StatCard
                label="Rata-rata per Transaksi"
                :value="
                    formatMoney(
                        month.transaction_count > 0
                            ? Number(month.total_sales) /
                                  month.transaction_count
                            : 0,
                    )
                "
                hint="Bulan berjalan"
                :icon="ShoppingCart"
            />
        </div>

        <div class="grid gap-4 lg:grid-cols-3">
            <Card class="gap-0 py-0 lg:col-span-2">
                <CardHeader
                    class="flex flex-row items-center justify-between gap-3 border-b border-border px-5 py-4"
                >
                    <CardTitle class="text-base font-semibold"
                        >Transaksi Terbaru</CardTitle
                    >
                    <Button variant="ghost" size="sm" as-child>
                        <Link :href="transactionsIndex()">
                            Lihat semua
                            <ArrowRight class="size-4" />
                        </Link>
                    </Button>
                </CardHeader>
                <CardContent class="p-0">
                    <Table v-if="recentTransactions.length > 0">
                        <TableHeader>
                            <TableRow>
                                <TableHead class="pl-5">Invoice</TableHead>
                                <TableHead>Cabang</TableHead>
                                <TableHead>Tipe</TableHead>
                                <TableHead class="text-right">Total</TableHead>
                                <TableHead class="pr-5 text-right"
                                    >Waktu</TableHead
                                >
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow
                                v-for="transaction in recentTransactions"
                                :key="transaction.id"
                            >
                                <TableCell class="pl-5">
                                    <Link
                                        :href="transactionShow(transaction)"
                                        class="font-medium text-primary hover:underline"
                                    >
                                        {{ transaction.invoice_number }}
                                    </Link>
                                </TableCell>
                                <TableCell>{{
                                    transaction.branch?.name ?? '-'
                                }}</TableCell>
                                <TableCell>
                                    <StatusBadge
                                        :label="
                                            orderTypeLabel(
                                                transaction.order_type,
                                            )
                                        "
                                        :tone="
                                            transaction.order_type === 'dine_in'
                                                ? 'info'
                                                : 'muted'
                                        "
                                    />
                                </TableCell>
                                <TableCell class="text-right font-semibold">
                                    {{ formatMoney(transaction.total) }}
                                </TableCell>
                                <TableCell
                                    class="pr-5 text-right text-muted-foreground"
                                >
                                    {{ formatDateTime(transaction.created_at) }}
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                    <div
                        v-else
                        class="px-5 py-10 text-center text-sm text-muted-foreground"
                    >
                        Belum ada transaksi.
                    </div>
                </CardContent>
            </Card>

            <Card class="gap-0 py-0">
                <CardHeader class="border-b border-border px-5 py-4">
                    <CardTitle class="text-base font-semibold"
                        >Akses Cepat</CardTitle
                    >
                </CardHeader>
                <CardContent class="flex flex-col gap-2 p-4">
                    <Button class="justify-start" as-child>
                        <Link :href="posIndex()">
                            <ShoppingCart class="size-4" />
                            Buka Kasir
                        </Link>
                    </Button>
                    <Button variant="outline" class="justify-start" as-child>
                        <Link :href="transactionsIndex()">
                            <ReceiptText class="size-4" />
                            Riwayat Transaksi
                        </Link>
                    </Button>
                    <Button variant="outline" class="justify-start" as-child>
                        <Link :href="reportsIndex()">
                            <TrendingUp class="size-4" />
                            Lihat Laporan
                        </Link>
                    </Button>
                </CardContent>
            </Card>
        </div>
    </div>
</template>
