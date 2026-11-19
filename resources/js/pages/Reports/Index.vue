<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import {
    CalendarDays,
    CircleDollarSign,
    ReceiptText,
    TrendingUp,
} from '@lucide/vue';
import { computed, reactive } from 'vue';
import PageHeader from '@/components/PageHeader.vue';
import StatCard from '@/components/StatCard.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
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
import { formatDate, formatMoney, formatNumber } from '@/lib/format';
import { dashboard } from '@/routes';
import { index } from '@/routes/reports';
import type { BranchSummary, DailySale, ReportSummary } from '@/types';

const props = defineProps<{
    branches: BranchSummary[];
    filters: {
        branch_id: number | null;
        date_from: string;
        date_to: string;
    };
    summary: ReportSummary;
    dailySales: DailySale[];
}>();

const filters = reactive({
    branch_id: props.filters.branch_id
        ? String(props.filters.branch_id)
        : 'all',
    date_from: props.filters.date_from,
    date_to: props.filters.date_to,
});

const maxDailySales = computed(() =>
    props.dailySales.reduce(
        (max, row) => Math.max(max, Number(row.total_sales)),
        0,
    ),
);

const average = computed(() =>
    props.summary.transaction_count > 0
        ? Number(props.summary.total_sales) / props.summary.transaction_count
        : 0,
);

function applyFilters(): void {
    const query: Record<string, string> = {
        date_from: filters.date_from,
        date_to: filters.date_to,
    };

    if (filters.branch_id !== 'all') {
        query.branch_id = filters.branch_id;
    }

    router.get(index.url(), query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Laporan', href: index() },
        ],
    },
});
</script>

<template>
    <Head title="Laporan Penjualan" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <PageHeader
            title="Laporan Penjualan"
            description="Ringkasan performa penjualan berdasarkan periode dan cabang."
        />

        <Card class="gap-0 py-0">
            <CardContent class="p-4">
                <div class="grid gap-3 md:grid-cols-[180px_170px_170px_auto]">
                    <div class="grid gap-2">
                        <Label class="text-xs">Cabang</Label>
                        <Select v-model="filters.branch_id">
                            <SelectTrigger class="w-full">
                                <SelectValue placeholder="Semua cabang" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all"
                                    >Semua cabang</SelectItem
                                >
                                <SelectItem
                                    v-for="branch in branches"
                                    :key="branch.id"
                                    :value="String(branch.id)"
                                >
                                    {{ branch.name }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                    <div class="grid gap-2">
                        <Label for="date_from" class="text-xs"
                            >Dari tanggal</Label
                        >
                        <Input
                            id="date_from"
                            v-model="filters.date_from"
                            type="date"
                        />
                    </div>
                    <div class="grid gap-2">
                        <Label for="date_to" class="text-xs"
                            >Sampai tanggal</Label
                        >
                        <Input
                            id="date_to"
                            v-model="filters.date_to"
                            type="date"
                        />
                    </div>
                    <div class="flex items-end">
                        <Button @click="applyFilters">
                            <CalendarDays class="size-4" />
                            Tampilkan
                        </Button>
                    </div>
                </div>
            </CardContent>
        </Card>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <StatCard
                label="Total Penjualan"
                :value="formatMoney(summary.total_sales)"
                :hint="`${formatDate(filters.date_from)} – ${formatDate(filters.date_to)}`"
                :icon="CircleDollarSign"
            />
            <StatCard
                label="Jumlah Transaksi"
                :value="formatNumber(summary.transaction_count)"
                hint="Transaksi selesai pada periode ini"
                :icon="ReceiptText"
            />
            <StatCard
                label="Rata-rata Transaksi"
                :value="formatMoney(average)"
                hint="Nilai rata-rata per transaksi"
                :icon="TrendingUp"
            />
            <StatCard
                label="Hari Aktif"
                :value="formatNumber(dailySales.length)"
                hint="Hari dengan transaksi"
                :icon="CalendarDays"
            />
        </div>

        <Card class="gap-0 py-0">
            <CardHeader class="border-b border-border px-5 py-4">
                <CardTitle class="text-base font-semibold"
                    >Penjualan Harian</CardTitle
                >
            </CardHeader>
            <CardContent class="p-0">
                <Table v-if="dailySales.length > 0">
                    <TableHeader>
                        <TableRow>
                            <TableHead class="pl-5">Tanggal</TableHead>
                            <TableHead>Transaksi</TableHead>
                            <TableHead class="w-[40%]">Proporsi</TableHead>
                            <TableHead class="pr-5 text-right"
                                >Penjualan</TableHead
                            >
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-for="row in dailySales" :key="row.date">
                            <TableCell class="pl-5 font-medium">{{
                                formatDate(row.date)
                            }}</TableCell>
                            <TableCell>{{
                                formatNumber(row.transaction_count)
                            }}</TableCell>
                            <TableCell>
                                <div
                                    class="h-2 w-full overflow-hidden rounded-full bg-muted"
                                >
                                    <div
                                        class="h-full rounded-full bg-primary"
                                        :style="{
                                            width: `${maxDailySales > 0 ? (Number(row.total_sales) / maxDailySales) * 100 : 0}%`,
                                        }"
                                    />
                                </div>
                            </TableCell>
                            <TableCell class="pr-5 text-right font-semibold">
                                {{ formatMoney(row.total_sales) }}
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
                <div
                    v-else
                    class="px-5 py-12 text-center text-sm text-muted-foreground"
                >
                    Belum ada penjualan pada periode ini.
                </div>
            </CardContent>
        </Card>
    </div>
</template>
