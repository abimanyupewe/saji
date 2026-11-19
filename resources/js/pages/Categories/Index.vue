<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import EmptyState from '@/components/EmptyState.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pagination from '@/components/Pagination.vue';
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
import { index as branchesIndex, edit as branchEdit } from '@/routes/branches';
import { create, destroy, edit, index } from '@/routes/branches/categories';
import type { Branch, Category, Paginator } from '@/types';

const props = defineProps<{
    branch: Branch;
    categories: Paginator<Category>;
}>();

const categoryToDelete = ref<Category | null>(null);
const deleting = ref(false);

function confirmDelete(): void {
    if (!categoryToDelete.value) {
        return;
    }

    deleting.value = true;

    router.delete(
        destroy.url({
            branch: props.branch.id,
            category: categoryToDelete.value.id,
        }),
        {
            preserveScroll: true,
            onFinish: () => {
                deleting.value = false;
                categoryToDelete.value = null;
            },
        },
    );
}

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Cabang', href: branchesIndex() },
            { title: 'Kategori', href: '#' },
        ],
    },
});
</script>

<template>
    <Head :title="`Kategori - ${branch.name}`" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <PageHeader
            title="Kategori"
            :description="`Kelola kategori produk untuk ${branch.name}.`"
        >
            <template #actions>
                <Button variant="outline" as-child>
                    <Link :href="branchEdit(branch)">Kembali ke Cabang</Link>
                </Button>
                <Button as-child>
                    <Link :href="create(branch)">
                        <Plus class="size-4" />
                        Tambah Kategori
                    </Link>
                </Button>
            </template>
        </PageHeader>

        <Card class="gap-0 py-0">
            <CardContent class="p-0">
                <Table v-if="categories.data.length > 0">
                    <TableHeader>
                        <TableRow>
                            <TableHead class="pl-5">Nama Kategori</TableHead>
                            <TableHead class="text-center"
                                >Jumlah Produk</TableHead
                            >
                            <TableHead class="pr-5 text-right">Aksi</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow
                            v-for="category in categories.data"
                            :key="category.id"
                        >
                            <TableCell class="pl-5 font-medium">{{
                                category.name
                            }}</TableCell>
                            <TableCell class="text-center">{{
                                category.products_count ?? 0
                            }}</TableCell>
                            <TableCell class="pr-5">
                                <div class="flex justify-end gap-2">
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        as-child
                                    >
                                        <Link
                                            :href="
                                                edit({
                                                    branch: branch.id,
                                                    category: category.id,
                                                })
                                            "
                                        >
                                            <Pencil class="size-4" />
                                            Edit
                                        </Link>
                                    </Button>
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        class="text-destructive hover:bg-destructive/10 hover:text-destructive"
                                        :disabled="deleting"
                                        @click="categoryToDelete = category"
                                    >
                                        <Trash2 class="size-4" />
                                        Hapus
                                    </Button>
                                </div>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
                <EmptyState
                    v-else
                    title="Belum ada kategori"
                    description="Tambahkan kategori agar produk lebih mudah dikelompokkan."
                >
                    <Button class="mt-2" as-child>
                        <Link :href="create(branch)">
                            <Plus class="size-4" />
                            Tambah Kategori
                        </Link>
                    </Button>
                </EmptyState>
            </CardContent>
            <Pagination :paginator="categories" />
        </Card>

        <ConfirmDialog
            :open="categoryToDelete !== null"
            title="Hapus kategori?"
            :description="`Kategori ${categoryToDelete?.name ?? ''} akan dihapus. Kategori yang masih digunakan produk tidak dapat dihapus.`"
            :processing="deleting"
            @update:open="categoryToDelete = null"
            @confirm="confirmDelete"
        />
    </div>
</template>
