<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Image } from '@lucide/vue';
import { api } from '../services/api';
import { notify, useFeedback } from '../services/feedback';
import type { Hazard } from '../types';
import AppForm from './AppForm.vue';
import FormInput from './FormInput.vue';
import FormSelect from './FormSelect.vue';
import ReportMapImage from './ReportMapImage.vue';

type MapPhoto = { map_photo_id: string | null; map_photo_url: string | null };
const props = defineProps<{ report: Hazard }>();
const emit = defineEmits<{ updated: [photo: MapPhoto] }>();
const choice = ref(props.report.map_photo_id ?? '');
const reviewed = ref(false);
const busy = ref(false);
const error = ref('');
const photos = computed(() => props.report.photos.filter(photo => photo.photo_type !== 'resolution'));
useFeedback([error]);
watch(() => props.report.map_photo_id, photo => { choice.value = photo ?? ''; reviewed.value = false; });

async function save(photoId: string | null) {
  if (busy.value || (photoId && !reviewed.value)) return;
  busy.value = true;
  error.value = '';
  try {
    const data = await api<MapPhoto>(`/api/admin/reports/${props.report.id}/map-photo`, {
      method: 'PUT',
      body: JSON.stringify({ photo_id: photoId, ...(photoId ? { privacy_reviewed: true } : {}) }),
    });
    emit('updated', data);
    notify(photoId ? 'Photo thumbnail published to the community map.' : 'Photo thumbnail removed from the community map.');
  } catch (failure) {
    error.value = (failure as Error).message;
  } finally {
    busy.value = false;
  }
}
</script>

<template>
  <section class="map-photo-review review-step">
    <h3><Image :size="20" aria-hidden="true" /> Community map photo</h3>
    <p v-if="!report.map_photo_allowed" class="field-help">The reporter can allow a community map photo in My reports.</p>
    <template v-else>
    <p class="field-help">Publish one reviewed incident photo as a small preview. Check the original above for faces, injuries, license plates and identifying details before sharing.</p>
    <ReportMapImage v-if="report.map_photo_url" :key="report.map_photo_id ?? undefined" :report="report" />
    <AppForm v-if="photos.some(photo => photo.map_preview_eligible) || report.map_photo_id" class="form-body" @submit.prevent="save(choice)">
      <label>Photo for the community map
        <FormSelect v-model="choice" name="photo_id" aria-label="Photo for the community map" :disabled="busy" @change="reviewed = false">
          <option value="" disabled>Choose an incident photo</option>
          <template v-for="(photo, index) in photos" :key="photo.id">
            <option v-if="photo.map_preview_eligible" :value="photo.id">Incident photo {{ index + 1 }}</option>
          </template>
        </FormSelect>
      </label>
      <label v-if="choice && choice !== report.map_photo_id" class="checkbox-label"><FormInput v-model="reviewed" type="checkbox" :disabled="busy" />I reviewed this image and confirm it can be shared publicly.</label>
      <div class="map-photo-actions">
        <button type="submit" class="button primary" :disabled="busy || !reviewed || !choice || choice === report.map_photo_id">Publish map photo</button>
        <button v-if="report.map_photo_id" type="button" class="button secondary" :disabled="busy" @click="save(null)">Remove map photo</button>
      </div>
    </AppForm>
    <p v-else class="field-help">An accepted incident photo is needed to publish a preview.</p>
    </template>
  </section>
</template>

<style scoped>
.map-photo-review h3 { display: flex; align-items: center; gap: 8px; }
.map-photo-review :deep(.report-map-image) { max-width: 320px; margin: 10px 0; }
.map-photo-actions { display: flex; flex-wrap: wrap; gap: 9px; }
</style>
