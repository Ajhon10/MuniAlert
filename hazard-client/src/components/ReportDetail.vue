<script setup lang="ts">
import FormInput from './FormInput.vue';
import AppForm from './AppForm.vue';
import FormSelect from './FormSelect.vue';
import FormTextarea from './FormTextarea.vue';
import { notify, useFeedback } from '../services/feedback';
import { computed, onMounted, onBeforeUnmount, ref, shallowRef, watch, defineAsyncComponent, nextTick, useId } from 'vue';
import { useVisiblePolling } from '../composables/useVisiblePolling';
import { MapPin, Clock3, Users, Building2, ExternalLink, CheckCircle2, TriangleAlert, Pencil, ArrowLeft } from '@lucide/vue';
import { ApiHttpError, api } from '../services/api'; import { type Hazard, type User, type Department, type Status, labels, transitions, relativeTime, active, acceptedStatuses } from '../types';
import HazardIcon from './HazardIcon.vue';
import ConfirmDialog from './ConfirmDialog.vue';
import Modal from './Modal.vue';
import EvidencePhotos from './EvidencePhotos.vue';
import FactCheckPanel from './FactCheckPanel.vue';
import ImageReviewPanel from './ImageReviewPanel.vue';
import ReportProgress from './ReportProgress.vue';
import ReportMapImage from './ReportMapImage.vue';
import MapPhotoReview from './MapPhotoReview.vue';
import ResponderContacts from './ResponderContacts.vue';
import NewsPostPreview from './NewsPostPreview.vue';
import { compressPhoto } from '../services/mediaService';
const HazardMap = defineAsyncComponent(() => import('./HazardMap.vue'));
const props = defineProps<{ initial: Hazard; user: User | null; departments: Department[]; demo: boolean }>(); const emit = defineEmits<{ updated: []; deleted: []; close: [] }>(); const responseFormId = useId();
const pendingAction = ref<'update' | 'delete' | 'confirm' | null>(null); const report = ref(props.initial); const error = ref(''); const message = ref(''); const busy = ref(false); const status = ref<Status>(props.initial.status); const severity = ref(props.initial.severity); const department = ref(props.initial.department.id); const responder = ref(''); const note = ref('');
function reportPoint(value: Hazard) {
  return { latitude: value.verified_latitude ?? value.selected_latitude, longitude: value.verified_longitude ?? value.selected_longitude };
}
const point = ref(reportPoint(props.initial));
const draftBase = shallowRef(props.initial);
const versionOf = (value: Hazard) => value.history?.at(-1)?.id ?? 0;
const responseDirty = computed(() => {
  const base = draftBase.value;
  const originalPoint = reportPoint(base);
  return status.value !== base.status || severity.value !== base.severity || department.value !== base.department.id
    || responder.value !== (base.assigned_responder || '') || !!note.value || !!publicNote.value
    || point.value.latitude !== originalPoint.latitude || point.value.longitude !== originalPoint.longitude;
});
const staleResponse = computed(() => versionOf(report.value) !== versionOf(draftBase.value));
watch(staleResponse, value => {
  if (value && !busy.value && pendingAction.value === 'update') pendingAction.value = null;
});
function syncResponseDraft(value: Hazard) {
  draftBase.value = value;
  status.value = value.status;
  severity.value = value.severity;
  department.value = value.department.id;
  responder.value = value.assigned_responder || '';
  const nextPoint = reportPoint(value);
  if (point.value.latitude !== nextPoint.latitude || point.value.longitude !== nextPoint.longitude) point.value = nextPoint;
}
const admin = computed(() => props.user?.role === 'admin');
const owner = computed(() => !!props.user && props.initial.user_id === props.user.id);
const mayViewPrivate = computed(() => !!props.user && !props.demo && (admin.value || owner.value));
const loading = ref(mayViewPrivate.value);
const privateLoaded = ref(false);
const unavailable = ref(false);
const syncFailed = ref(false);
const latestResponse = computed(() => report.value.history?.at(-1));
const statusOptions = computed(() => [report.value.status, ...transitions[report.value.status]].filter(item => item !== 'verified' || !!report.value.fact_checked_at || report.value.status === 'verified'));
const publicNote = ref('');
const hasProgress = computed(() => !!report.value.fact_checked_at && acceptedStatuses.includes(report.value.status));
const canUpdate = computed(() => admin.value && privateLoaded.value && !props.demo && !['closed', 'rejected'].includes(report.value.status));
const editing = ref(false);
const previewOnly = computed(() => admin.value && hasProgress.value && !editing.value && !(staleResponse.value && responseDirty.value));
const previewAction = ref<HTMLButtonElement>();
const responseSection = ref<HTMLElement>();
const canShareProgress = computed(() => hasProgress.value && acceptedStatuses.includes(status.value));
const responseConfirmation = computed(() => canShareProgress.value
  ? publicNote.value.trim()
    ? 'The new status and community update will be visible on the verified report. The response note will be shared with the reporter.'
    : 'The new status will be visible on the verified report. The response note will be shared with the reporter.'
  : 'The new status and note will be visible to the reporter.');
async function editResponse() {
  editing.value = true;
  await nextTick();
  responseSection.value?.focus();
}
async function showPreview() {
  editing.value = false;
  await nextTick();
  previewAction.value?.focus();
}
async function changeNewsPreference(preference: 'show_reporter_name' | 'news_photos_allowed', event: Event) {
  const checkbox = event.currentTarget as HTMLInputElement;
  if (busy.value) return;
  busy.value = true;
  error.value = '';
  try {
    const result = await api<{ data: Pick<Hazard, 'show_reporter_name' | 'news_photos_allowed' | 'public_reporter_name' | 'news_photo_urls'> }>('/api/reports/' + report.value.id + '/post-preferences', {
      method: 'PATCH', body: JSON.stringify({ [preference]: checkbox.checked }),
    });
    report.value = { ...report.value, ...result.data };
    notify('Community news sharing preferences saved.');
    emit('updated');
  } catch (e) {
    checkbox.checked = !!report.value[preference];
    error.value = (e as Error).message;
  } finally { busy.value = false; }
}
function loseAccess() {
  unavailable.value = true;
  privateLoaded.value = false;
  pendingAction.value = null;
}
function updatePublicStatus(value: Status) {
  if (!privateLoaded.value && report.value.status !== value) report.value = { ...report.value, status: value };
}
function updateMapPhoto(value: { map_photo_id: string | null; map_photo_url: string | null }) {
  privateRequest++;
  report.value = { ...report.value, ...value };
  emit('updated');
}
async function changeMapPhotoPermission() {
  if (busy.value) return;
  busy.value = true; error.value = ''; message.value = '';
  try {
    const permission = await api<{ map_photo_allowed: boolean; map_photo_url: string | null }>(`/api/reports/${report.value.id}/map-photo-permission`, {
      method: 'PATCH', body: JSON.stringify({ allowed: !report.value.map_photo_allowed }),
    });
    report.value = { ...report.value, ...permission };
    message.value = permission.map_photo_allowed ? 'Map photo sharing is allowed after municipal review.' : 'Map photo sharing has been turned off.';
    emit('updated');
  } catch (e) { error.value = (e as Error).message; }
  finally { busy.value = false; }
}
function reviewed(value: Hazard) {
  privateRequest++;
  report.value = value;
  syncResponseDraft(value);
  void showPreview();
  emit('updated');
}
const resolutionFiles = ref<File[]>([]); const processing = ref(false); const uploadInput = ref<HTMLInputElement>();
const resolutionCount = computed(() => report.value.photos.filter(photo => photo.photo_type === 'resolution').length);
const dateTime = (value: string) => new Date(value).toLocaleString('en-PH', { timeZone: 'Asia/Manila' }) + ' PHT';
const gps = computed(() => report.value.gps_latitude != null && report.value.gps_longitude != null ? { latitude: report.value.gps_latitude, longitude: report.value.gps_longitude, accuracy: report.value.gps_accuracy || 0 } : undefined);
useFeedback([error], [message]);
let privateRequest = 0;
onBeforeUnmount(() => { privateRequest++; });
watch(busy, value => { if (value) privateRequest++; }, { flush: 'sync' });
async function loadPrivate(signal?: AbortSignal) {
  if (!mayViewPrivate.value || unavailable.value) return;
  const version = ++privateRequest;
  const isCurrent = () => version === privateRequest && !signal?.aborted;
  try {
    const { data } = await api<{ data: Hazard }>(`/api/reports/${report.value.id}`, { signal });
    if (!isCurrent()) return;
    if (!privateLoaded.value || JSON.stringify(report.value) !== JSON.stringify(data)) {
      if (!privateLoaded.value || !responseDirty.value) syncResponseDraft(data);
      report.value = data;
    }
    privateLoaded.value = true;
    syncFailed.value = false;
  } catch (e) {
    if (isCurrent()) {
      if (e instanceof ApiHttpError && [403, 404].includes(e.status)) loseAccess();
      else if (signal) syncFailed.value = true;
      else error.value = (e as Error).message;
    }
    return false;
  } finally {
    if (isCurrent()) loading.value = false;
  }
}
useVisiblePolling(loadPrivate, () => report.value.assistance_needed ? 5000 : 10000,
  () => mayViewPrivate.value && !unavailable.value && !busy.value);
onMounted(() => { void loadPrivate(); });
async function chooseResolution(event: Event) {
  processing.value = true; error.value = '';
  try {
    const selected = Array.from((event.target as HTMLInputElement).files || []);
    if (selected.length > 3 - resolutionCount.value) throw new Error('A report may have up to three resolution photos.');
    const compressed = []; for (const file of selected) compressed.push(await compressPhoto(file)); resolutionFiles.value = compressed; if (compressed.length) notify('Resolution photos ready. Select Upload resolution photos to save them privately.', 'info');
  } catch (e) { resolutionFiles.value = []; error.value = (e as Error).message; }
  finally { processing.value = false; }
}
async function uploadResolution() {
  if (!resolutionFiles.value.length || busy.value) return;
  busy.value = true; error.value = ''; message.value = '';
  try {
    const data = new FormData(); resolutionFiles.value.forEach(file => data.append('photos[]', file));
    await api(`/api/reports/${report.value.id}/resolution-photos`, { method: 'POST', body: data });
    report.value = (await api<{ data: Hazard }>(`/api/reports/${report.value.id}`)).data;
    resolutionFiles.value = []; if (uploadInput.value) uploadInput.value.value = '';
    message.value = 'Resolution photos saved privately.'; emit('updated');
  } catch (e) { error.value = (e as Error).message; }
  finally { busy.value = false; }
}
async function update() {
  if (busy.value || staleResponse.value) return;
  busy.value = true; error.value = ''; message.value = '';
  try {
    const result = await api<{ data: Hazard }>(`/api/reports/${report.value.id}`, {
      method: 'PATCH',
      body: JSON.stringify({
        response_version: versionOf(draftBase.value),
        status: status.value, severity: severity.value, department_id: department.value, assigned_responder: responder.value || null,
        note: note.value, public_progress_note: canShareProgress.value ? publicNote.value.trim() || null : null,
        verified_latitude: point.value.latitude, verified_longitude: point.value.longitude,
      }),
    });
    report.value = result.data;
    syncResponseDraft(result.data);
    note.value = '';
    publicNote.value = '';
    if (hasProgress.value) void showPreview();
    message.value = 'Response updated. A notification is available to the reporter.';
    pendingAction.value = null;
    emit('updated');
  } catch (e) {
    error.value = (e as Error).message;
    if (e instanceof ApiHttpError && e.status === 409) {
      pendingAction.value = null;
      await loadPrivate();
    }
  } finally { busy.value = false; }
}
async function confirm() { busy.value = true; error.value = ''; try { await api(`/api/reports/${report.value.id}/confirm`, { method: 'POST' }); message.value = 'Thank you. Your confirmation has been recorded.'; pendingAction.value = null; emit('updated'); } catch (e) { error.value = (e as Error).message; } finally { busy.value = false; } }
async function remove() { busy.value = true; error.value = ''; try { await api(`/api/reports/${report.value.id}`, { method: 'DELETE' }); pendingAction.value = null; emit('deleted'); } catch (e) { error.value = (e as Error).message; } finally { busy.value = false; } }
</script>
<template><Modal title="Hazard report" wide @close="emit('close')"><div v-if="loading" class="private-detail-loading" role="status">Loading report details…</div><p v-else-if="unavailable" role="status">This report is no longer available to you.</p><div v-else class="form-body">
  <p v-if="syncFailed" class="field-help" role="status">Showing the last available report status. Retrying automatically.</p>
  <template v-if="previewOnly">
    <NewsPostPreview :report="report">
      <ReportProgress :report="report" :demo="demo" private-view />
    </NewsPostPreview>
  </template>
  <template v-else>
  <button v-if="editing && hasProgress" type="button" class="button secondary" @click="showPreview"><ArrowLeft :size="17" aria-hidden="true" />Back to public preview</button>
  <h3 v-if="editing" ref="responseSection" tabindex="-1">Private report details</h3>
  <div class="detail-title"><div class="category-icon" :class="report.category.id"><HazardIcon :category="report.category.id" :size="25" /></div><div><span class="eyebrow">{{ report.reference_number }}</span><h3>{{ report.title }}</h3></div></div><div class="detail-badges"><span class="status" :class="report.status">{{ labels[report.status] }}</span><span class="severity" :class="report.severity">{{ report.severity }} priority</span></div>
  <section v-if="owner && privateLoaded" class="report-tracking" aria-label="Report tracking">
    <h3>Report tracking</h3>
    <div aria-live="polite" aria-atomic="true">
      <p><strong>{{ labels[report.status] }}</strong><span v-if="report.assigned_responder"> · {{ report.assigned_responder }}</span></p>
      <p v-if="latestResponse">{{ latestResponse.note }}</p>
      <small v-if="latestResponse">Updated {{ dateTime(latestResponse.created_at) }}</small>
    </div>
  </section>
  <ReportProgress v-if="hasProgress" :report="report" :demo="demo" :private-view="privateLoaded" @status="updatePublicStatus" @unavailable="loseAccess" />
  <div v-if="report.assistance_needed" class="assistance-banner"><TriangleAlert :size="24" aria-hidden="true" /><p v-if="admin"><strong>Immediate assistance requested by the reporter.</strong> Review promptly and coordinate with responders.</p><p v-else><strong>Immediate assistance requested by the reporter.</strong> For immediate danger, call emergency services. An app report does not dispatch a crew.</p></div><ResponderContacts v-if="admin && privateLoaded && !demo" :report="report" /><p class="description">{{ report.description }}</p><div v-if="privateLoaded" class="notice neutral">Private report ? Evidence, exact location and response notes are shared only with the reporter and authorized municipal administrators.</div><dl v-if="privateLoaded" class="incident-facts"><div><dt>Incident time</dt><dd>{{ report.occurred_at ? dateTime(report.occurred_at) : 'Not supplied; submission time is recorded separately' }}</dd></div><div><dt>Injuries observed</dt><dd>{{ report.injuries === 'yes' ? 'Injuries reported ? contact emergency services' : report.injuries === 'no' ? 'None observed by reporter' : 'Not sure' }}</dd></div><div><dt>People affected</dt><dd>{{ report.people_affected != null ? `${report.people_affected.toLocaleString()} (reporter estimate)` : 'Unknown' }}</dd></div></dl><EvidencePhotos v-if="privateLoaded && !report.photos.some(photo => photo.authenticity)" :photos="report.photos" kind="incident" /><EvidencePhotos v-if="privateLoaded && !report.photos.some(photo => photo.authenticity)" :photos="report.photos" kind="resolution" />
  <section v-if="!privateLoaded && report.map_photo_url" class="published-map-photo"><h3>Incident photo</h3><ReportMapImage :report="report" /></section><div class="detail-facts"><p><MapPin :size="17" /><span>{{ report.address }}<small>Barangay {{ report.barangay }}</small></span></p><p><Clock3 :size="17" /><span>{{ relativeTime(report.created_at) }}<small>{{ dateTime(report.created_at) }}</small></span></p><p><Building2 :size="17" /><span>{{ report.department.name }}</span></p><p><Users :size="17" /><span>{{ report.confirmations_count }} community confirmations</span></p></div><p v-if="report.approximate_location" class="notice neutral">The public map shows an approximate area. Exact incident coordinates and evidence are private. Use emergency services for immediate help.</p><a v-else class="text-button inline-link" target="_blank" rel="noreferrer" :href="`https://www.google.com/maps/dir/?api=1&destination=${point.latitude},${point.longitude}`"><ExternalLink :size="15" />Get directions to the reported location</a>
  <section v-if="privateLoaded && user?.id === report.user_id && report.status !== 'rejected' && report.photos.some(photo => photo.photo_type !== 'resolution')" class="map-photo-permission">
    <h3>Community map photo permission</h3>
    <p class="field-help">{{ report.map_photo_allowed ? 'The municipality can publish a reviewed thumbnail for this report.' : 'You can allow the municipality to publish a reviewed thumbnail for this report.' }}</p>
    <button type="button" class="button secondary small" :disabled="busy" @click="changeMapPhotoPermission">{{ report.map_photo_allowed ? 'Withdraw map photo permission' : 'Allow a community map photo' }}</button>
  </section>
  <ImageReviewPanel v-if="admin && privateLoaded && !demo" :report="report" @refresh="loadPrivate()" />
  <section v-if="privateLoaded && user?.id === report.user_id && report.status !== 'rejected'" class="map-photo-permission">
    <h3>Community news sharing</h3>
    <p class="field-help">Your display name and reviewed photos are private unless you allow sharing here.</p>
    <label class="checkbox-label"><FormInput type="checkbox" :checked="!!report.show_reporter_name" :disabled="busy" @change="changeNewsPreference('show_reporter_name', $event)" />Show my display name in community news.</label>
    <label class="checkbox-label"><FormInput type="checkbox" :checked="!!report.news_photos_allowed" :disabled="busy" @change="changeNewsPreference('news_photos_allowed', $event)" />Allow reviewed incident photos in community news.</label>
  </section>
  <MapPhotoReview v-if="admin && privateLoaded && !demo && hasProgress" :report="report" @updated="updateMapPhoto" />
  <section v-if="report.location_source" class="location-evidence"><h3>Location evidence</h3><div v-if="report.location_review_required" class="notice emergency"><TriangleAlert :size="20" /><p><strong>Location needs review</strong>A large GPS difference or low accuracy needs verification. It does not mean the report is invalid.</p></div><dl><div><dt>Selected hazard location</dt><dd>{{ report.selected_latitude.toFixed(6) }}, {{ report.selected_longitude.toFixed(6) }}</dd></div><div><dt>Phone GPS</dt><dd>{{ gps ? `${gps.latitude.toFixed(6)}, ${gps.longitude.toFixed(6)}` : 'Not provided — manually pinned' }}</dd></div><div><dt>Difference</dt><dd>{{ report.location_difference_meters != null ? `${report.location_difference_meters.toLocaleString()} meters` : 'Not available' }}</dd></div><div><dt>GPS accuracy / source</dt><dd>{{ gps ? `±${Math.round(gps.accuracy)} m · ` : '' }}{{ report.location_source.replace('_', ' ') }}</dd></div><div><dt>Verified location</dt><dd>{{ report.verified_latitude != null ? `${report.verified_latitude.toFixed(6)}, ${report.verified_longitude?.toFixed(6)}` : 'Awaiting municipal verification' }}</dd></div></dl></section>
  <section v-if="report.history" class="timeline"><h3>Report timeline</h3><div v-for="item in report.history" :key="item.id" class="timeline-item"><CheckCircle2 :size="17" /><div><strong>{{ labels[item.status] }}</strong><p>{{ item.note }}</p><small>{{ dateTime(item.created_at) }}</small></div></div></section>
  <p v-if="!user" class="notice neutral">Sign in to confirm a hazard. Reporters can also view their report history.</p>
  <section v-if="admin && privateLoaded && !demo && ['assigned', 'responding', 'resolved'].includes(report.status) && resolutionCount < 3" class="resolution-upload"><h3>Add resolution photos</h3><p class="field-help">Up to 3 resolution photos, separate from incident evidence. Avoid faces and personal details. Photos remain private.</p><label>Resolution evidence<FormInput ref="uploadInput" type="file" accept="image/jpeg,image/png,image/webp" multiple :disabled="processing || busy" @change="chooseResolution" /></label><p v-if="processing" role="status">Preparing photos?</p><button type="button" class="button secondary" :disabled="!resolutionFiles.length || busy || processing" @click="uploadResolution">{{ busy ? 'Uploading?' : 'Upload resolution photos' }}</button></section>
  <AppForm v-if="canUpdate || (admin && staleResponse)" :id="responseFormId" class="admin-form" @submit.prevent="!staleResponse && (pendingAction = 'update')"><h3>Municipal response</h3>
    <div v-if="staleResponse" class="notice neutral" role="status">
      <p>Another administrator updated this report. Load the latest response before saving. Your notes will be kept.</p>
      <button type="button" class="button secondary" @click="syncResponseDraft(report)">Load latest response</button>
    </div><p v-if="report.reporter" class="field-help">Reported by {{ report.reporter.name }} · {{ report.reporter.email }}</p><div class="response-location"><strong>Verify the hazard location</strong><p class="field-help">Tap the map or drag the green pin. The blue dot shows the original GPS.</p><div class="picker-map"><HazardMap style-selector :pin="point" :gps="gps" editable @pick="point = $event" /></div></div><div class="form-grid"><label>Status<FormSelect v-model="status" name="status"><option v-for="item in statusOptions" :key="item" :value="item">{{ labels[item] }}</option></FormSelect></label><label>Priority<FormSelect v-model="severity" name="severity"><option v-for="item in ['low', 'moderate', 'high', 'critical']" :key="item">{{ item }}</option></FormSelect></label></div><label>Department<FormSelect v-model="department" required name="department"><option v-for="item in departments" :key="item.id" :value="item.id">{{ item.name }}</option></FormSelect></label><label>Assigned responder or team<FormInput v-model="responder" :required="status === 'assigned'" minlength="2" maxlength="100" placeholder="e.g. Engineering response team 1" name="responder" /></label><label>Response update<FormTextarea v-model="note" rows="3" required minlength="5" maxlength="1000" placeholder="This update will be visible to the reporter." name="note"></FormTextarea></label>
    <label v-if="canShareProgress">Community update (optional)
      <FormTextarea v-model="publicNote" name="public_progress_note" aria-label="Community update (optional)" rows="3" maxlength="500" placeholder="For example, where the work stands or when the next update is expected." />
      <span class="field-help">Visible on the verified report. Leave out names, contact details, exact addresses and private information.</span>
    </label>
  </AppForm>

  <template v-if="admin && privateLoaded && !demo"><FactCheckPanel :report="report" :point="point" @verified="reviewed" /></template>

</template>
</div><template #footer><div v-if="!unavailable" class="modal-actions">
  <button v-if="previewOnly && privateLoaded" ref="previewAction" type="button" class="button secondary" @click="editResponse">
    <Pencil :size="17" aria-hidden="true" />{{ canUpdate ? 'Edit report' : 'View private details' }}
  </button>
  <template v-else-if="!previewOnly"><button v-if="user && !admin && !!report.fact_checked_at && acceptedStatuses.includes(report.status) && active(report.status) && report.user_id !== user.id && !demo" class="button secondary" :disabled="busy || !!message" @click="pendingAction = 'confirm'"><CheckCircle2 :size="17" />I can confirm this hazard</button><button v-if="user && user.id === report.user_id && ['submitted', 'under_verification'].includes(report.status) && !demo" class="button danger" :disabled="busy" @click="pendingAction = 'delete'">Delete unverified report</button><button v-if="!loading && canUpdate" type="submit" :form="responseFormId" class="button primary" :disabled="busy || processing || staleResponse">{{ busy ? 'Saving…' : 'Save response update' }}</button></template></div></template></Modal><ConfirmDialog v-if="pendingAction" :title="pendingAction === 'delete' ? 'Delete this report?' : pendingAction === 'update' ? 'Save municipal response?' : 'Confirm this hazard?'" :message="pendingAction === 'delete' ? 'The report will be removed from public listings. This action cannot be undone by you.' : pendingAction === 'update' ? responseConfirmation : 'Your confirmation will be recorded for municipal review.'" :danger="pendingAction === 'delete'" :busy="busy" :error="error" :confirm-label="pendingAction === 'delete' ? 'Delete report' : pendingAction === 'update' ? 'Save response' : 'Confirm hazard'" @close="pendingAction = null" @confirm="pendingAction === 'delete' ? remove() : pendingAction === 'update' ? update() : confirm()" /></template>

<style scoped>
.published-map-photo :deep(.report-map-image) { margin-block: 8px; max-width: 480px; }
.map-photo-permission { display: grid; gap: 8px; justify-items: start; }
.report-tracking { display: grid; gap: 6px; padding: 14px 16px; border: 1px solid var(--border); border-radius: 12px; background: #f4faf6; }
.report-tracking p + p { margin-top: 5px; white-space: pre-wrap; overflow-wrap: anywhere; }
.report-tracking small { display: block; margin-top: 5px; color: var(--text-muted); }
</style>
