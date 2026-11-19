<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Pencil, Plus, Store } from '@lucide/vue';
import EmptyState from '@/components/EmptyState.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pagination from '@/components/Pagination.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { dashboard } from '@/routes';
import { create, edit, index } from '@/routes/branches';
import type { Branch, Paginator } from '@/types';

defineProps<{
    branches: Paginator<Branch>;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Cabang', href: index() },
        ],
    },
});
</script>

<template>
    <Head title="Cabang" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <PageHeader
            title="Cabang"
            description="Kelola data cabang dan akses operasionalnya."
        >
            <template #actions>
                <Button as-child>
                    <Link :href="create()">
                        <Plus class="size-4" />
                        Tambah Cabang
                    </Link>
                </Button>
            </template>
        </PageHeader>

        <Card class="gap-0 py-0">
            <CardContent class="p-0">
                <Table v-if="branches.data.length > 0">
                    <TableHeader>
                        <TableRow>
                            <TableHead class="pl-5">Cabang</TableHead>
                            <TableHead>Kontak</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead class="text-center">Pengguna</TableHead>
                            <TableHead class="text-center">Kategori</TableHead>
                            <TableHead class="text-center">Produk</TableHead>
                            <TableHead class="text-center">Meja</TableHead>
                            <TableHead class="pr-5 text-right">Aksi</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow
                            v-for="branch in branches.data"
                            :key="branch.id"
                        >
                            <TableCell class="pl-5">
                                <div class="flex items-center gap-3">
                                    <div
                                        class="rounded-lg border border-border bg-primary-soft p-2 text-primary"
                                    >
                                        <Store class="size-4" />
                                    </div>
                                    <div>
                                        <p class="font-medium text-foreground">
                                            {{ branch.name }}
                                        </p>
                                        <p
                                            class="max-w-[260px] truncate text-xs text-muted-foreground"
                                        >
                                            {{
                                                branch.address ||
                                                'Alamat belum diisi'
                                            }}
                                        </p>
                                    </div>
                                </div>
                            </TableCell>
                            <TableCell class="text-muted-foreground">
                                {{ branch.phone || '-' }}
                            </TableCell>
                            <TableCell>
                                <StatusBadge
                                    :label="
                                        branch.is_active ? 'Aktif' : 'Nonaktif'
                                    "
                                    :tone="
                                        branch.is_active ? 'success' : 'muted'
                                    "
                                />
                            </TableCell>
                            <TableCell class="text-center">{{
                                branch.users_count ?? 0
                            }}</TableCell>
                            <TableCell class="text-center">{{
                                branch.categories_count ?? 0
                            }}</TableCell>
                            <TableCell class="text-center">{{
                                branch.products_count ?? 0
                            }}</TableCell>
                            <TableCell class="text-center">{{
                                branch.dining_tables_count ?? 0
                            }}</TableCell>
                            <TableCell class="pr-5 text-right">
                                <Button variant="outline" size="sm" as-child>
                                    <Link :href="edit(branch)">
                                        <Pencil class="size-4" />
                                        Kelola
                                    </Link>
                                </Button>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
                <EmptyState
                    v-else
                    title="Belum ada cabang"
                    description="Tambahkan cabang pertama untuk mulai mengelola operasional."
                >
                    <Button class="mt-2" as-child>
                        <Link :href="create()">
                            <Plus class="size-4" />
                            Tambah Cabang
                        </Link>
                    </Button>
                </EmptyState>
            </CardContent>
            <Pagination :paginator="branches" />
        </Card>
    </div>
</template>
