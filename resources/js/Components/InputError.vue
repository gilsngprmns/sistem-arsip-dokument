<script setup>
defineProps({
    message: {
        type: String,
    },
});
</script>

<template>
    <div v-show="message" data-input-error aria-live="polite" aria-atomic="true">
        <p class="form-error text-sm text-red-600">
            {{ message }}
        </p>
    </div>
</template>
