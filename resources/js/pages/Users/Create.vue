<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
import PasswordInput from '@/components/PasswordInput.vue';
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
import { dashboard } from '@/routes';
import { create, index, store } from '@/routes/users';
import type { BranchSummary, Role } from '@/types';

defineProps<{
    roles: Role[];
    branches: BranchSummary[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Pengguna', href: index() },
            { title: 'Tambah Pengguna', href: create() },
        ],
    },
});
</script>

<template>
    <Head title="Tambah Pengguna" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <PageHeader
            title="Tambah Pengguna"
            description="Buat akun baru dan tentukan akses cabangnya."
        />

        <Card class="max-w-3xl gap-0 py-0">
            <CardContent class="p-5 md:p-6">
                <Form
                    v-bind="store.form()"
                    v-slot="{ errors, processing }"
                    class="flex flex-col gap-5"
                >
                    <div class="grid gap-4 md:grid-cols-2">
                        <div class="grid gap-2">
                            <Label for="name">Nama lengkap</Label>
                            <Input
                                id="name"
                                name="name"
                                required
                                autocomplete="name"
                                v-focus
                            />
                            <InputError :message="errors.name" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="email">Email</Label>
                            <Input
                                id="email"
                                name="email"
                                type="email"
                                required
                                autocomplete="email"
                            />
                            <InputError :message="errors.email" />
                        </div>
                    </div>

                    <div class="grid gap-4 md:grid-cols-2">
                        <div class="grid gap-2">
                            <Label for="password">Password</Label>
                            <PasswordInput
                                id="password"
                                name="password"
                                required
                                autocomplete="new-password"
                            />
                            <InputError :message="errors.password" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="password_confirmation"
                                >Konfirmasi password</Label
                            >
                            <PasswordInput
                                id="password_confirmation"
                                name="password_confirmation"
                                required
                                autocomplete="new-password"
                            />
                        </div>
                    </div>

                    <div class="grid gap-2">
                        <Label>Peran</Label>
                        <Select name="role_id">
                            <SelectTrigger class="w-full">
                                <SelectValue placeholder="Pilih peran" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="role in roles"
                                    :key="role.id"
                                    :value="String(role.id)"
                                >
                                    {{ role.name }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="errors.role_id" />
                    </div>

                    <div class="grid gap-2">
                        <Label>Akses cabang</Label>
                        <div
                            class="grid gap-2 rounded-lg border border-border p-3 sm:grid-cols-2"
                        >
                            <label
                                v-for="branch in branches"
                                :key="branch.id"
                                class="flex cursor-pointer items-center gap-3 rounded-md px-2 py-1.5 hover:bg-muted/60"
                            >
                                <Checkbox
                                    name="branch_ids[]"
                                    :value="String(branch.id)"
                                />
                                <span class="text-sm">{{ branch.name }}</span>
                            </label>
                            <p
                                v-if="branches.length === 0"
                                class="text-sm text-muted-foreground"
                            >
                                Belum ada cabang.
                            </p>
                        </div>
                        <InputError :message="errors.branch_ids" />
                        <p class="text-xs text-muted-foreground">
                            Pengguna dengan peran Owner otomatis memiliki akses
                            ke semua cabang.
                        </p>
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
                                >Akun aktif</Label
                            >
                            <p class="text-xs text-muted-foreground">
                                Akun nonaktif tidak dapat masuk ke aplikasi.
                            </p>
                        </div>
                    </div>
                    <InputError :message="errors.is_active" />

                    <div
                        class="flex justify-end gap-2 border-t border-border pt-4"
                    >
                        <Button variant="outline" as-child>
                            <Link :href="index()">Batal</Link>
                        </Button>
                        <Button type="submit" :disabled="processing">
                            <Spinner v-if="processing" />
                            Simpan Pengguna
                        </Button>
                    </div>
                </Form>
            </CardContent>
        </Card>
    </div>
</template>
