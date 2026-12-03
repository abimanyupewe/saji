<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import PageHeader from '@/components/PageHeader.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { dashboard } from '@/routes';
import { create, index, store } from '@/routes/branches';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Cabang', href: index() },
            { title: 'Tambah Cabang', href: create() },
        ],
    },
});
</script>

<template>
    <Head title="Tambah Cabang" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <PageHeader
            title="Tambah Cabang"
            description="Lengkapi informasi dasar cabang baru."
        />

        <Card class="max-w-2xl gap-0 py-0">
            <CardContent class="p-5 md:p-6">
                <Form
                    v-bind="store.form()"
                    v-slot="{ errors, processing }"
                    class="flex flex-col gap-5"
                >
                    <div class="grid gap-2">
                        <Label for="name">Nama cabang</Label>
                        <Input
                            id="name"
                            name="name"
                            required
                            placeholder="Contoh: Saji Kemang"
                            autocomplete="organization"
                        />
                        <InputError :message="errors.name" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="address">Alamat</Label>
                        <Textarea
                            id="address"
                            name="address"
                            rows="3"
                            placeholder="Alamat lengkap cabang"
                        />
                        <InputError :message="errors.address" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="phone">Nomor telepon</Label>
                        <Input
                            id="phone"
                            name="phone"
                            placeholder="08xxxxxxxxxx"
                            autocomplete="tel"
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
                            :default-checked="true"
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
                        class="flex items-center justify-end gap-2 border-t border-border pt-4"
                    >
                        <Button variant="outline" as-child>
                            <Link :href="index()">Batal</Link>
                        </Button>
                        <Button type="submit" :disabled="processing">
                            <Spinner v-if="processing" />
                            Simpan Cabang
                        </Button>
                    </div>
                </Form>
            </CardContent>
        </Card>
    </div>
</template>
