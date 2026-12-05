<script setup>
defineProps({
    type: {
        type: String,
        default: 'button',
    },
});
</script>

<template>
    <button :type="type" class="pu-btn pu-btn-secondary">
        <slot />
    </button>
</template>
