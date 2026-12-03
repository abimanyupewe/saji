<script setup lang="ts">
import { Form, Head, Link, setLayoutProps } from '@inertiajs/vue3';
import { AlertCircle } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { dashboard } from '@/routes';
import { index as branchesIndex, edit as branchEdit } from '@/routes/branches';
import { create as categoryCreate } from '@/routes/branches/categories';
import { create, index, store } from '@/routes/branches/products';
import type { Branch, Category } from '@/types';

const props = defineProps<{
    branch: Branch;
    categories: Category[];
}>();

setLayoutProps({
    breadcrumbs: [
        { title: 'Dashboard', href: dashboard() },
        { title: 'Cabang', href: branchesIndex() },
        { title: props.branch.name, href: branchEdit(props.branch) },
        { title: 'Produk', href: index(props.branch) },
        { title: 'Tambah Produk', href: create(props.branch) },
    ],
});
</script>

<template>
    <Head title="Tambah Produk" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <PageHeader
            title="Tambah Produk"
            :description="`Tambahkan menu baru untuk ${branch.name}.`"
        />

        <Alert
            v-if="categories.length === 0"
            variant="destructive"
            class="max-w-2xl"
        >
            <AlertCircle />
            <AlertTitle>Kategori belum tersedia</AlertTitle>
            <AlertDescription>
                Buat kategori terlebih dahulu sebelum menambahkan produk.
                <Link
                    :href="categoryCreate(branch)"
                    class="font-medium underline"
                >
                    Buat kategori
                </Link>
            </AlertDescription>
        </Alert>

        <Card class="max-w-2xl gap-0 py-0">
            <CardContent class="p-5 md:p-6">
                <Form
                    v-bind="store.form(branch)"
                    v-slot="{ errors, processing }"
                    class="flex flex-col gap-5"
                >
                    <div class="grid gap-2">
                        <Label for="name">Nama produk</Label>
                        <Input
                            id="name"
                            name="name"
                            required
                            placeholder="Contoh: Nasi Goreng Kampung"
                            v-focus
                        />
                        <InputError :message="errors.name" />
                    </div>

                    <div class="grid gap-2">
                        <Label>Kategori</Label>
                        <Select
                            name="category_id"
                            :default-value="
                                categories[0]
                                    ? String(categories[0].id)
                                    : undefined
                            "
                        >
                            <SelectTrigger class="w-full">
                                <SelectValue placeholder="Pilih kategori" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="category in categories"
                                    :key="category.id"
                                    :value="String(category.id)"
                                >
                                    {{ category.name }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="errors.category_id" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="description">Deskripsi</Label>
                        <Textarea
                            id="description"
                            name="description"
                            rows="3"
                            placeholder="Deskripsi singkat produk (opsional)"
                        />
                        <InputError :message="errors.description" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="price">Harga</Label>
                        <Input
                            id="price"
                            name="price"
                            type="number"
                            min="0"
                            step="0.01"
                            required
                            placeholder="25000"
                        />
                        <InputError :message="errors.price" />
                    </div>

                    <div
                        class="flex items-center gap-3 rounded-lg border border-border p-3"
                    >
                        <input type="hidden" name="is_active" value="0" />
                        <Checkbox
                            id="is_active"
                            name="is_active"
                            value="1"
                            :default-checked="true"
                        />
                        <div>
                            <Label for="is_active" class="font-medium"
                                >Produk aktif</Label
                            >
                            <p class="text-xs text-muted-foreground">
                                Produk aktif tampil di halaman kasir.
                            </p>
                        </div>
                    </div>
                    <InputError :message="errors.is_active" />

                    <div
                        class="flex justify-end gap-2 border-t border-border pt-4"
                    >
                        <Button variant="outline" as-child>
                            <Link :href="index(branch)">Batal</Link>
                        </Button>
                        <Button
                            type="submit"
                            :disabled="processing || categories.length === 0"
                        >
                            <Spinner v-if="processing" />
                            Simpan Produk
                        </Button>
                    </div>
                </Form>
            </CardContent>
        </Card>
    </div>
</template>
