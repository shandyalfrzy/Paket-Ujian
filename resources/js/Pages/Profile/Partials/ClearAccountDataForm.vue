<script setup>
import DangerButton from '@/Components/DangerButton.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import Modal from '@/Components/Modal.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { useForm } from '@inertiajs/vue3';
import { nextTick, ref } from 'vue';

const confirmingDataClear = ref(false);
const passwordInput = ref(null);

const form = useForm({
    password: '',
});

const confirmDataClear = () => {
    confirmingDataClear.value = true;

    nextTick(() => passwordInput.value?.focus());
};

const clearAccountData = () => {
    form.delete(route('profile.clear-data'), {
        preserveScroll: true,
        onSuccess: () => closeModal(),
        onError: () => passwordInput.value?.focus(),
        onFinish: () => form.reset(),
    });
};

const closeModal = () => {
    confirmingDataClear.value = false;

    form.clearErrors();
    form.reset();
};
</script>

<template>
    <section class="space-y-6">
        <header>
            <h2 class="text-lg font-medium text-[#1c1714]">
                Bersihkan seluruh riwayat data
            </h2>

            <p class="mt-1 text-sm text-[#5e564e]">
                Menghapus seluruh bank soal, paket ujian, soal varian, riwayat koreksi, log AI, dan berkas unggahan
                milik akun ini tanpa menghapus akun Anda. Tampilan aplikasi akan kembali seperti awal.
            </p>
        </header>

        <DangerButton @click="confirmDataClear">Hapus data akun</DangerButton>

        <Modal :show="confirmingDataClear" @close="closeModal">
            <div class="p-6">
                <h2 class="text-lg font-medium text-[#1c1714]">
                    Hapus seluruh data riwayat akun?
                </h2>

                <p class="mt-1 text-sm text-[#5e564e]">
                    Semua bank soal, paket ujian, hasil koreksi, dan berkas yang pernah diunggah akan dihapus permanen.
                    Akun Anda tetap aktif dan bisa langsung digunakan kembali. Masukkan kata sandi untuk konfirmasi.
                </p>

                <div class="mt-6">
                    <InputLabel
                        for="clear_data_password"
                        value="Kata sandi"
                        class="sr-only"
                    />

                    <TextInput
                        id="clear_data_password"
                        ref="passwordInput"
                        v-model="form.password"
                        type="password"
                        class="mt-1 block w-3/4"
                        placeholder="Kata sandi"
                        @keyup.enter="clearAccountData"
                    />

                    <InputError :message="form.errors.password" class="mt-2" />
                </div>

                <div class="mt-6 flex justify-end">
                    <SecondaryButton @click="closeModal">
                        Batal
                    </SecondaryButton>

                    <DangerButton
                        class="ms-3"
                        :class="{ 'opacity-25': form.processing }"
                        :disabled="form.processing"
                        @click="clearAccountData"
                    >
                        Hapus semua data
                    </DangerButton>
                </div>
            </div>
        </Modal>
    </section>
</template>
