<script setup>
import { ref } from 'vue';
import AppBrand from '@/Components/AppBrand.vue';
import SidebarNavLink from '@/Components/SidebarNavLink.vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import { Link } from '@inertiajs/vue3';
import {
    HomeIcon,
    Bars3Icon,
    XMarkIcon,
} from '@heroicons/vue/24/outline';

const sidebarOpen = ref(false);

const closeSidebar = () => {
    sidebarOpen.value = false;
};
</script>

<template>
    <div class="min-h-screen bg-slate-50">
        <!-- Mobile overlay -->
        <div
            v-if="sidebarOpen"
            class="fixed inset-0 z-40 bg-slate-900/60 backdrop-blur-sm lg:hidden"
            @click="closeSidebar"
        />

        <!-- Sidebar -->
        <aside
            :class="[
                'fixed inset-y-0 left-0 z-50 flex w-64 flex-col bg-slate-900 transition-transform duration-200 lg:translate-x-0',
                sidebarOpen ? 'translate-x-0' : '-translate-x-full',
            ]"
        >
            <div class="flex h-16 items-center justify-between border-b border-slate-800 px-4">
                <AppBrand />
                <button
                    type="button"
                    class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-800 hover:text-white lg:hidden"
                    @click="closeSidebar"
                >
                    <XMarkIcon class="h-5 w-5" />
                </button>
            </div>

            <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4">
                <p class="mb-2 px-3 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    Menu
                </p>
                <SidebarNavLink
                    :href="route('dashboard')"
                    :active="route().current('dashboard')"
                    :icon="HomeIcon"
                    description="Overview & quick start"
                >
                    Home
                </SidebarNavLink>

                <p class="mb-2 mt-6 px-3 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    Payroll workflow
                </p>
                <SidebarNavLink
                    :href="route('employees.index')"
                    :active="route().current('employees.*')"
                    :step="1"
                    description="Staff records & NINO"
                >
                    Employees
                </SidebarNavLink>
                <SidebarNavLink
                    :href="route('payrolls.index')"
                    :active="route().current('payrolls.*')"
                    :step="2"
                    description="Run pay & payslips"
                >
                    Payrolls
                </SidebarNavLink>
                <SidebarNavLink
                    :href="route('hmrc.index')"
                    :active="route().current('hmrc.*')"
                    :step="3"
                    description="FPS & EPS to HMRC"
                >
                    HMRC
                </SidebarNavLink>
            </nav>

            <div class="border-t border-slate-800 p-4">
                <div class="rounded-lg bg-slate-800/60 p-3">
                    <p class="text-xs font-medium text-slate-400">Signed in as</p>
                    <p class="truncate text-sm font-semibold text-white">{{ $page.props.auth.user.name }}</p>
                    <p class="truncate text-xs text-slate-500">{{ $page.props.auth.user.email }}</p>
                    <div class="mt-3 flex gap-2">
                        <Link
                            :href="route('profile.edit')"
                            class="flex-1 rounded-md bg-slate-700 px-2 py-1.5 text-center text-xs font-medium text-slate-200 hover:bg-slate-600"
                        >
                            Profile
                        </Link>
                        <Link
                            :href="route('logout')"
                            method="post"
                            as="button"
                            class="flex-1 rounded-md bg-slate-700 px-2 py-1.5 text-center text-xs font-medium text-slate-200 hover:bg-slate-600"
                        >
                            Log out
                        </Link>
                    </div>
                </div>
            </div>
        </aside>

        <!-- Main -->
        <div class="lg:pl-64">
            <!-- Top bar (mobile) -->
            <header class="sticky top-0 z-30 flex h-14 items-center gap-4 border-b border-slate-200/80 bg-white/90 px-4 backdrop-blur lg:hidden">
                <button
                    type="button"
                    class="rounded-lg p-2 text-slate-500 hover:bg-slate-100"
                    @click="sidebarOpen = true"
                >
                    <Bars3Icon class="h-5 w-5" />
                </button>
                <AppBrand compact theme="light" />
                <div class="ml-auto">
                    <Dropdown align="right" width="48">
                        <template #trigger>
                            <button
                                type="button"
                                class="flex h-8 w-8 items-center justify-center rounded-full bg-brand-100 text-sm font-bold text-brand-700"
                            >
                                {{ $page.props.auth.user.name?.charAt(0) }}
                            </button>
                        </template>
                        <template #content>
                            <DropdownLink :href="route('profile.edit')">Profile</DropdownLink>
                            <DropdownLink :href="route('logout')" method="post" as="button">
                                Log Out
                            </DropdownLink>
                        </template>
                    </Dropdown>
                </div>
            </header>

            <!-- Page header slot -->
            <div v-if="$slots.header" class="border-b border-slate-200/80 bg-white">
                <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                    <slot name="header" />
                </div>
            </div>

            <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
                <slot />
            </main>
        </div>
    </div>
</template>
