<script setup lang="ts">
import { Head, Link, setLayoutProps } from '@inertiajs/vue3';
import { Pencil, Plus, Table2 } from '@lucide/vue';
import EmptyState from '@/components/EmptyState.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pagination from '@/components/Pagination.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { dashboard } from '@/routes';
import { index as branchesIndex, edit as branchEdit } from '@/routes/branches';
import { create, edit, index } from '@/routes/branches/tables';
import type { Branch, DiningTable, Paginator } from '@/types';

const props = defineProps<{
    branch: Branch;
    tables: Paginator<DiningTable>;
}>();

setLayoutProps({
    breadcrumbs: [
        { title: 'Dashboard', href: dashboard() },
        { title: 'Cabang', href: branchesIndex() },
        { title: props.branch.name, href: branchEdit(props.branch) },
        { title: 'Meja', href: index(props.branch) },
    ],
});
</script>

<template>
    <Head :title="`Meja - ${branch.name}`" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <PageHeader
            title="Meja"
            :description="`Kelola meja dine-in untuk ${branch.name}.`"
        >
            <template #actions>
                <Button variant="outline" as-child>
                    <Link :href="branchEdit(branch)">Kembali ke Cabang</Link>
                </Button>
                <Button as-child>
                    <Link :href="create(branch)">
                        <Plus class="size-4" />
                        Tambah Meja
                    </Link>
                </Button>
            </template>
        </PageHeader>

        <div
            v-if="tables.data.length > 0"
            class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4"
        >
            <Card
                v-for="table in tables.data"
                :key="table.id"
                class="gap-0 py-0"
            >
                <CardContent class="flex flex-col gap-4 p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div
                            class="rounded-lg border border-border bg-primary-soft p-2 text-primary"
                        >
                            <Table2 class="size-5" />
                        </div>
                        <StatusBadge
                            :label="
                                table.status === 'available'
                                    ? 'Tersedia'
                                    : 'Terisi'
                            "
                            :tone="
                                table.status === 'available'
                                    ? 'success'
                                    : 'warning'
                            "
                        />
                    </div>
                    <div>
                        <p class="text-base font-semibold">{{ table.name }}</p>
                        <p class="text-xs text-muted-foreground">
                            {{ table.transactions_count ?? 0 }} transaksi
                            tercatat
                        </p>
                    </div>
                    <Button variant="outline" size="sm" class="w-full" as-child>
                        <Link
                            :href="
                                edit({
                                    branch: branch.id,
                                    diningTable: table.id,
                                })
                            "
                        >
                            <Pencil class="size-4" />
                            Edit Meja
                        </Link>
                    </Button>
                </CardContent>
            </Card>
        </div>
        <Card v-else class="gap-0 py-0">
            <EmptyState
                title="Belum ada meja"
                description="Tambahkan meja untuk mendukung transaksi dine-in."
            >
                <Button class="mt-2" as-child>
                    <Link :href="create(branch)">
                        <Plus class="size-4" />
                        Tambah Meja
                    </Link>
                </Button>
            </EmptyState>
        </Card>

        <Pagination :paginator="tables" />
    </div>
</template>
