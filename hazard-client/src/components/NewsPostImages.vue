<script setup lang="ts">
import { API_SERVER_URL } from '../config/api';

defineProps<{ urls?: string[] }>();
</script>

<template>
  <div v-if="urls?.length" class="post-images" :class="{ single: urls.length === 1 }">
    <img v-for="(url, index) in urls" :key="url" :src="API_SERVER_URL + url"
      :alt="'Reviewed incident photo ' + (index + 1)" width="480" height="360" loading="lazy" decoding="async">
  </div>
</template>

<style scoped>
.post-images { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 145px), 1fr)); gap: 6px; margin-block: 14px; }
.post-images img { width: 100%; height: auto; aspect-ratio: 4 / 3; object-fit: contain; background: #eef4ef; border-radius: 10px; }
.post-images.single img { max-height: 360px; }
</style>
