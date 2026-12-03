<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Eye, Search, X } from '@lucide/vue';
import { reactive } from 'vue';
import EmptyState from '@/components/EmptyState.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pagination from '@/components/Pagination.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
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
import {
    formatDateTime,
    formatMoney,
    orderTypeLabel,
    transactionStatusLabel,
} from '@/lib/format';
import { dashboard } from '@/routes';
import { index, show } from '@/routes/transactions';
import type { BranchSummary, Paginator, Transaction } from '@/types';

const props = defineProps<{
    transactions: Paginator<Transaction>;
    branches: BranchSummary[];
    filters: {
        branch_id?: number | null;
        date_from?: string | null;
        date_to?: string | null;
        search?: string | null;
    };
}>();

const filters = reactive({
    branch_id: props.filters.branch_id
        ? String(props.filters.branch_id)
        : 'all',
    date_from: props.filters.date_from ?? '',
    date_to: props.filters.date_to ?? '',
    search: props.filters.search ?? '',
});

function applyFilters(): void {
    const query: Record<string, string> = {};

    if (filters.branch_id !== 'all') {
        query.branch_id = filters.branch_id;
    }

    if (filters.date_from) {
        query.date_from = filters.date_from;
    }

    if (filters.date_to) {
        query.date_to = filters.date_to;
    }

    if (filters.search.trim()) {
        query.search = filters.search.trim();
    }

    router.get(index.url(), query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

function resetFilters(): void {
    filters.branch_id = 'all';
    filters.date_from = '';
    filters.date_to = '';
    filters.search = '';
    applyFilters();
}

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Transaksi', href: index() },
        ],
    },
});
</script>

<template>
    <Head title="Riwayat Transaksi" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <PageHeader
            title="Riwayat Transaksi"
            description="Cari dan telusuri transaksi berdasarkan cabang, tanggal, atau invoice."
        />

        <Card class="gap-0 py-0">
            <CardContent class="border-b border-border p-4">
                <div
                    class="grid gap-3 lg:grid-cols-[180px_160px_160px_1fr_auto]"
                >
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
                    <div class="grid gap-2">
                        <Label for="search" class="text-xs">Invoice</Label>
                        <div class="relative">
                            <Search
                                class="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                            />
                            <Input
                                id="search"
                                v-model="filters.search"
                                class="pl-9"
                                placeholder="Cari nomor invoice..."
                                @keyup.enter="applyFilters"
                            />
                        </div>
                    </div>
                    <div class="flex items-end gap-2">
                        <Button @click="applyFilters">
                            <Search class="size-4" />
                            Terapkan
                        </Button>
                        <Button variant="ghost" @click="resetFilters">
                            <X class="size-4" />
                            Reset
                        </Button>
                    </div>
                </div>
            </CardContent>

            <CardContent class="p-0">
                <Table v-if="transactions.data.length > 0">
                    <TableHeader>
                        <TableRow>
                            <TableHead class="pl-5">Invoice</TableHead>
                            <TableHead>Waktu</TableHead>
                            <TableHead>Cabang</TableHead>
                            <TableHead>Kasir</TableHead>
                            <TableHead>Tipe</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead class="text-right">Total</TableHead>
                            <TableHead class="pr-5 text-right">Aksi</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow
                            v-for="transaction in transactions.data"
                            :key="transaction.id"
                        >
                            <TableCell class="pl-5 font-medium">{{
                                transaction.invoice_number
                            }}</TableCell>
                            <TableCell class="text-muted-foreground">
                                {{ formatDateTime(transaction.created_at) }}
                            </TableCell>
                            <TableCell>{{
                                transaction.branch?.name ?? '-'
                            }}</TableCell>
                            <TableCell>{{
                                transaction.cashier?.name ?? '-'
                            }}</TableCell>
                            <TableCell>
                                <StatusBadge
                                    :label="
                                        orderTypeLabel(transaction.order_type)
                                    "
                                    :tone="
                                        transaction.order_type === 'dine_in'
                                            ? 'info'
                                            : 'muted'
                                    "
                                />
                            </TableCell>
                            <TableCell>
                                <StatusBadge
                                    :label="
                                        transactionStatusLabel(
                                            transaction.status,
                                        )
                                    "
                                    tone="success"
                                />
                            </TableCell>
                            <TableCell class="text-right font-semibold">
                                {{ formatMoney(transaction.total) }}
                            </TableCell>
                            <TableCell class="pr-5 text-right">
                                <Button variant="outline" size="sm" as-child>
                                    <Link :href="show(transaction)">
                                        <Eye class="size-4" />
                                        Detail
                                    </Link>
                                </Button>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
                <EmptyState
                    v-else
                    title="Tidak ada transaksi"
                    description="Belum ada transaksi yang sesuai dengan filter yang dipilih."
                />
            </CardContent>
            <Pagination :paginator="transactions" />
        </Card>
    </div>
</template>
