<script setup lang="ts">
import { computed, onMounted, ref, useId } from 'vue';
import { api } from '../services/api';
import { notify, useFeedback } from '../services/feedback';
import { acceptedStatuses, type Hazard } from '../types';
import AppForm from './AppForm.vue';
import ConfirmDialog from './ConfirmDialog.vue';
import FormInput from './FormInput.vue';
import FormTextarea from './FormTextarea.vue';
import Modal from './Modal.vue';
import NewsPostPreview from './NewsPostPreview.vue';

const props = defineProps<{ initial: Hazard }>();
const emit = defineEmits<{ updated: []; close: [] }>();
const report = ref(props.initial);
const title = ref('');
const summary = ref('');
const selectedIds = ref<string[]>([]);
const reviewed = ref(false);
const loading = ref(true);
const loaded = ref(false);
const pending = ref<'publish' | 'delete' | null>(null);
const busy = ref(false);
const error = ref('');
const formId = useId();
const eligible = computed(() => !!report.value.fact_checked_at && acceptedStatuses.includes(report.value.status));
const availablePhotos = computed(() => report.value.news_photos_allowed
  ? report.value.photos.filter(photo => photo.photo_type !== 'resolution')
      .map((photo, index) => ({ photo, number: index + 1 })).filter(({ photo }) => photo.map_preview_eligible)
  : []);
const selectedPhotos = computed(() => availablePhotos.value.map(({ photo }) => photo).filter(photo => selectedIds.value.includes(photo.id)));
const preview = computed(() => ({
  ...report.value,
  public_reporter_name: report.value.show_reporter_name ? report.value.reporter?.name : null,
  public_occurred_at: report.value.occurred_at,
}));
useFeedback([error]);

onMounted(async () => {
  try {
    report.value = (await api<{ data: Hazard }>('/api/reports/' + props.initial.id)).data;
    title.value = report.value.public_title ?? '';
    summary.value = report.value.public_summary ?? '';
    selectedIds.value = report.value.news_photo_ids ?? [];
    loaded.value = true;
  } catch (e) {
    error.value = (e as Error).message;
  } finally { loading.value = false; }
});

async function save() {
  if (!pending.value || busy.value) return;
  busy.value = true;
  error.value = '';
  try {
    const deleting = pending.value === 'delete';
    await api('/api/admin/reports/' + report.value.id + '/post', deleting ? { method: 'DELETE' } : {
      method: 'POST',
      body: JSON.stringify({
        public_title: title.value, public_summary: summary.value, privacy_reviewed: reviewed.value,
        news_photo_ids: selectedPhotos.value.map(photo => photo.id),
      }),
    });
    pending.value = null;
    emit('updated');
    notify(deleting ? 'News post deleted.' : 'Reviewed news post published to the community feed.', 'success');
  } catch (e) { error.value = (e as Error).message; }
  finally { busy.value = false; }
}
</script>

<template>
  <Modal :title="report.published_at ? 'Edit community news post' : 'Create community news post'" wide @close="emit('close')">
    <p v-if="loading" class="field-help" role="status">Loading report for publication…</p>
    <p v-else-if="!loaded" class="notice neutral" role="status">The report could not be loaded. Reopen the composer to try again.</p>
    <p v-else-if="!eligible" class="notice neutral">Verify the report before creating a community news post.</p>
    <AppForm v-else :id="formId" class="form-body news-publication" @submit.prevent="pending = 'publish'">
      <label>Public title<FormInput v-model="title" minlength="5" maxlength="120" required name="title" /></label>
      <label>Public summary<FormTextarea v-model="summary" rows="4" minlength="15" maxlength="1000" required name="summary" /></label>
      <fieldset v-if="availablePhotos.length" class="post-photo-options">
        <legend>Incident photos to publish</legend>
        <label v-for="{ photo, number } in availablePhotos" :key="photo.id" class="checkbox-label">
          <input v-model="selectedIds" type="checkbox" :value="photo.id"> Include reviewed incident photo {{ number }}
        </label>
      </fieldset>
      <p v-else class="field-help">{{ report.news_photos_allowed ? 'The report has no eligible incident photos.' : 'The reporter has kept incident photos private.' }}</p>
      <p class="field-help">{{ report.show_reporter_name ? 'The reporter chose to show their display name.' : 'The reporter chose to stay anonymous.' }}</p>
      <NewsPostPreview :report="preview" :title="title" :summary="summary" :draft-photos="selectedPhotos" />
      <label class="checkbox-label"><FormInput v-model="reviewed" type="checkbox" required name="reviewed" />I checked the title, summary and selected photos for private details.</label>
    </AppForm>
    <template v-if="loaded && eligible" #footer>
      <div class="modal-actions">
        <button v-if="report.published_at" type="button" class="button secondary" :disabled="busy" @click="pending = 'delete'">Delete post</button>
        <button type="submit" :form="formId" class="button primary" :disabled="busy">{{ report.published_at ? 'Save news post changes' : 'Publish news post' }}</button>
      </div>
    </template>
  </Modal>
  <ConfirmDialog v-if="pending" :title="pending === 'delete' ? 'Delete this news post?' : 'Publish this news post?'"
    :message="pending === 'delete' ? 'This post will disappear from the community newsfeed and its share link. The verified report will stay available.' : 'The reviewed post will appear in the community newsfeed and on its share page.'"
    :confirm-label="pending === 'delete' ? 'Delete post' : 'Publish post'" :danger="pending === 'delete'" :busy="busy" :error="error"
    @close="pending = null" @confirm="save" />
</template>

<style scoped>
.news-publication { padding-inline: 0; }
.post-photo-options { display: grid; gap: 4px; padding: 10px 14px; border: 1px solid var(--border); border-radius: 10px; }
.post-photo-options legend { padding-inline: 5px; font-weight: 600; }
</style>
