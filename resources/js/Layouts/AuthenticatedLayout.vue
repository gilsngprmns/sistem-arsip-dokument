<script setup>
import { nextTick, onMounted, onUnmounted, ref } from 'vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import NavLink from '@/Components/NavLink.vue';
import ResponsiveNavLink from '@/Components/ResponsiveNavLink.vue';
import { Link } from '@inertiajs/vue3';
import { institution } from '@/config/institution';

const showingNavigationDropdown = ref(false);
const mobileNavigationButton = ref(null);

const toggleMobileNavigation = async () => {
    showingNavigationDropdown.value = !showingNavigationDropdown.value;
    await nextTick();
    if (showingNavigationDropdown.value) {
        document.querySelector('#responsive-navigation nav a')?.focus();
    } else {
        mobileNavigationButton.value?.focus();
    }
};

const closeMobileNavigationOnEscape = (event) => {
    if (event.key === 'Escape' && showingNavigationDropdown.value) {
        showingNavigationDropdown.value = false;
        nextTick(() => mobileNavigationButton.value?.focus());
    }
};

onMounted(() => window.addEventListener('keydown', closeMobileNavigationOnEscape));
onUnmounted(() => window.removeEventListener('keydown', closeMobileNavigationOnEscape));
</script>

<template>
    <div>
        <div class="min-h-screen bg-gray-100">
            <nav
                aria-label="Navigasi utama"
                class="border-b border-gray-100 bg-white"
            >
                <!-- Primary Navigation Menu -->
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div class="flex h-16 justify-between">
                        <div class="flex">
                            <!-- Logo -->
                            <div class="flex shrink-0 items-center">
                                <Link :href="route('dashboard')">
                                    <img
                                        :src="institution.logoPath"
                                        :alt="`Logo ${institution.name}`"
                                        class="block h-9 w-auto object-contain"
                                    >
                                </Link>
                            </div>

                            <!-- Navigation Links -->
                            <div
                                class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex"
                            >
                                <NavLink
                                    :href="route('dashboard')"
                                    :active="route().current('dashboard')"
                                >
                                    Dashboard
                                </NavLink>
                            </div>
                        </div>

                        <div class="hidden sm:ms-6 sm:flex sm:items-center">
                            <!-- Settings Dropdown -->
                            <div class="relative ms-3">
                                <Dropdown align="right" width="48">
                                    <template #trigger>
                                        <span class="inline-flex rounded-md">
                                            <button
                                                type="button"
                                                class="inline-flex items-center rounded-md border border-transparent bg-white px-3 py-2 text-sm font-medium leading-4 text-gray-500 transition duration-150 ease-in-out hover:text-gray-700 focus:outline-none"
                                            >
                                                {{ $page.props.auth.user.name }}

                                                <AppIcon
                                                    name="chevron-down"
                                                    :size="16"
                                                    :stroke-width="2"
                                                    class="-me-0.5 ms-2 h-4 w-4"
                                                    decorative
                                                />
                                            </button>
                                        </span>
                                    </template>

                                    <template #content>
                                        <DropdownLink
                                            :href="route('profile.edit')"
                                        >
                                            Profile
                                        </DropdownLink>
                                        <DropdownLink
                                            :href="route('logout')"
                                            method="post"
                                            as="button"
                                        >
                                            Log Out
                                        </DropdownLink>
                                    </template>
                                </Dropdown>
                            </div>
                        </div>

                        <!-- Hamburger -->
                        <div class="-me-2 flex items-center sm:hidden">
                            <button
                                type="button"
                                ref="mobileNavigationButton"
                                :aria-label="showingNavigationDropdown ? 'Tutup menu navigasi' : 'Buka menu navigasi'"
                                aria-controls="responsive-navigation"
                                :aria-expanded="showingNavigationDropdown"
                                @click="toggleMobileNavigation"
                                class="inline-flex items-center justify-center rounded-md p-2 text-gray-400 transition duration-150 ease-in-out hover:bg-gray-100 hover:text-gray-500 focus:bg-gray-100 focus:text-gray-500 focus:outline-none"
                            >
                                <AppIcon
                                    name="menu"
                                    v-show="!showingNavigationDropdown"
                                    :size="24"
                                    :stroke-width="2"
                                    class="h-6 w-6"
                                    decorative
                                />
                                <AppIcon
                                    name="close"
                                    v-show="showingNavigationDropdown"
                                    :size="24"
                                    :stroke-width="2"
                                    class="h-6 w-6"
                                    decorative
                                />
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Responsive Navigation Menu -->
                <div
                    id="responsive-navigation"
                    :class="{
                        block: showingNavigationDropdown,
                        hidden: !showingNavigationDropdown,
                    }"
                    class="sm:hidden"
                >
                    <nav aria-label="Navigasi seluler" class="space-y-1 pb-3 pt-2">
                        <ResponsiveNavLink
                            :href="route('dashboard')"
                            :active="route().current('dashboard')"
                        >
                            Dashboard
                        </ResponsiveNavLink>
                    </nav>

                    <!-- Responsive Settings Options -->
                    <div
                        class="border-t border-gray-200 pb-1 pt-4"
                    >
                        <div class="px-4">
                            <div
                                class="text-base font-medium text-gray-800"
                            >
                                {{ $page.props.auth.user.name }}
                            </div>
                            <div class="text-sm font-medium text-gray-500">
                                {{ $page.props.auth.user.email }}
                            </div>
                        </div>

                        <div class="mt-3 space-y-1">
                            <ResponsiveNavLink :href="route('profile.edit')">
                                Profile
                            </ResponsiveNavLink>
                            <ResponsiveNavLink
                                :href="route('logout')"
                                method="post"
                                as="button"
                            >
                                Log Out
                            </ResponsiveNavLink>
                        </div>
                    </div>
                </div>
            </nav>

            <!-- Page Heading -->
            <header
                class="bg-white shadow"
                v-if="$slots.header"
            >
                <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                    <slot name="header" />
                </div>
            </header>

            <!-- Page Content -->
            <main id="main-content" tabindex="-1">
                <slot />
            </main>
        </div>
    </div>
</template>
