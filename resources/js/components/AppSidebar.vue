<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    ChartColumn,
    LayoutGrid,
    ReceiptText,
    ShoppingCart,
    Store,
    Users,
} from '@lucide/vue';
import AppLogo from '@/components/AppLogo.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import { index as branchesIndex } from '@/routes/branches';
import { index as posIndex } from '@/routes/pos';
import { index as reportsIndex } from '@/routes/reports';
import { index as transactionsIndex } from '@/routes/transactions';
import { index as usersIndex } from '@/routes/users';
import type { NavItem } from '@/types';

const operationalNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    },
    {
        title: 'Kasir (POS)',
        href: posIndex(),
        icon: ShoppingCart,
    },
    {
        title: 'Transaksi',
        href: transactionsIndex(),
        icon: ReceiptText,
    },
    {
        title: 'Laporan',
        href: reportsIndex(),
        icon: ChartColumn,
    },
];

const adminNavItems: NavItem[] = [
    {
        title: 'Cabang',
        href: branchesIndex(),
        icon: Store,
    },
    {
        title: 'Pengguna',
        href: usersIndex(),
        icon: Users,
    },
];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent class="gap-2">
            <NavMain :items="operationalNavItems" label="Operasional" />
            <NavMain :items="adminNavItems" label="Administrasi" />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
