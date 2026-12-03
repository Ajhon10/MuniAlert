<script setup lang="ts">
import { onBeforeUnmount, ref, watch } from 'vue';
import { apiBlob } from '../services/api';
import { useFeedback } from '../services/feedback';
import type { Hazard } from '../types';
const props = defineProps<{ photos: Hazard['photos']; kind: 'incident' | 'resolution'; preview?: boolean; sequence?: number }>();
const images = ref<{ id: string; url: string }[]>([]);
const loading = ref(false); const error = ref(''); let generation = 0;
useFeedback([error]);
function clear() { images.value.forEach(item => URL.revokeObjectURL(item.url)); images.value = []; }
watch(() => props.photos, async photos => {
  const version = ++generation; clear(); error.value = ''; loading.value = true;
  try {
    const selected = photos.filter(photo => (photo.photo_type || 'incident') === props.kind);
    for (const photo of selected) {
      const blob = await apiBlob(photo.url);
      if (version !== generation) return;
      images.value.push({ id: photo.id, url: URL.createObjectURL(blob) });
    }
  } catch (e) { if (version === generation) error.value = (e as Error).message; }
  finally { if (version === generation) loading.value = false; }
}, { immediate: true });
onBeforeUnmount(() => { generation++; clear(); });
</script>
<template><section v-if="photos.some(photo => (photo.photo_type || 'incident') === kind)" class="evidence-section" :class="{ 'evidence-preview': preview }">
  <h3 v-if="!preview">{{ kind === 'incident' ? 'Incident photos' : 'Resolution photos' }} <span class="pill">Private</span></h3>
  <p v-if="loading" class="field-help" role="status">Loading private evidence…</p>
  <div class="detail-photos"><a v-for="(photo, index) in images" :key="photo.id" :href="photo.url" target="_blank" rel="noreferrer" :aria-label="`Open ${kind} photo ${sequence ?? index + 1}`"><img :src="photo.url" :alt="`${kind === 'incident' ? 'Incident' : 'Resolution'} evidence photo ${sequence ?? index + 1}`"></a></div>

</section></template>

<style scoped>
.evidence-preview { margin-block: 14px; }
.evidence-preview :deep(.detail-photos) { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 145px), 1fr)); gap: 6px; }
.evidence-preview :deep(img) { width: 100%; height: auto; max-height: 300px; aspect-ratio: 4 / 3; object-fit: contain; background: #eef4ef; }
</style>
