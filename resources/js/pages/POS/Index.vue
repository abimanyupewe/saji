<script setup lang="ts">
import { Head, Link, router, setLayoutProps } from '@inertiajs/vue3';
import {
    CheckCircle2,
    Minus,
    Plus,
    Search,
    ShoppingCart,
    Trash2,
    UtensilsCrossed,
    Wallet,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import EmptyState from '@/components/EmptyState.vue';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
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
import { categoryTone } from '@/lib/categoryColors';
import { formatMoney } from '@/lib/format';
import { csrfHeaders } from '@/lib/http';
import { dashboard } from '@/routes';
import { index, store } from '@/routes/transactions';
import { index as posIndex } from '@/routes/pos';
import type { Branch, BranchSummary, DiningTable, Product } from '@/types';

type CartLine = {
    product: Product;
    quantity: number;
};

const props = defineProps<{
    branches: BranchSummary[];
    branch: Branch | null;
    products: Product[];
    tables: DiningTable[];
}>();

setLayoutProps({
    breadcrumbs: [
        { title: 'Dashboard', href: dashboard() },
        { title: 'Kasir (POS)', href: posIndex() },
    ],
});

const search = ref('');
const activeCategory = ref('all');
const cart = ref<CartLine[]>([]);
const orderType = ref<'dine_in' | 'takeaway'>(
    props.tables.length > 0 ? 'dine_in' : 'takeaway',
);
const selectedTable = ref('');
const amountReceived = ref('');
const processing = ref(false);
const errors = ref<Record<string, string>>({});
const success = ref<{
    invoice_number: string;
    total: string;
    change_amount: string;
} | null>(null);
const successOpen = ref(false);

const categories = computed(() => {
    const map = new Map<number, string>();

    for (const product of props.products) {
        if (product.category_id && product.category?.name) {
            map.set(product.category_id, product.category.name);
        }
    }

    return Array.from(map, ([id, name]) => ({ id, name })).sort((a, b) =>
        a.name.localeCompare(b.name),
    );
});

const filteredProducts = computed(() =>
    props.products.filter((product) => {
        const matchesCategory =
            activeCategory.value === 'all' ||
            String(product.category_id) === activeCategory.value;
        const matchesSearch = product.name
            .toLowerCase()
            .includes(search.value.trim().toLowerCase());

        return matchesCategory && matchesSearch;
    }),
);

const subtotal = computed(() =>
    cart.value.reduce(
        (total, line) => total + Number(line.product.price) * line.quantity,
        0,
    ),
);

const received = computed(() => Number(amountReceived.value || 0));
const change = computed(() => received.value - subtotal.value);
const canCheckout = computed(
    () =>
        cart.value.length > 0 &&
        received.value >= subtotal.value &&
        (orderType.value === 'takeaway' || selectedTable.value !== ''),
);

function addProduct(product: Product): void {
    const line = cart.value.find((item) => item.product.id === product.id);

    if (line) {
        line.quantity += 1;

        return;
    }

    cart.value.push({ product, quantity: 1 });
}

function decrease(line: CartLine): void {
    line.quantity -= 1;

    if (line.quantity <= 0) {
        removeLine(line);
    }
}

function removeLine(line: CartLine): void {
    cart.value = cart.value.filter(
        (item) => item.product.id !== line.product.id,
    );
}

function clearCart(): void {
    cart.value = [];
    amountReceived.value = '';
    selectedTable.value = '';
    errors.value = {};
}

function changeBranch(value: unknown): void {
    const branchId = String(value);

    router.get(
        posIndex.url(),
        { branch_id: branchId },
        { preserveScroll: true, preserveState: false },
    );
}

function setAmount(value: number): void {
    amountReceived.value = String(Math.max(0, Math.round(value)));
}

function setOrderType(type: 'dine_in' | 'takeaway'): void {
    orderType.value = type;

    if (type === 'takeaway') {
        selectedTable.value = '';
    }
}

function validationMessage(key: string): string | undefined {
    return errors.value[key];
}

async function checkout(): Promise<void> {
    if (!props.branch || !canCheckout.value || processing.value) {
        return;
    }

    processing.value = true;
    errors.value = {};

    try {
        const response = await fetch(store.url(props.branch), {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                ...csrfHeaders(),
            },
            body: JSON.stringify({
                order_type: orderType.value,
                table_id:
                    orderType.value === 'dine_in'
                        ? Number(selectedTable.value)
                        : null,
                amount_received: Number(amountReceived.value).toFixed(2),
                items: cart.value.map((line) => ({
                    product_id: line.product.id,
                    quantity: line.quantity,
                })),
            }),
        });

        const payload = await response.json();

        if (!response.ok) {
            errors.value = payload.errors ?? {
                items: payload.message ?? 'Transaksi gagal diproses.',
            };

            return;
        }

        const transaction = payload.transaction;

        success.value = {
            invoice_number: transaction.invoice_number,
            total: transaction.total,
            change_amount: transaction.payment?.change_amount ?? '0.00',
        };
        successOpen.value = true;
        clearCart();
        router.reload({ only: ['products', 'tables'] });
    } catch {
        errors.value = {
            items: 'Tidak dapat menghubungi server. Coba lagi.',
        };
    } finally {
        processing.value = false;
    }
}
</script>

<template>
    <Head title="Kasir (POS)" />

    <div class="flex flex-1 flex-col gap-4 p-4 md:p-6">
        <div
            class="flex flex-col gap-3 rounded-xl border border-border bg-card p-4 sm:flex-row sm:items-center sm:justify-between"
        >
            <div>
                <h1 class="text-2xl font-bold tracking-tight">Kasir</h1>
                <p class="text-sm text-muted-foreground">
                    Pilih produk, atur pesanan, lalu proses pembayaran.
                </p>
            </div>
            <div class="flex items-center gap-2">
                <Select
                    v-if="branches.length > 0"
                    :model-value="branch ? String(branch.id) : undefined"
                    @update:model-value="changeBranch"
                >
                    <SelectTrigger class="w-[220px]">
                        <SelectValue placeholder="Pilih cabang" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem
                            v-for="branchOption in branches"
                            :key="branchOption.id"
                            :value="String(branchOption.id)"
                        >
                            {{ branchOption.name }}
                        </SelectItem>
                    </SelectContent>
                </Select>
            </div>
        </div>

        <div v-if="!branch" class="rounded-xl border border-border bg-card">
            <EmptyState
                title="Belum ada cabang aktif"
                description="Hubungi Owner untuk mengaktifkan cabang atau memberi akses cabang."
            />
        </div>

        <div v-else class="grid gap-4 xl:grid-cols-[1fr_380px]">
            <div class="flex flex-col gap-4">
                <div
                    class="flex flex-col gap-3 rounded-xl border border-border bg-card p-4"
                >
                    <div class="relative">
                        <Search
                            class="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                        />
                        <Input
                            v-model="search"
                            class="pl-9"
                            placeholder="Cari produk..."
                        />
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <button
                            type="button"
                            class="rounded-md border px-3 py-1.5 text-xs font-medium transition-colors"
                            :class="
                                activeCategory === 'all'
                                    ? 'border-primary bg-primary-soft text-primary'
                                    : 'border-border bg-card text-muted-foreground hover:bg-muted'
                            "
                            @click="activeCategory = 'all'"
                        >
                            Semua
                        </button>
                        <button
                            v-for="category in categories"
                            :key="category.id"
                            type="button"
                            class="rounded-md border px-3 py-1.5 text-xs font-medium transition-colors"
                            :class="
                                String(category.id) === activeCategory
                                    ? 'border-primary bg-primary-soft text-primary'
                                    : 'border-border bg-card text-muted-foreground hover:bg-muted'
                            "
                            @click="activeCategory = String(category.id)"
                        >
                            {{ category.name }}
                        </button>
                    </div>
                </div>

                <div
                    v-if="filteredProducts.length > 0"
                    class="grid grid-cols-2 gap-3 sm:grid-cols-3 2xl:grid-cols-4"
                >
                    <button
                        v-for="product in filteredProducts"
                        :key="product.id"
                        type="button"
                        class="flex min-h-[140px] flex-col justify-between rounded-xl border p-4 text-left transition-transform hover:-translate-y-0.5 focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                        :style="{
                            backgroundColor: categoryTone(product.category_id)
                                .background,
                            borderColor: categoryTone(product.category_id)
                                .border,
                        }"
                        @click="addProduct(product)"
                    >
                        <div>
                            <p class="text-xs font-medium text-[#5F6B62]">
                                {{ product.category?.name ?? 'Tanpa kategori' }}
                            </p>
                            <p
                                class="mt-1 line-clamp-2 text-sm font-semibold text-foreground"
                            >
                                {{ product.name }}
                            </p>
                        </div>
                        <div class="mt-3 flex items-end justify-between gap-2">
                            <span class="text-base font-bold text-foreground">
                                {{ formatMoney(product.price) }}
                            </span>
                            <span
                                class="rounded-md bg-white/70 p-1.5 text-primary"
                            >
                                <Plus class="size-4" />
                            </span>
                        </div>
                    </button>
                </div>
                <div v-else class="rounded-xl border border-border bg-card">
                    <EmptyState
                        title="Produk tidak ditemukan"
                        description="Ubah pencarian atau filter kategori, atau tambahkan produk aktif terlebih dahulu."
                    />
                </div>
            </div>

            <div class="xl:sticky xl:top-4 xl:self-start">
                <Card class="gap-0 py-0">
                    <CardHeader
                        class="flex flex-row items-center justify-between border-b border-border px-5 py-4"
                    >
                        <CardTitle
                            class="flex items-center gap-2 text-base font-semibold"
                        >
                            <ShoppingCart class="size-4 text-primary" />
                            Pesanan
                        </CardTitle>
                        <Button
                            v-if="cart.length > 0"
                            variant="ghost"
                            size="sm"
                            class="text-muted-foreground"
                            @click="clearCart"
                        >
                            Kosongkan
                        </Button>
                    </CardHeader>

                    <CardContent class="flex flex-col gap-4 p-4">
                        <div class="grid grid-cols-2 gap-2">
                            <Button
                                type="button"
                                :variant="
                                    orderType === 'dine_in'
                                        ? 'default'
                                        : 'outline'
                                "
                                @click="setOrderType('dine_in')"
                            >
                                <UtensilsCrossed class="size-4" />
                                Dine-in
                            </Button>
                            <Button
                                type="button"
                                :variant="
                                    orderType === 'takeaway'
                                        ? 'default'
                                        : 'outline'
                                "
                                @click="setOrderType('takeaway')"
                            >
                                <ShoppingCart class="size-4" />
                                Takeaway
                            </Button>
                        </div>

                        <div v-if="orderType === 'dine_in'" class="grid gap-2">
                            <Label class="text-xs">Meja</Label>
                            <Select v-model="selectedTable">
                                <SelectTrigger class="w-full">
                                    <SelectValue
                                        placeholder="Pilih meja tersedia"
                                    />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="table in tables"
                                        :key="table.id"
                                        :value="String(table.id)"
                                    >
                                        {{ table.name }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <p
                                v-if="tables.length === 0"
                                class="text-xs text-destructive"
                            >
                                Tidak ada meja tersedia. Gunakan takeaway atau
                                kosongkan meja terlebih dahulu.
                            </p>
                            <p
                                v-else-if="validationMessage('table_id')"
                                class="text-xs text-destructive"
                            >
                                {{ validationMessage('table_id') }}
                            </p>
                        </div>

                        <div
                            v-if="cart.length > 0"
                            class="flex max-h-[340px] flex-col divide-y divide-border overflow-y-auto rounded-lg border border-border"
                        >
                            <div
                                v-for="line in cart"
                                :key="line.product.id"
                                class="flex flex-col gap-2 p-3"
                            >
                                <div
                                    class="flex items-start justify-between gap-2"
                                >
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-medium">
                                            {{ line.product.name }}
                                        </p>
                                        <p
                                            class="text-xs text-muted-foreground"
                                        >
                                            {{
                                                formatMoney(line.product.price)
                                            }}
                                        </p>
                                    </div>
                                    <Button
                                        variant="ghost"
                                        size="icon-sm"
                                        class="text-muted-foreground hover:text-destructive"
                                        @click="removeLine(line)"
                                    >
                                        <Trash2 class="size-4" />
                                    </Button>
                                </div>
                                <div class="flex items-center justify-between">
                                    <div
                                        class="flex items-center gap-1 rounded-md border border-border"
                                    >
                                        <Button
                                            variant="ghost"
                                            size="icon-sm"
                                            @click="decrease(line)"
                                        >
                                            <Minus class="size-3.5" />
                                        </Button>
                                        <span
                                            class="w-8 text-center text-sm font-medium"
                                            >{{ line.quantity }}</span
                                        >
                                        <Button
                                            variant="ghost"
                                            size="icon-sm"
                                            @click="addProduct(line.product)"
                                        >
                                            <Plus class="size-3.5" />
                                        </Button>
                                    </div>
                                    <p class="text-sm font-semibold">
                                        {{
                                            formatMoney(
                                                Number(line.product.price) *
                                                    line.quantity,
                                            )
                                        }}
                                    </p>
                                </div>
                            </div>
                        </div>
                        <div
                            v-else
                            class="rounded-lg border border-dashed border-border px-4 py-8 text-center text-sm text-muted-foreground"
                        >
                            Belum ada item. Pilih produk di sebelah kiri.
                        </div>

                        <div class="space-y-2 border-t border-border pt-3">
                            <div
                                class="flex items-center justify-between text-sm"
                            >
                                <span class="text-muted-foreground"
                                    >Subtotal</span
                                >
                                <span class="text-lg font-bold">{{
                                    formatMoney(subtotal)
                                }}</span>
                            </div>
                            <div
                                class="flex items-center justify-between text-sm"
                            >
                                <span class="text-muted-foreground">Total</span>
                                <span class="text-lg font-bold">{{
                                    formatMoney(subtotal)
                                }}</span>
                            </div>
                        </div>

                        <div class="grid gap-2">
                            <Label for="amount_received" class="text-xs"
                                >Uang diterima</Label
                            >
                            <Input
                                id="amount_received"
                                v-model="amountReceived"
                                type="number"
                                min="0"
                                placeholder="0"
                            />
                            <div class="flex flex-wrap gap-2">
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    :disabled="subtotal <= 0"
                                    @click="setAmount(subtotal)"
                                >
                                    Uang pas
                                </Button>
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    @click="setAmount(50000)"
                                >
                                    Rp 50.000
                                </Button>
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    @click="setAmount(100000)"
                                >
                                    Rp 100.000
                                </Button>
                            </div>
                            <p
                                v-if="
                                    subtotal > 0 && received > 0 && change >= 0
                                "
                                class="text-sm text-muted-foreground"
                            >
                                Kembalian:
                                <span class="font-semibold text-foreground">{{
                                    formatMoney(change)
                                }}</span>
                            </p>
                            <p
                                v-if="validationMessage('amount_received')"
                                class="text-xs text-destructive"
                            >
                                {{ validationMessage('amount_received') }}
                            </p>
                        </div>

                        <Alert
                            v-if="
                                validationMessage('items') ||
                                validationMessage('branch')
                            "
                            variant="destructive"
                        >
                            <AlertTitle>Transaksi gagal</AlertTitle>
                            <AlertDescription>
                                {{
                                    validationMessage('items') ??
                                    validationMessage('branch')
                                }}
                            </AlertDescription>
                        </Alert>

                        <Button
                            class="w-full"
                            size="lg"
                            :disabled="!canCheckout || processing"
                            @click="checkout"
                        >
                            <Spinner v-if="processing" />
                            <Wallet v-else class="size-4" />
                            Proses Pembayaran
                        </Button>
                    </CardContent>
                </Card>
            </div>
        </div>

        <Dialog v-model:open="successOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <div
                        class="mb-2 flex size-11 items-center justify-center rounded-full bg-primary-soft text-primary"
                    >
                        <CheckCircle2 class="size-6" />
                    </div>
                    <DialogTitle>Transaksi berhasil</DialogTitle>
                    <DialogDescription>
                        Pembayaran telah diterima dan transaksi tercatat.
                    </DialogDescription>
                </DialogHeader>
                <div
                    v-if="success"
                    class="space-y-2 rounded-lg border border-border bg-muted/40 p-4 text-sm"
                >
                    <div class="flex justify-between">
                        <span class="text-muted-foreground">Invoice</span>
                        <span class="font-medium">{{
                            success.invoice_number
                        }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-muted-foreground">Total</span>
                        <span class="font-semibold">{{
                            formatMoney(success.total)
                        }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-muted-foreground">Kembalian</span>
                        <span class="font-semibold">{{
                            formatMoney(success.change_amount)
                        }}</span>
                    </div>
                </div>
                <DialogFooter>
                    <Button variant="outline" @click="successOpen = false"
                        >Tutup</Button
                    >
                    <Button as-child @click="successOpen = false">
                        <Link :href="index()">Lihat Transaksi</Link>
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
