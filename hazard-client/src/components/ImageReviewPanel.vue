<script setup lang="ts">
import AppForm from './AppForm.vue';
import FormSelect from './FormSelect.vue';
import FormTextarea from './FormTextarea.vue';
import FormInput from './FormInput.vue';
import { computed, reactive, ref, watch } from 'vue';
import EvidencePhotos from './EvidencePhotos.vue';
import { ScanEye, RefreshCw, ChevronLeft, ChevronRight } from '@lucide/vue';
import { api } from '../services/api';
import { notify, useFeedback } from '../services/feedback';
import type { Hazard } from '../types';
const props = defineProps<{ report: Hazard }>();
const emit = defineEmits<{ refresh: [] }>();
const position = ref(0);
const reviewPhotos = computed(() => props.report.photos.filter(photo => photo.authenticity));
const photo = computed(() => reviewPhotos.value[position.value]);
const previewPhotos = computed(() => photo.value ? [photo.value] : []);
const direction = ref('forward');
watch(reviewPhotos, photos => { position.value = Math.max(0, Math.min(position.value, photos.length - 1)); });
function move(offset: number) {
  direction.value = offset < 0 ? 'backward' : 'forward';
  position.value += offset;
}
type Draft = { verdict: string; note: string; confirmed: boolean; version: number; busy: boolean };
const drafts = reactive<Record<string, Draft>>({}); const error = ref('');
useFeedback([error]);
const statuses: Record<string, string> = { not_assessed: 'Not assessed — no automated result', queued: 'Local check pending', unavailable: 'Local detector unavailable', possible_ai: 'Possible AI-generated image', low_signal: 'Low AI signal — authenticity still needs review', inconclusive: 'Automated result inconclusive' };
watch(() => props.report.photos, (photos, previous) => {
  for (const photo of photos) {
    const assessment = photo.authenticity;
    if (!assessment) continue;
    const old = drafts[photo.id];
    const priorReview = previous?.find(item => item.id === photo.id)?.authenticity?.review;
    const review = assessment.review;
    if (old?.version === assessment.version && priorReview?.at === review?.at
      && priorReview?.verdict === review?.verdict && priorReview?.note === review?.note) continue;
    drafts[photo.id] = {
      verdict: review?.verdict || '', note: review?.note || '',
      confirmed: false, version: assessment.version, busy: false,
    };
  }
}, { immediate: true });
function photoNumber(photo: Hazard['photos'][number]) { const kind = photo.photo_type || 'incident'; return props.report.photos.filter(item => (item.photo_type || 'incident') === kind).findIndex(item => item.id === photo.id) + 1; }
async function save(photo: Hazard['photos'][number]) {
  const draft = drafts[photo.id]; if (!draft || draft.busy) return; draft.busy = true; error.value = '';
  try { await api(`/api/admin/reports/${props.report.id}/photos/${photo.id}/review`, { method: 'POST', body: JSON.stringify({ assessment_version: draft.version, verdict: draft.verdict, review_note: draft.note, confirmed_reviewed: draft.confirmed }) }); draft.confirmed = false; notify('Image review recorded. Factual verification remains a separate action.'); emit('refresh'); }
  catch (e) { error.value = (e as Error).message; } finally { draft.busy = false; }
}
</script>
<template>
  <section v-if="photo" class="image-review-panel review-step">
    <h3><ScanEye :size="24" aria-hidden="true" />Private image authenticity review</h3>
    <p>Inspect each photo and corroborate the incident independently. AI scores are advisory.</p>
    <button type="button" class="button secondary" @click="emit('refresh')"><RefreshCw :size="18" aria-hidden="true" />Refresh image assessments</button>
    <div class="image-review-carousel" role="region" aria-label="Incident and resolution photo review">
      <div v-if="reviewPhotos.length > 1" class="image-review-nav">
        <button type="button" class="icon-button" aria-label="Previous photo" :disabled="position === 0" @click="move(-1)"><ChevronLeft :size="20" aria-hidden="true" /></button>
        <span aria-live="polite">Photo {{ position + 1 }} of {{ reviewPhotos.length }}</span>
        <button type="button" class="icon-button" aria-label="Next photo" :disabled="position === reviewPhotos.length - 1" @click="move(1)"><ChevronRight :size="20" aria-hidden="true" /></button>
      </div>
      <Transition :name="direction" mode="out-in">
        <AppForm v-if="photo.authenticity && drafts[photo.id]" :key="photo.id"
          :aria-label="(photo.photo_type === 'resolution' ? 'Resolution' : 'Incident') + ' photo ' + photoNumber(photo) + ' review'"
          class="form-body image-review-form" @submit.prevent="save(photo)">
          <h4>{{ photo.photo_type === 'resolution' ? 'Resolution' : 'Incident' }} photo {{ photoNumber(photo) }}</h4>
          <EvidencePhotos :photos="previewPhotos" :kind="photo.photo_type || 'incident'" :sequence="photoNumber(photo)" preview />
          <p role="status">{{ statuses[photo.authenticity.status] || 'Not assessed' }}</p>
          <p v-if="photo.authenticity.probability != null" class="field-help">AI likelihood: {{ Math.round(photo.authenticity.probability * 100) }}% · {{ photo.authenticity.model }}. Model estimate, not proof.</p>
          <p v-if="photo.authenticity.status === 'queued'" class="field-help">You may review manually now. Saving your decision stops the pending check for this photo.</p>
          <p v-if="photo.authenticity.review" class="field-help">Last decision: {{ photo.authenticity.review.verdict.replaceAll('_', ' ') }} · {{ new Date(photo.authenticity.review.at).toLocaleString('en-PH', { timeZone: 'Asia/Manila' }) }} PHT.</p>
          <label>Image review decision
            <FormSelect v-model="drafts[photo.id]!.verdict" aria-label="Image review decision" required>
              <option value="" disabled>Choose your assessment</option>
              <option value="accepted_evidence">✓ Accept as supporting evidence after review</option>
              <option value="suspected_ai">✕ Suspected AI or manipulated image</option>
              <option value="inconclusive">◷ Inconclusive — further checks needed</option>
            </FormSelect>
          </label>
          <label>Image review notes (optional)
            <FormTextarea v-model="drafts[photo.id]!.note" aria-label="Image review notes" maxlength="1000" rows="3" placeholder="Summarize what you checked." />
          </label>
          <label class="checkbox-label"><FormInput v-model="drafts[photo.id]!.confirmed" type="checkbox" required />I inspected this image and reviewed the available assessment.</label>
          <button type="submit" class="button primary" :disabled="drafts[photo.id]!.busy">{{ drafts[photo.id]!.busy ? 'Saving review…' : 'Save image review' }}</button>
        </AppForm>
      </Transition>
    </div>
  </section>
</template>

<style scoped>
.image-review-panel { display: grid; gap: 18px; margin-block: 24px; }
.image-review-carousel > .image-review-form {
  min-width: 0;
  margin: 0;
  padding: var(--modal-body-padding, 20px);
  border: 1px solid var(--border, #d7e3dc);
  border-radius: 16px;
}
.image-review-panel h3 { display: flex; align-items: center; gap: 10px; }
.image-review-form h4 { margin: 0; }
.image-review-panel p { line-height: 1.7; overflow-wrap: anywhere; }
.image-review-nav { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-block: 12px; font-size: .875rem; }
.image-review-carousel { overflow: clip; }
.image-review-form :deep(.evidence-preview) { margin: 0; max-width: 440px; }
.forward-enter-active, .backward-enter-active { transition: transform .16s ease-out, opacity .16s ease-out; }
.forward-enter-from { transform: translateX(14px); opacity: 0; }
.backward-enter-from { transform: translateX(-14px); opacity: 0; }
@media (prefers-reduced-motion: reduce) { .forward-enter-active, .backward-enter-active { transition: none; } }
</style>
