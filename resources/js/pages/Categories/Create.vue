<script setup lang="ts">
import { Form, Head, Link, setLayoutProps } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { dashboard } from '@/routes';
import { index as branchesIndex, edit as branchEdit } from '@/routes/branches';
import { create, index, store } from '@/routes/branches/categories';
import type { Branch } from '@/types';

const props = defineProps<{
    branch: Branch;
}>();

setLayoutProps({
    breadcrumbs: [
        { title: 'Dashboard', href: dashboard() },
        { title: 'Cabang', href: branchesIndex() },
        { title: props.branch.name, href: branchEdit(props.branch) },
        { title: 'Tambah Kategori', href: create(props.branch) },
    ],
});
</script>

<template>
    <Head title="Tambah Kategori" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <PageHeader
            title="Tambah Kategori"
            :description="`Buat kategori baru untuk ${branch.name}.`"
        />

        <Card class="max-w-xl gap-0 py-0">
            <CardContent class="p-5 md:p-6">
                <Form
                    v-bind="store.form(branch)"
                    v-slot="{ errors, processing }"
                    class="flex flex-col gap-5"
                >
                    <div class="grid gap-2">
                        <Label for="name">Nama kategori</Label>
                        <Input
                            id="name"
                            name="name"
                            required
                            placeholder="Contoh: Makanan Utama"
                            v-focus
                        />
                        <InputError :message="errors.name" />
                    </div>

                    <div
                        class="flex justify-end gap-2 border-t border-border pt-4"
                    >
                        <Button variant="outline" as-child>
                            <Link :href="index(branch)">Batal</Link>
                        </Button>
                        <Button type="submit" :disabled="processing">
                            <Spinner v-if="processing" />
                            Simpan Kategori
                        </Button>
                    </div>
                </Form>
            </CardContent>
        </Card>
    </div>
</template>
