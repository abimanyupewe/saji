<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { ArrowUpRight, Layers, Package, Table2 } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { dashboard } from '@/routes';
import { index, update } from '@/routes/branches';
import { index as categoriesIndex } from '@/routes/branches/categories';
import { index as productsIndex } from '@/routes/branches/products';
import { index as tablesIndex } from '@/routes/branches/tables';
import type { Branch } from '@/types';

const props = defineProps<{
    branch: Branch;
}>();

const manageLinks = [
    {
        title: 'Kategori',
        description: 'Kelompokkan menu cabang',
        href: categoriesIndex(props.branch),
        icon: Layers,
    },
    {
        title: 'Produk',
        description: 'Atur menu dan harga',
        href: productsIndex(props.branch),
        icon: Package,
    },
    {
        title: 'Meja',
        description: 'Kelola meja dine-in',
        href: tablesIndex(props.branch),
        icon: Table2,
    },
];

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Cabang', href: index() },
            { title: 'Edit Cabang', href: index() },
        ],
    },
});
</script>

<template>
    <Head :title="`Edit ${branch.name}`" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <PageHeader
            :title="branch.name"
            description="Perbarui informasi cabang dan kelola data operasionalnya."
        >
            <template #actions>
                <StatusBadge
                    :label="branch.is_active ? 'Aktif' : 'Nonaktif'"
                    :tone="branch.is_active ? 'success' : 'muted'"
                />
                <Button variant="outline" as-child>
                    <Link :href="index()">Kembali</Link>
                </Button>
            </template>
        </PageHeader>

        <div class="grid gap-6 lg:grid-cols-3">
            <Card class="gap-0 py-0 lg:col-span-2">
                <CardHeader class="border-b border-border px-5 py-4">
                    <CardTitle class="text-base font-semibold"
                        >Informasi Cabang</CardTitle
                    >
                </CardHeader>
                <CardContent class="p-5 md:p-6">
                    <Form
                        v-bind="update.form(branch)"
                        v-slot="{ errors, processing }"
                        class="flex flex-col gap-5"
                    >
                        <div class="grid gap-2">
                            <Label for="name">Nama cabang</Label>
                            <Input
                                id="name"
                                name="name"
                                required
                                :default-value="branch.name"
                            />
                            <InputError :message="errors.name" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="address">Alamat</Label>
                            <Textarea
                                id="address"
                                name="address"
                                rows="3"
                                :default-value="branch.address ?? ''"
                            />
                            <InputError :message="errors.address" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="phone">Nomor telepon</Label>
                            <Input
                                id="phone"
                                name="phone"
                                :default-value="branch.phone ?? ''"
                            />
                            <InputError :message="errors.phone" />
                        </div>

                        <div
                            class="flex items-center gap-3 rounded-lg border border-border p-3"
                        >
                            <input type="hidden" name="is_active" value="0" />
                            <Checkbox
                                id="is_active"
                                name="is_active"
                                value="1"
                                :default-checked="branch.is_active"
                            />
                            <div>
                                <Label for="is_active" class="font-medium"
                                    >Cabang aktif</Label
                                >
                                <p class="text-xs text-muted-foreground">
                                    Cabang aktif dapat menerima transaksi baru.
                                </p>
                            </div>
                        </div>
                        <InputError :message="errors.is_active" />

                        <div
                            class="flex justify-end border-t border-border pt-4"
                        >
                            <Button type="submit" :disabled="processing">
                                <Spinner v-if="processing" />
                                Simpan Perubahan
                            </Button>
                        </div>
                    </Form>
                </CardContent>
            </Card>

            <Card class="gap-0 py-0">
                <CardHeader class="border-b border-border px-5 py-4">
                    <CardTitle class="text-base font-semibold"
                        >Kelola Data Cabang</CardTitle
                    >
                </CardHeader>
                <CardContent class="flex flex-col gap-2 p-4">
                    <Link
                        v-for="item in manageLinks"
                        :key="item.title"
                        :href="item.href"
                        class="flex items-center gap-3 rounded-lg border border-border p-3 transition-colors hover:bg-muted/60"
                    >
                        <div
                            class="rounded-lg bg-primary-soft p-2 text-primary"
                        >
                            <component :is="item.icon" class="size-4" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-medium">{{ item.title }}</p>
                            <p class="truncate text-xs text-muted-foreground">
                                {{ item.description }}
                            </p>
                        </div>
                        <ArrowUpRight class="size-4 text-muted-foreground" />
                    </Link>
                </CardContent>
            </Card>
        </div>
    </div>
</template>
