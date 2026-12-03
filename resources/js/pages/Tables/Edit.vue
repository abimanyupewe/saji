<script setup lang="ts">
import { Form, Head, Link, setLayoutProps } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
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
import { Spinner } from '@/components/ui/spinner';
import { dashboard } from '@/routes';
import { index as branchesIndex, edit as branchEdit } from '@/routes/branches';
import { edit, index, update } from '@/routes/branches/tables';
import type { Branch, DiningTable } from '@/types';

const props = defineProps<{
    branch: Branch;
    table: DiningTable;
}>();

setLayoutProps({
    breadcrumbs: [
        { title: 'Dashboard', href: dashboard() },
        { title: 'Cabang', href: branchesIndex() },
        { title: props.branch.name, href: branchEdit(props.branch) },
        { title: 'Meja', href: index(props.branch) },
        {
            title: 'Edit Meja',
            href: edit({
                branch: props.branch.id,
                diningTable: props.table.id,
            }),
        },
    ],
});
</script>

<template>
    <Head :title="`Edit ${table.name}`" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <PageHeader
            :title="table.name"
            description="Perbarui nama atau status meja."
        >
            <template #actions>
                <StatusBadge
                    :label="
                        table.status === 'available' ? 'Tersedia' : 'Terisi'
                    "
                    :tone="table.status === 'available' ? 'success' : 'warning'"
                />
                <Button variant="outline" as-child>
                    <Link :href="index(branch)">Kembali</Link>
                </Button>
            </template>
        </PageHeader>

        <Card class="max-w-xl gap-0 py-0">
            <CardContent class="p-5 md:p-6">
                <Form
                    v-bind="
                        update.form({
                            branch: branch.id,
                            diningTable: table.id,
                        })
                    "
                    v-slot="{ errors, processing }"
                    class="flex flex-col gap-5"
                >
                    <div class="grid gap-2">
                        <Label for="name">Nama meja</Label>
                        <Input
                            id="name"
                            name="name"
                            required
                            :default-value="table.name"
                            v-focus
                        />
                        <InputError :message="errors.name" />
                    </div>

                    <div class="grid gap-2">
                        <Label>Status meja</Label>
                        <Select name="status" :default-value="table.status">
                            <SelectTrigger class="w-full">
                                <SelectValue placeholder="Pilih status" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="available"
                                    >Tersedia</SelectItem
                                >
                                <SelectItem value="occupied">Terisi</SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="errors.status" />
                        <p class="text-xs text-muted-foreground">
                            Ubah status ke tersedia setelah meja selesai
                            digunakan.
                        </p>
                    </div>

                    <div
                        class="flex justify-end gap-2 border-t border-border pt-4"
                    >
                        <Button variant="outline" as-child>
                            <Link :href="index(branch)">Batal</Link>
                        </Button>
                        <Button type="submit" :disabled="processing">
                            <Spinner v-if="processing" />
                            Simpan Perubahan
                        </Button>
                    </div>
                </Form>
            </CardContent>
        </Card>
    </div>
</template>
