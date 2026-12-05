<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DeleteUserForm from './Partials/DeleteUserForm.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';
import { Head } from '@inertiajs/vue3';

defineProps({
    mustVerifyEmail: { type: Boolean },
    status: { type: String },
});
</script>

<template>
    <Head title="Pengaturan profil" />
    <AuthenticatedLayout>
        <template #header>
            <div class="page-heading-copy">
                <p class="page-eyebrow">PREFERENSI AKUN</p>
                <h1>Pengaturan profil</h1>
                <p>Kelola informasi pribadi dan keamanan akunmu.</p>
            </div>
        </template>
        <div class="app-content-width profile-content">
            <section class="profile-card glass-panel"><div class="profile-card-heading"><span class="profile-card-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><circle cx="12" cy="8" r="3.2"/><path d="M5.5 19c.8-3.2 3-4.8 6.5-4.8s5.7 1.6 6.5 4.8" stroke-linecap="round"/></svg></span><div><h2>Informasi profil</h2><p>Perbarui nama dan alamat email akun.</p></div></div><UpdateProfileInformationForm :must-verify-email="mustVerifyEmail" :status="status" class="profile-form" /></section>
            <section class="profile-card glass-panel"><div class="profile-card-heading"><span class="profile-card-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><rect x="5" y="10" width="14" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3" stroke-linecap="round"/></svg></span><div><h2>Keamanan akun</h2><p>Gunakan kata sandi yang kuat dan unik.</p></div></div><UpdatePasswordForm class="profile-form" /></section>
            <section class="profile-card profile-danger-card"><div class="profile-card-heading"><span class="profile-card-icon danger-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M5 7h14M10 7V4h4v3m-7 0 1 13h8l1-13M10 11v5m4-5v5" stroke-linecap="round" stroke-linejoin="round"/></svg></span><div><h2>Hapus akun</h2><p>Pengelolaan permanen akun PaketUjian.</p></div></div><DeleteUserForm class="profile-form" /></section>
        </div>
    </AuthenticatedLayout>
</template>
