<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Pencil, Plus } from '@lucide/vue';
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
import { create, edit, index } from '@/routes/users';
import type { Paginator, UserRow } from '@/types';

defineProps<{
    users: Paginator<UserRow>;
}>();

const roleTone = (role?: string) => {
    if (role === 'Owner') return 'success' as const;
    if (role === 'Admin') return 'info' as const;

    return 'muted' as const;
};

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Pengguna', href: index() },
        ],
    },
});
</script>

<template>
    <Head title="Pengguna" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <PageHeader
            title="Pengguna"
            description="Kelola akun, peran, dan akses cabang pengguna."
        >
            <template #actions>
                <Button as-child>
                    <Link :href="create()">
                        <Plus class="size-4" />
                        Tambah Pengguna
                    </Link>
                </Button>
            </template>
        </PageHeader>

        <Card class="gap-0 py-0">
            <CardContent class="p-0">
                <Table v-if="users.data.length > 0">
                    <TableHeader>
                        <TableRow>
                            <TableHead class="pl-5">Pengguna</TableHead>
                            <TableHead>Peran</TableHead>
                            <TableHead>Cabang</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead class="pr-5 text-right">Aksi</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-for="user in users.data" :key="user.id">
                            <TableCell class="pl-5">
                                <p class="font-medium text-foreground">
                                    {{ user.name }}
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    {{ user.email }}
                                </p>
                            </TableCell>
                            <TableCell>
                                <StatusBadge
                                    :label="user.role?.name ?? '-'"
                                    :tone="roleTone(user.role?.name)"
                                />
                            </TableCell>
                            <TableCell>
                                <div
                                    v-if="user.role?.name === 'Owner'"
                                    class="text-sm text-muted-foreground"
                                >
                                    Semua cabang
                                </div>
                                <div
                                    v-else-if="
                                        user.branches &&
                                        user.branches.length > 0
                                    "
                                    class="flex flex-wrap gap-1"
                                >
                                    <span
                                        v-for="branch in user.branches"
                                        :key="branch.id"
                                        class="rounded-md border border-border bg-muted px-2 py-0.5 text-xs"
                                    >
                                        {{ branch.name }}
                                    </span>
                                </div>
                                <span
                                    v-else
                                    class="text-sm text-muted-foreground"
                                    >Belum ada cabang</span
                                >
                            </TableCell>
                            <TableCell>
                                <StatusBadge
                                    :label="
                                        user.is_active ? 'Aktif' : 'Nonaktif'
                                    "
                                    :tone="user.is_active ? 'success' : 'muted'"
                                />
                            </TableCell>
                            <TableCell class="pr-5 text-right">
                                <Button variant="outline" size="sm" as-child>
                                    <Link :href="edit(user)">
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
                    title="Belum ada pengguna"
                    description="Tambahkan pengguna untuk mulai mengatur akses operasional."
                >
                    <Button class="mt-2" as-child>
                        <Link :href="create()">
                            <Plus class="size-4" />
                            Tambah Pengguna
                        </Link>
                    </Button>
                </EmptyState>
            </CardContent>
            <Pagination :paginator="users" />
        </Card>
    </div>
</template>
