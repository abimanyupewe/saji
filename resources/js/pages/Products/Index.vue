<script setup lang="ts">
import { Head, Link, router, setLayoutProps } from '@inertiajs/vue3';
import { Pencil, Plus, Search, X } from '@lucide/vue';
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
import { categoryTone } from '@/lib/categoryColors';
import { formatMoney } from '@/lib/format';
import { dashboard } from '@/routes';
import { index as branchesIndex, edit as branchEdit } from '@/routes/branches';
import { create, edit, index } from '@/routes/branches/products';
import type { Branch, Category, Paginator, Product } from '@/types';

const props = defineProps<{
    branch: Branch;
    products: Paginator<Product>;
    categories: Category[];
    filters: {
        search?: string | null;
        category_id?: number | null;
        is_active?: boolean | null;
    };
}>();

const filters = reactive({
    search: props.filters.search ?? '',
    category_id: props.filters.category_id
        ? String(props.filters.category_id)
        : 'all',
    is_active:
        props.filters.is_active === true
            ? '1'
            : props.filters.is_active === false
              ? '0'
              : 'all',
});

function applyFilters(): void {
    const query: Record<string, string> = {};

    if (filters.search.trim()) {
        query.search = filters.search.trim();
    }

    if (filters.category_id !== 'all') {
        query.category_id = filters.category_id;
    }

    if (filters.is_active !== 'all') {
        query.is_active = filters.is_active;
    }

    router.get(index.url(props.branch), query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

function resetFilters(): void {
    filters.search = '';
    filters.category_id = 'all';
    filters.is_active = 'all';
    applyFilters();
}

setLayoutProps({
    breadcrumbs: [
        { title: 'Dashboard', href: dashboard() },
        { title: 'Cabang', href: branchesIndex() },
        { title: props.branch.name, href: branchEdit(props.branch) },
        { title: 'Produk', href: index(props.branch) },
    ],
});
</script>

<template>
    <Head :title="`Produk - ${branch.name}`" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <PageHeader
            title="Produk"
            :description="`Kelola menu dan harga untuk ${branch.name}.`"
        >
            <template #actions>
                <Button variant="outline" as-child>
                    <Link :href="branchEdit(branch)">Kembali ke Cabang</Link>
                </Button>
                <Button as-child>
                    <Link :href="create(branch)">
                        <Plus class="size-4" />
                        Tambah Produk
                    </Link>
                </Button>
            </template>
        </PageHeader>

        <Card class="gap-0 py-0">
            <CardContent class="border-b border-border p-4">
                <div class="grid gap-3 md:grid-cols-[1fr_200px_170px_auto]">
                    <div class="grid gap-2">
                        <Label for="search" class="text-xs">Cari produk</Label>
                        <div class="relative">
                            <Search
                                class="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                            />
                            <Input
                                id="search"
                                v-model="filters.search"
                                class="pl-9"
                                placeholder="Nama produk..."
                                @keyup.enter="applyFilters"
                            />
                        </div>
                    </div>
                    <div class="grid gap-2">
                        <Label class="text-xs">Kategori</Label>
                        <Select v-model="filters.category_id">
                            <SelectTrigger class="w-full">
                                <SelectValue placeholder="Semua kategori" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all"
                                    >Semua kategori</SelectItem
                                >
                                <SelectItem
                                    v-for="category in categories"
                                    :key="category.id"
                                    :value="String(category.id)"
                                >
                                    {{ category.name }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                    <div class="grid gap-2">
                        <Label class="text-xs">Status</Label>
                        <Select v-model="filters.is_active">
                            <SelectTrigger class="w-full">
                                <SelectValue placeholder="Semua status" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all"
                                    >Semua status</SelectItem
                                >
                                <SelectItem value="1">Aktif</SelectItem>
                                <SelectItem value="0">Nonaktif</SelectItem>
                            </SelectContent>
                        </Select>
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
                <Table v-if="products.data.length > 0">
                    <TableHeader>
                        <TableRow>
                            <TableHead class="pl-5">Produk</TableHead>
                            <TableHead>Kategori</TableHead>
                            <TableHead class="text-right">Harga</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead class="pr-5 text-right">Aksi</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow
                            v-for="product in products.data"
                            :key="product.id"
                        >
                            <TableCell class="pl-5">
                                <p class="font-medium text-foreground">
                                    {{ product.name }}
                                </p>
                                <p
                                    class="max-w-[320px] truncate text-xs text-muted-foreground"
                                >
                                    {{
                                        product.description || 'Tanpa deskripsi'
                                    }}
                                </p>
                            </TableCell>
                            <TableCell>
                                <span
                                    class="inline-flex rounded-md border px-2 py-0.5 text-xs font-medium text-foreground"
                                    :style="{
                                        backgroundColor: categoryTone(
                                            product.category_id,
                                        ).background,
                                        borderColor: categoryTone(
                                            product.category_id,
                                        ).border,
                                    }"
                                >
                                    {{ product.category?.name ?? '-' }}
                                </span>
                            </TableCell>
                            <TableCell class="text-right font-semibold">{{
                                formatMoney(product.price)
                            }}</TableCell>
                            <TableCell>
                                <StatusBadge
                                    :label="
                                        product.is_active ? 'Aktif' : 'Nonaktif'
                                    "
                                    :tone="
                                        product.is_active ? 'success' : 'muted'
                                    "
                                />
                            </TableCell>
                            <TableCell class="pr-5 text-right">
                                <Button variant="outline" size="sm" as-child>
                                    <Link
                                        :href="
                                            edit({
                                                branch: branch.id,
                                                product: product.id,
                                            })
                                        "
                                    >
                                        <Pencil class="size-4" />
                                        Edit
                                    </Link>
                                </Button>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
                <EmptyState
                    v-else
                    title="Produk tidak ditemukan"
                    description="Ubah filter pencarian atau tambahkan produk baru."
                >
                    <Button class="mt-2" as-child>
                        <Link :href="create(branch)">
                            <Plus class="size-4" />
                            Tambah Produk
                        </Link>
                    </Button>
                </EmptyState>
            </CardContent>
            <Pagination :paginator="products" />
        </Card>
    </div>
</template>
