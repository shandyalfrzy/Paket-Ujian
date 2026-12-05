<script setup>
import { ref } from 'vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import { Link } from '@inertiajs/vue3';

const showingNavigationDropdown = ref(false);
</script>

<template>
    <div class="app-shell min-h-screen">
        <div class="app-glow app-glow-one" aria-hidden="true"></div>
        <div class="app-glow app-glow-two" aria-hidden="true"></div>
        <nav class="app-navbar">
            <div class="app-navbar-inner">
                <Link :href="route('dashboard')" class="app-brand" aria-label="PaketUjian beranda">
                    <img src="/images/Logo-PaketUjian.png" alt="PaketUjian" class="app-brand-image" />
                </Link>

                <div class="app-nav-links">
                    <Link :href="route('dashboard')" :class="['app-nav-link', { 'is-active': route().current('dashboard') }]">Dashboard</Link>
                </div>

                <div class="app-user-area">
                    <span class="app-user-avatar">{{ ($page.props.auth.user.name || 'U').charAt(0).toUpperCase() }}</span>
                    <Dropdown align="right" width="48">
                        <template #trigger>
                            <button type="button" class="app-user-trigger">
                                <span>{{ $page.props.auth.user.name }}</span>
                                <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.22 7.22a.75.75 0 0 1 1.06 0L10 10.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 8.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd"/></svg>
                            </button>
                        </template>
                        <template #content>
                            <DropdownLink :href="route('profile.edit')">Pengaturan profil</DropdownLink>
                            <DropdownLink :href="route('logout')" method="post" as="button">Keluar</DropdownLink>
                        </template>
                    </Dropdown>
                </div>

                <button class="app-mobile-toggle" type="button" @click="showingNavigationDropdown = !showingNavigationDropdown" :aria-expanded="showingNavigationDropdown" aria-label="Buka navigasi">
                    <svg v-if="!showingNavigationDropdown" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 7h16M4 12h16M4 17h16" stroke-linecap="round"/></svg>
                    <svg v-else viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m6 6 12 12M18 6 6 18" stroke-linecap="round"/></svg>
                </button>
            </div>
            <div v-if="showingNavigationDropdown" class="app-mobile-menu">
                <Link :href="route('dashboard')" class="app-mobile-link" @click="showingNavigationDropdown = false">Dashboard</Link>
                <Link :href="route('profile.edit')" class="app-mobile-link" @click="showingNavigationDropdown = false">Pengaturan profil</Link>
                <Link :href="route('logout')" method="post" as="button" class="app-mobile-link">Keluar</Link>
            </div>
        </nav>

        <header v-if="$slots.header" class="app-page-heading">
            <div class="app-content-width"><slot name="header" /></div>
        </header>
        <main class="app-main"><slot /></main>
        <footer class="app-footer"><span>© {{ new Date().getFullYear() }} PaketUjian</span><span>Dibuat untuk proses evaluasi yang lebih baik.</span></footer>
    </div>
</template>
