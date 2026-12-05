<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    href: {
        type: String,
        required: true,
    },
});
</script>

<template>
    <Link
        :href="href"
        class="block w-full px-4 py-2.5 text-start text-sm leading-5 text-[#1c1714] transition duration-150 ease-in-out hover:bg-[#f3eee7] focus:bg-[#f3eee7] focus:outline-none"
    >
        <slot />
    </Link>
</template>
