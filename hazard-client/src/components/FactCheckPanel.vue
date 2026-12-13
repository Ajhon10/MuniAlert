<script setup lang="ts">
import AppForm from './AppForm.vue';
import FormSelect from './FormSelect.vue';
import FormTextarea from './FormTextarea.vue';
import FormInput from './FormInput.vue';
import { computed, ref, useId, watch } from 'vue';
import { BadgeCheck, ClipboardCheck } from '@lucide/vue';
import { api } from '../services/api';
import { notify, useFeedback } from '../services/feedback';
import type { Hazard, Point } from '../types';
import ConfirmDialog from './ConfirmDialog.vue';
const props = defineProps<{ report: Hazard; point: Point }>();
const emit = defineEmits<{ verified: [report: Hazard] }>();
const pendingImages = computed(() => props.report.photos.filter(photo => photo.photo_type !== 'resolution' && photo.authenticity?.required
  && (photo.authenticity.review?.verdict !== 'accepted_evidence' || photo.authenticity.review.version !== photo.authenticity.version)));
const flaggedImages = computed(() => pendingImages.value.some(photo => {
  const review = photo.authenticity?.review;
  return review && review.verdict !== 'accepted_evidence';
}));
const canDecide = computed(() => !!props.report.field_check || !!props.report.urgent_review_available || ['verified', 'assigned', 'responding', 'resolved', 'closed'].includes(props.report.status));
const urgentDecision = computed(() => !props.report.field_check && !!props.report.urgent_review_available && ['submitted', 'under_verification'].includes(props.report.status));
const urgentReason = ref('');
const noteHelpId = useId();
const method = ref(''); const note = ref(''); const confirmed = ref(false); const pending = ref(false); const busy = ref(false); const error = ref('');
const confirmedImages = ref(false);
const imageVersions = computed(() => pendingImages.value.map(photo => ({ photo_id: photo.id, assessment_version: photo.authenticity!.version })));
watch(() => JSON.stringify(imageVersions.value), () => { confirmedImages.value = false; });
const imageReviews = ref<typeof imageVersions.value>([]);
const methods: Record<string, string> = { barangay_field_check: 'Confirmed barangay field check', site_visit: 'On-site inspection', responder_confirmation: 'Confirmation from a municipal responder', official_record: 'Official incident record', cross_checked_evidence: 'Cross-checked photos, location and independent information' };
useFeedback([error]);
function confirmVerification() {
  if (flaggedImages.value || (pendingImages.value.length && !confirmedImages.value)) return;
  imageReviews.value = imageVersions.value;
  error.value = '';
  pending.value = true;
}
async function verify() {
  if (busy.value) return;
  busy.value = true; error.value = '';
  try {
    const result = await api<{ data: Hazard }>(`/api/admin/reports/${props.report.id}/verify`, {
      method: 'POST',
      body: JSON.stringify({
        ...(urgentDecision.value ? { urgent_review_reason: urgentReason.value } : {}),
        confirmed_happened: confirmed.value, method: method.value, verification_note: note.value,
        verified_latitude: props.point.latitude, verified_longitude: props.point.longitude,
        ...(imageReviews.value.length ? { confirmed_all_images: true, image_reviews: imageReviews.value } : {}),
      }),
    });
    pending.value = false; emit('verified', result.data); notify('Incident verified. You can now assign an emergency responder.', 'success');
  } catch (e) { error.value = (e as Error).message; } finally { busy.value = false; }
}
</script>
<template>
  <section class="fact-check-panel review-step">
    <template v-if="report.fact_checked_at">
      <h3><BadgeCheck :size="22" aria-hidden="true" />Incident fact-checked and accepted</h3>
      <p class="field-help">Accepted {{ new Date(report.fact_checked_at).toLocaleString('en-PH', { timeZone: 'Asia/Manila' }) }} PHT. Publishing a news post is a separate step.</p>
      <details v-if="report.fact_check_method"><summary>View internal verification record</summary><p><strong>{{ methods[report.fact_check_method] || report.fact_check_method }}</strong></p><p class="private-verification-note">{{ report.fact_check_note }}</p></details>
    </template>
    <template v-else-if="report.status !== 'rejected' && canDecide">
      <h3><ClipboardCheck :size="22" aria-hidden="true" />Fact-check incident</h3>
      <p class="field-help">Check the original evidence and location details. Record how you established that the incident actually happened. The system records your review; a photo or location alone does not establish a fact.</p>
      <p v-if="urgentDecision" class="notice neutral">Urgent municipal review. Check independent information and record why this decision must be made before the barangay field check. Photo screening is one piece of evidence.</p>
      <AppForm class="form-body" @submit.prevent="confirmVerification">
        <label v-if="urgentDecision">Reason for deciding before the barangay field check<FormTextarea v-model="urgentReason" name="urgent_review_reason" rows="3" required minlength="15" maxlength="1000" /></label>
        <label>Verification method<FormSelect v-model="method" aria-label="Verification method" required name="method"><option value="" disabled>Choose how the incident was checked</option><option v-for="(label, value) in methods" v-show="value !== 'barangay_field_check' || report.field_check?.result === 'confirmed'" :key="value" :value="value" :disabled="value === 'barangay_field_check' && report.field_check?.result !== 'confirmed'">{{ label }}</option></FormSelect></label>
        <label>Internal verification notes<FormTextarea v-model="note" aria-label="Internal verification notes" :aria-describedby="noteHelpId" rows="3" minlength="15" maxlength="1000" required placeholder="Summarize the checks and supporting information." name="note"></FormTextarea><span :id="noteHelpId" class="field-help">Visible to authorized administrators. Keep personal information to the minimum needed.</span></label>
        <label class="checkbox-label"><FormInput v-model="confirmed" type="checkbox" required name="confirmed" />I verified that this incident actually happened.</label>
        <p v-if="flaggedImages" class="field-help">Resolve any suspected or inconclusive photo decisions individually before accepting this incident.</p>
        <label v-else-if="pendingImages.length" class="checkbox-label"><FormInput v-model="confirmedImages" type="checkbox" required />I inspected the incident photos and available assessments. I accept all remaining incident photos as supporting evidence.</label>
        <button class="button primary" type="submit" :disabled="busy || flaggedImages || (!!pendingImages.length && !confirmedImages)">{{ pendingImages.length ? 'Verify photos and incident' : 'Verify and accept incident' }}</button>
      </AppForm>
    </template>
    <p v-else-if="report.status !== 'rejected'" class="field-help">Wait for the barangay field check before verifying this report.</p>
    <p v-else class="field-help">Rejected reports cannot be accepted or published through this workflow.</p>

    <ConfirmDialog v-if="pending" title="Accept this verified incident?" :message="imageReviews.length ? 'Your photo decisions and incident fact-check will be recorded together. The accepted hazard becomes visible in community alerts. A news post still needs separate publication.' : 'Your fact-check will be recorded. The accepted hazard becomes visible in community alerts, and the reporter earns category progress. A news post still needs separate publication.'" confirm-label="Accept incident" :busy="busy" :error="error" @close="pending = false" @confirm="verify" />
  </section>
</template>
