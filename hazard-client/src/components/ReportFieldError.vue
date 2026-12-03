<script setup lang="ts">
import { CircleAlert } from '@lucide/vue';
defineProps<{ message?: string }>();
</script>

<template>
  <span v-if="message" class="report-field-error"><CircleAlert :size="18" aria-hidden="true" />{{ message }}</span>
</template>

<style scoped>
.report-field-error { display: flex; align-items: flex-start; gap: 7px; color: #962f24; font-size: .875rem; line-height: 1.5; }
.report-field-error svg { flex: none; margin-top: 2px; }
</style>
