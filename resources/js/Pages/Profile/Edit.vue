<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ClearAccountDataForm from './Partials/ClearAccountDataForm.vue';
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
    <Head title="Profil & Pengaturan" />

    <AuthenticatedLayout>
        <template #header>
            <div>
                <h1>Profil & Pengaturan</h1>
                <p>Kelola informasi akun, alamat email, dan keamanan kata sandi.</p>
            </div>
        </template>

        <div class="pu-container space-y-6">
            <section class="pu-card p-6 sm:p-8">
                <div class="mb-6 flex items-start gap-3.5 border-b border-[#342418]/10 pb-5">
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-[#e4632a]/10 text-[#c44e1e]" aria-hidden="true">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <circle cx="12" cy="8" r="3.2" />
                            <path d="M5.5 19c.8-3.2 3-4.8 6.5-4.8s5.7 1.6 6.5 4.8" stroke-linecap="round" />
                        </svg>
                    </span>
                    <div>
                        <h2 class="text-base font-semibold text-[#1c1714]">Informasi profil</h2>
                        <p class="mt-0.5 text-sm text-[#5e564e]">Perbarui nama dan alamat email yang terhubung dengan akunmu.</p>
                    </div>
                </div>
                <UpdateProfileInformationForm :must-verify-email="mustVerifyEmail" :status="status" class="max-w-xl" />
            </section>

            <section class="pu-card p-6 sm:p-8">
                <div class="mb-6 flex items-start gap-3.5 border-b border-[#342418]/10 pb-5">
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-[#e4632a]/10 text-[#c44e1e]" aria-hidden="true">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <rect x="5" y="10" width="14" height="10" rx="2" />
                            <path d="M8 10V7a4 4 0 0 1 8 0v3" stroke-linecap="round" />
                        </svg>
                    </span>
                    <div>
                        <h2 class="text-base font-semibold text-[#1c1714]">Keamanan akun</h2>
                        <p class="mt-0.5 text-sm text-[#5e564e]">Gunakan kata sandi yang kuat dan unik untuk menjaga keamanan akun.</p>
                    </div>
                </div>
                <UpdatePasswordForm class="max-w-xl" />
            </section>

            <section class="pu-card border-[#f04438]/20 p-6 sm:p-8">
                <div class="mb-6 flex items-start gap-3.5 border-b border-[#342418]/10 pb-5">
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-[#f04438]/10 text-[#b42318]" aria-hidden="true">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path d="M4 7h16M9 7V4h6v3M6 7l1 12a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2l1-12" stroke-linecap="round" stroke-linejoin="round" />
                            <path d="M10 12h4" stroke-linecap="round" />
                        </svg>
                    </span>
                    <div>
                        <h2 class="text-base font-semibold text-[#1c1714]">Hapus data akun</h2>
                        <p class="mt-0.5 text-sm text-[#5e564e]">Bersihkan semua riwayat bank soal dan koreksi untuk kembali ke tampilan awal.</p>
                    </div>
                </div>
                <ClearAccountDataForm class="max-w-xl" />
            </section>

            <section class="pu-card border-[#f04438]/20 p-6 sm:p-8">
                <div class="mb-6 flex items-start gap-3.5 border-b border-[#342418]/10 pb-5">
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-[#f04438]/10 text-[#b42318]" aria-hidden="true">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path d="M5 7h14M10 7V4h4v3m-7 0 1 13h8l1-13M10 11v5m4-5v5" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </span>
                    <div>
                        <h2 class="text-base font-semibold text-[#1c1714]">Hapus akun</h2>
                        <p class="mt-0.5 text-sm text-[#5e564e]">Tindakan permanen untuk menghapus akun beserta data terkait.</p>
                    </div>
                </div>
                <DeleteUserForm class="max-w-xl" />
            </section>
        </div>
    </AuthenticatedLayout>
</template>
