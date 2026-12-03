<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { API_SERVER_URL } from '../config/api';
import { apiBlob } from '../services/api';
import type { Hazard } from '../types';

const props = defineProps<{ report: Hazard; includePrivate?: boolean }>();
const privatePath = computed(() => props.includePrivate
  ? props.report.photos.find(photo => photo.photo_type !== 'resolution')?.url : undefined);
const privateImage = ref('');
const publicImageFailed = ref(false);
const loading = ref(false);
const publicPath = computed(() => props.report.map_photo_url ? API_SERVER_URL + props.report.map_photo_url : '');
watch(publicPath, () => { publicImageFailed.value = false; });
const src = computed(() => privateImage.value || (!loading.value && !publicImageFailed.value ? publicPath.value : ''));
watch(privatePath, async (path, _, onCleanup) => {
  privateImage.value = '';
  loading.value = !!path;
  if (!path) return;
  const controller = new AbortController();
  let url: string | undefined;
  onCleanup(() => {
    controller.abort();
    if (url) URL.revokeObjectURL(url);
  });
  try {
    const image = await apiBlob(path, controller.signal);
    if (!controller.signal.aborted) {
      url = URL.createObjectURL(image);
      privateImage.value = url;
    }
  } catch {
    // Fall back to the approved thumbnail when private evidence is unavailable.
  } finally {
    if (!controller.signal.aborted) loading.value = false;
  }
}, { immediate: true });
</script>

<template>
  <img v-if="src" :src="src" class="report-map-image" width="480" height="270" decoding="async"
    alt="Reported hazard at the incident site" @error="privateImage ? privateImage = '' : publicImageFailed = true">
  <p v-else-if="loading" class="field-help" role="status">Loading photo…</p>
</template>

<style scoped>
.report-map-image { display: block; width: 100%; height: auto; aspect-ratio: 16 / 9; object-fit: contain; border-radius: 8px; background: #eaf0ec; }
</style>
