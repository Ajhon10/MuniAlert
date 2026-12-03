<script setup lang="ts">
import AppForm from './AppForm.vue';
import FormInput from './FormInput.vue';
import FormSelect from './FormSelect.vue';
import FormTextarea from './FormTextarea.vue';
import ReportFieldError from './ReportFieldError.vue';
import { notify, useFeedback } from '../services/feedback';
import { computed, nextTick, onBeforeUnmount, ref, watch, defineAsyncComponent, useId } from 'vue';
import { Camera, Crosshair, MapPin, Check, Send, X, TriangleAlert, Move } from '@lucide/vue';
import { api, ApiValidationError, native } from '../services/api'; import { capturePhoto, compressPhoto, currentLocation } from '../services/mediaService';
import type { Category, Department, Hazard, GPS, Point, Severity } from '../types';
import HazardIcon from './HazardIcon.vue';
import municipality from '../config/municipality.json';
import ConfirmDialog from './ConfirmDialog.vue';
import Modal from './Modal.vue';
import { municipalSettings } from '../services/municipalSettings';
const HazardMap = defineAsyncComponent(() => import('./HazardMap.vue'));
const props = defineProps<{ categories: Category[]; departments?: Department[]; demo: boolean; assistanceNeeded?: boolean }>(); const emit = defineEmits<{ created: [report?: Hazard]; close: [] }>(); const formId = useId();
const category = ref('');
watch(() => props.categories, items => { if (!items.some(item => item.id === category.value)) category.value = ''; }, { immediate: true }); const files = ref<File[]>([]); const previews = ref<string[]>([]); const fileInput = ref<InstanceType<typeof FormInput>>();
const gps = ref<GPS>(); const point = ref<Point>(); const showMap = ref(false); const adjusting = ref(false); const confirmed = ref(false); const locating = ref(false);
const mapView = ref<InstanceType<typeof HazardMap>>();
const title = ref(''); const description = ref(''); const barangay = ref(''); const address = ref(''); const severity = ref<Severity>(props.assistanceNeeded ? 'critical' : 'moderate');
const busy = ref(false); const processing = ref(false); const error = ref(''); const locationError = ref('');
const nearby = ref<{ id: string; reference_number: string; title: string }[]>([]); const checked = ref(false); const forceNew = ref(false);
const outsideBasista = computed(() => point.value && (point.value.longitude < municipality.bounds[0]! || point.value.longitude > municipality.bounds[2]! || point.value.latitude < municipality.bounds[1]! || point.value.latitude > municipality.bounds[3]!));
const selectedCategory = computed(() => props.categories.find(item => item.id === category.value));
const showIncidentDetails = computed(() => selectedCategory.value && (props.assistanceNeeded || selectedCategory.value.incident_details));
const occurredAt = ref(''); const injuries = ref<'unknown' | 'yes' | 'no'>('unknown'); const peopleAffected = ref<number | ''>('');
const allowMapPhoto = ref(false);
const showReporterName = ref(false);
const allowNewsPhotos = ref(false);
const phone = computed(() => municipalSettings.value.hotlines[0]?.number || import.meta.env.VITE_EMERGENCY_PHONE); const pendingSubmit = ref(false);
const source = computed(() => !gps.value ? 'manual' : point.value && Math.abs(point.value.latitude - gps.value.latitude) < 0.000001 && Math.abs(point.value.longitude - gps.value.longitude) < 0.000001 ? 'gps' : 'gps_adjusted');
watch(point, () => { confirmed.value = false; coverageError.value = ''; clearError('location'); });
watch([point, category], () => { checked.value = false; nearby.value = []; forceNew.value = false; });
watch(showIncidentDetails, visible => {
  if (visible) return;
  occurredAt.value = '';
  injuries.value = 'unknown';
  peopleAffected.value = '';
});
watch(files, value => { previews.value.forEach(URL.revokeObjectURL); previews.value = value.map(URL.createObjectURL); });
onBeforeUnmount(() => previews.value.forEach(URL.revokeObjectURL));
useFeedback([error, locationError], []);
const attempted = ref(false);
const fieldErrors = ref<Record<string, string>>({});
const coverageError = ref('');
const pinError = computed(() => outsideBasista.value
  ? 'The hazard pin is outside the 13 barangays served by Basista Municipal Hall. Move the pin to the actual incident location within Basista to submit.'
  : coverageError.value);
const requiredErrors = computed<Record<string, string>>(() => ({
  category_id: category.value ? '' : 'Choose the type of hazard.',
  photos: files.value.length ? '' : 'Add at least one safe incident photo.',
  location: !point.value ? 'Choose the hazard pin on the map or use your current location.'
    : !confirmed.value ? 'Check the hazard pin and confirm its location before sending.' : '',
  barangay: barangay.value ? '' : 'Choose the barangay.',
  address: address.value.trim() ? '' : 'Enter a street or landmark.',
  title: title.value.trim() ? '' : 'Enter a report title.',
  description: description.value.trim() ? '' : 'Describe the hazard.',
}));
const fieldOrder = ['category_id', 'photos', 'location', 'barangay', 'address', 'occurred_at', 'injuries', 'people_affected', 'title', 'description', 'severity'];
function clearError(field: string) { delete fieldErrors.value[field]; }
function fieldId(field: string) { return `${formId}-${field}`; }
function fieldError(field: string) {
  return (field === 'location' && pinError.value) || fieldErrors.value[field] || (attempted.value ? requiredErrors.value[field] : undefined);
}
function errorId(field: string) { return fieldError(field) ? `${fieldId(field)}-error` : undefined; }
function describedBy(field: string, help?: string) { return [help, errorId(field)].filter(Boolean).join(' ') || undefined; }
async function focusError() {
  const first = fieldOrder.find(field => fieldError(field));
  if (!first) return false;
  await nextTick();
  document.getElementById(fieldId(first))?.focus();
  return true;
}
async function handleFailure(failure: unknown) {
  if (failure instanceof ApiValidationError) {
    for (const [name, messages] of Object.entries(failure.fields)) {
      const field = name.startsWith('photos.') ? 'photos'
        : ['latitude', 'longitude', 'selected_latitude', 'selected_longitude', 'location_confirmed', 'location_source', 'gps_latitude', 'gps_longitude', 'gps_accuracy'].includes(name) ? 'location' : name;
      if (!fieldOrder.includes(field) || !messages[0]) continue;
      if (['latitude', 'longitude', 'selected_latitude', 'selected_longitude'].includes(name) && point.value) {
        coverageError.value = messages[0];
        confirmed.value = false;
      } else fieldErrors.value[field] = messages[0];
    }
    if (await focusError()) return;
  }
  error.value = (failure as Error).message;
}
watch(category, () => {
  clearError('category_id');
  for (const field of ['occurred_at', 'injuries', 'people_affected']) clearError(field);
});
watch(files, () => clearError('photos'));
function pick(p: Point) { point.value = p; }
async function locate() {
  locating.value = true;
  locationError.value = '';
  try {
    gps.value = await currentLocation();
    pick({ latitude: gps.value.latitude, longitude: gps.value.longitude });
    showMap.value = true;
    adjusting.value = false;
    if (!outsideBasista.value) notify('Current location found. Check the pin and confirm the hazard location.', 'info');
  } catch (e) {
    locationError.value = (e as Error).message;
  } finally {
    locating.value = false;
  }
}
function manual() { showMap.value = true; adjusting.value = true; confirmed.value = false; if (pinError.value) mapView.value?.fitServiceArea(); }
function confirmLocation() {
  if (!point.value || pinError.value) return;
  confirmed.value = true;
  adjusting.value = false;
  clearError('location');
  notify('Hazard location confirmed.');
}
async function addFiles(event: Event) { processing.value = true; error.value = ''; try { const selected = Array.from((event.target as HTMLInputElement).files || []).slice(0, 3 - files.value.length); const compressed = []; for (const file of selected) compressed.push(await compressPhoto(file)); files.value = [...files.value, ...compressed]; if (compressed.length) notify(`${compressed.length} photo(s) added and resized.`); } catch (e) { error.value = (e as Error).message; } finally { processing.value = false; (event.target as HTMLInputElement).value = ''; } }
async function camera() { if (!native) return fileInput.value?.click(); processing.value = true; error.value = ''; try { files.value = [...files.value, await capturePhoto()].slice(0, 3); notify('Photo added and resized.'); } catch (e) { error.value = (e as Error).message; } finally { processing.value = false; } }
async function submit() {
  if (busy.value || processing.value) return;
  error.value = '';
  fieldErrors.value = {};
  attempted.value = true;
  if (await focusError() || !point.value) return;
  if (props.demo) { error.value = 'This is a read-only preview. Exit preview and sign in to send a real report.'; return; }
  const selectedPoint = point.value;
  const selectedType = category.value;
  busy.value = true;
  try {
    if (!checked.value) {
      const matches = await api<typeof nearby.value>('/api/reports/nearby', { method: 'POST', body: JSON.stringify({ category: selectedType, ...selectedPoint }) });
      if (point.value !== selectedPoint || category.value !== selectedType || !confirmed.value) return;
      nearby.value = matches;
      checked.value = true;
      if (matches.length) { notify('Similar hazards found. Review them before sending a separate report.', 'info'); return; }
    }
    if (nearby.value.length && !forceNew.value) { error.value = 'Review the nearby hazards or choose to submit a separate report.'; return; }
    pendingSubmit.value = true;
  } catch (e) {
    if (point.value === selectedPoint && category.value === selectedType) await handleFailure(e);
  } finally { busy.value = false; }
}
async function send() {
  if (!pendingSubmit.value || busy.value) return;
  busy.value = true; error.value = '';
  try {
    const data = new FormData(); const values = { assistance_needed: props.assistanceNeeded ? '1' : '0', map_photo_allowed: allowMapPhoto.value ? '1' : '0', show_reporter_name: showReporterName.value ? '1' : '0', news_photos_allowed: allowNewsPhotos.value ? '1' : '0', category_id: category.value, title: title.value, description: description.value, address: address.value, barangay: barangay.value, severity: severity.value, ...(point.value ? { selected_latitude: point.value.latitude, selected_longitude: point.value.longitude } : {}), location_source: source.value, location_confirmed: confirmed.value ? '1' : '0', ...(gps.value ? { gps_latitude: gps.value.latitude, gps_longitude: gps.value.longitude, gps_accuracy: gps.value.accuracy } : {}) };
    if (showIncidentDetails.value) {
      if (occurredAt.value) data.set('occurred_at', new Date(occurredAt.value).toISOString());
      data.set('injuries', injuries.value);
      if (peopleAffected.value !== '') data.set('people_affected', String(peopleAffected.value));
    }
    Object.entries(values).forEach(([key, value]) => data.set(key, String(value))); files.value.forEach(file => data.append('photos[]', file));
    const result = await api<{ data: Hazard }>('/api/reports', { method: 'POST', body: data }); pendingSubmit.value = false; emit('created', result.data);
  } catch (e) { pendingSubmit.value = false; await nextTick(); await handleFailure(e); } finally { busy.value = false; }
}
async function confirmDuplicate(id: string) { busy.value = true; error.value = ''; try { await api(`/api/reports/${id}/confirm`, { method: 'POST' }); emit('created'); } catch (e) { error.value = (e as Error).message; } finally { busy.value = false; } }
</script>
<template><Modal title="Report a hazard" wide @close="emit('close')"><AppForm :id="formId" class="form-body report-form" @submit.prevent="submit">
  <div class="notice emergency"><TriangleAlert :size="22" /><p><strong>Is someone in immediate danger?</strong> Contact emergency services first. An online report is reviewed by staff and does not guarantee immediate dispatch.<a v-if="phone" :href="`tel:${phone}`">Call emergency services</a></p></div>
  <p v-if="assistanceNeeded" class="assistance-banner">Your request for immediate assistance will be highlighted to municipal staff. Continue seeking direct emergency help if possible.</p><div v-if="demo" class="notice neutral">Preview mode · Explore the form. Reports will not be sent.</div>
  <div class="notice neutral privacy-notice"><p><strong>Your evidence stays private.</strong> Original descriptions, exact locations and photos are available to you and authorized municipal administrators. You choose whether community news can show your display name or reviewed incident photos. Contact information stays private.</p></div>
  <fieldset :id="fieldId('category_id')" tabindex="-1" :aria-describedby="errorId('category_id')">
    <legend><span class="step">1</span> What happened?</legend>
    <p class="filipino-help" lang="fil">Piliin ang uri ng insidente o panganib.</p>
    <ReportFieldError :id="errorId('category_id')" :message="fieldError('category_id')" />
    <div class="category-grid"><button v-for="item in categories" :key="item.id" type="button" class="category-choice" :class="{ chosen: category === item.id }" :aria-pressed="category === item.id" @click="category = item.id"><HazardIcon :category="item.id" /><span>{{ item.name }}</span></button></div>
  </fieldset>
  <p v-if="selectedCategory" class="notice neutral report-routing" role="status">Responsible office: <strong>{{ departments?.find(d => d.id === selectedCategory?.department_id)?.name || 'Municipal response team' }}</strong>. Municipal staff manage routing for this hazard type.</p>
  <fieldset :id="fieldId('photos')" tabindex="-1" :aria-describedby="errorId('photos')">
    <legend><span class="step">2</span> Add a photo</legend>
    <p class="field-help">Stay at a safe distance. Up to 3 photos, automatically compressed below 1 MB each. Avoid faces, injuries and personal documents. Do not delay calling for help to take photos.</p>
    <ReportFieldError :id="errorId('photos')" :message="fieldError('photos')" />
    <div class="photo-row">
      <div v-for="(url, index) in previews" :key="url" class="photo-preview"><img :src="url" :alt="`Hazard photo ${index + 1}`"><button type="button" :aria-label="`Remove photo ${index + 1}`" @click="files = files.filter((_, i) => i !== index); notify('Photo removed from this draft.', 'info')"><X :size="14" /></button><small>{{ Math.round(files[index]!.size / 1024) }} KB</small></div>
      <button v-if="files.length < 3" type="button" class="photo-upload" :disabled="processing" @click="camera"><Camera :size="27" /><strong>{{ processing ? 'Compressing…' : 'Take or add photo' }}</strong></button>
      <FormInput ref="fileInput" class="visually-hidden" aria-label="Add hazard photos" type="file" accept="image/jpeg,image/png,image/webp" capture="environment" multiple @change="addFiles" />
    </div>
    <label v-if="files.length" class="checkbox-label"><FormInput v-model="allowMapPhoto" type="checkbox" name="map_photo_allowed" />Allow the municipality to share a reviewed thumbnail on the community map.</label>
    <label v-if="files.length" class="checkbox-label"><FormInput v-model="allowNewsPhotos" type="checkbox" name="news_photos_allowed" />Allow reviewed incident photos in community news.</label>
    <label class="checkbox-label"><FormInput v-model="showReporterName" type="checkbox" name="show_reporter_name" />Show my display name in community news.</label>
  </fieldset>
  <fieldset :id="fieldId('location')" tabindex="-1" :aria-describedby="errorId('location')">
    <legend><span class="step">3</span> Where is the hazard?</legend>
    <p class="filipino-help" lang="fil">Ilagay ang lokasyon ng insidente. Suriin ang pin bago kumpirmahin.</p>
    <div class="location-options"><button type="button" class="location-choice" :disabled="locating" @click="locate"><Crosshair :size="23" /><strong>{{ locating ? 'Finding location…' : 'Use current location' }}</strong><small>Use your phone’s GPS</small></button><button type="button" class="location-choice" @click="manual"><MapPin :size="23" /><strong>Choose location on map</strong><small>Place the pin yourself</small></button></div>
    <ReportFieldError :id="errorId('location')" :message="fieldError('location')" role="status" />
    <template v-if="showMap">
      <div class="location-heading"><span v-if="gps">GPS accuracy: <strong>±{{ Math.round(gps.accuracy) }} m</strong></span><span v-else>Manual location</span><span class="source-tag">{{ source.replace('_', ' ') }}</span></div>
      <p v-if="gps && gps.accuracy > 100" class="notice emergency">GPS accuracy is low. Please check and adjust the hazard pin.</p>
      <p class="field-help">{{ adjusting ? 'Tap the map or drag the green pin to the hazard. The blue dot is your original GPS.' : 'Is the green pin at the hazard? Confirm it below, or adjust the pin.' }}</p>
      <div class="picker-map"><HazardMap ref="mapView" style-selector :pin="point" :gps="gps" :editable="adjusting" @pick="pick" /></div>
      <div class="location-actions">
        <button type="button" class="button secondary" @click="manual"><Move :size="16" />{{ pinError ? 'Return map to Basista' : 'Adjust pin' }}</button>
        <button type="button" class="button green" :disabled="!point || !!pinError" @click="confirmLocation"><Check :size="17" />{{ confirmed ? 'Location confirmed' : 'Confirm location' }}</button>
      </div>
    </template>
    <div class="form-grid">
      <label>Barangay
        <FormSelect :id="fieldId('barangay')" v-model="barangay" required aria-label="Barangay" :aria-invalid="!!fieldError('barangay') || undefined" :aria-describedby="describedBy('barangay', fieldId('coverage'))" name="barangay" @change="clearError('barangay')">
          <option value="" disabled>Choose a Basista barangay</option><option v-for="name in municipality.barangays" :key="name" :value="name">{{ name }}</option>
        </FormSelect>
        <small :id="fieldId('coverage')">Basista Municipal Hall covers these 13 barangays.</small>
        <ReportFieldError :id="errorId('barangay')" :message="fieldError('barangay')" />
      </label>
      <label>Street or landmark
        <FormInput :id="fieldId('address')" v-model="address" required minlength="3" maxlength="200" aria-label="Street or landmark" :aria-invalid="!!fieldError('address') || undefined" :aria-describedby="errorId('address')" placeholder="Help responders find the location" name="address" @input="clearError('address')" />
        <ReportFieldError :id="errorId('address')" :message="fieldError('address')" />
      </label>
    </div>
  </fieldset>
  <fieldset>
    <legend><span class="step">4</span> A few details</legend>
    <p class="filipino-help" lang="fil">Ilarawan ang nakita. Huwag ilagay ang pangalan o personal na detalye ng biktima.</p>
    <div v-if="showIncidentDetails" class="form-grid">
      <label>When did it happen? (optional)
        <FormInput :id="fieldId('occurred_at')" v-model="occurredAt" type="datetime-local" name="occurred_at" aria-label="When did it happen? (optional)" :aria-invalid="!!fieldError('occurred_at') || undefined" :aria-describedby="describedBy('occurred_at', fieldId('time-help'))" @input="clearError('occurred_at')" />
        <span :id="fieldId('time-help')" class="field-help">Use your phone’s local time. Leave blank if unknown.</span>
        <ReportFieldError :id="errorId('occurred_at')" :message="fieldError('occurred_at')" />
      </label>
      <label>Is anyone injured?
        <FormSelect :id="fieldId('injuries')" v-model="injuries" name="injuries" aria-label="Is anyone injured?" :aria-invalid="!!fieldError('injuries') || undefined" :aria-describedby="errorId('injuries')" @change="clearError('injuries')">
          <option value="unknown">Not sure / Hindi tiyak</option><option value="yes">Yes / May nasugatan</option><option value="no">None observed / Walang nakitang nasugatan</option>
        </FormSelect>
        <ReportFieldError :id="errorId('injuries')" :message="fieldError('injuries')" />
      </label>
      <label>People affected (optional estimate)
        <FormInput :id="fieldId('people_affected')" v-model.number="peopleAffected" type="number" min="0" max="1000000" step="1" inputmode="numeric" aria-label="People affected (optional estimate)" :aria-invalid="!!fieldError('people_affected') || undefined" :aria-describedby="errorId('people_affected')" placeholder="Leave blank if unknown" name="people_affected" @input="clearError('people_affected')" />
        <ReportFieldError :id="errorId('people_affected')" :message="fieldError('people_affected')" />
      </label>
    </div>
    <label>Report title
      <FormInput :id="fieldId('title')" v-model="title" required minlength="5" maxlength="120" aria-label="Report title" :aria-invalid="!!fieldError('title') || undefined" :aria-describedby="errorId('title')" placeholder="e.g. Fallen tree blocking Riverside Road" name="title" @input="clearError('title')" />
      <ReportFieldError :id="errorId('title')" :message="fieldError('title')" />
    </label>
    <label>Description
      <FormTextarea :id="fieldId('description')" v-model="description" required minlength="15" maxlength="2000" rows="3" aria-label="Description" :aria-invalid="!!fieldError('description') || undefined" :aria-describedby="errorId('description')" :placeholder="showIncidentDetails ? 'What can you see? Is access blocked or is anyone at risk?' : 'What is the problem and what can you see?'" name="description" @input="clearError('description')" />
      <ReportFieldError :id="errorId('description')" :message="fieldError('description')" />
    </label>
    <label>How serious does it appear?
      <FormSelect :id="fieldId('severity')" v-model="severity" name="severity" required aria-label="How serious does it appear?" :aria-invalid="!!fieldError('severity') || undefined" :aria-describedby="errorId('severity')" @change="clearError('severity')">
        <option value="low">Low — minor issue</option><option value="moderate">Moderate — needs attention</option><option value="high">High — significant risk</option><option value="critical">Critical — immediate danger</option>
      </FormSelect>
      <ReportFieldError :id="errorId('severity')" :message="fieldError('severity')" />
    </label>
  </fieldset>
  <div v-if="nearby.length" class="duplicate-panel"><h3>Similar hazards nearby</h3><p>Is this the same incident? Confirm it to help avoid duplicate dispatches.</p><div v-for="item in nearby" :key="item.id" class="duplicate"><div><strong>{{ item.title }}</strong><small>{{ item.reference_number }}</small></div><button type="button" class="button secondary" :disabled="busy" @click="confirmDuplicate(item.id)">Same hazard</button></div><label class="checkbox-label"><FormInput v-model="forceNew" type="checkbox" name="force_new" />This is a different hazard; submit a new report.</label></div>
  </AppForm><template #footer><button type="submit" :form="formId" class="button primary full" :disabled="busy || processing"><Send :size="17" />{{ busy ? 'Sending…' : 'Submit hazard report' }}</button><p class="field-help center footer-hint">Keep yourself safe. An app report is not an emergency call. You can track a successfully submitted report in My reports.</p>
</template></Modal><ConfirmDialog v-if="pendingSubmit" title="Submit this hazard report?" message="Your exact location, description and photos will be shared privately with authorized municipal administrators for review. An app submission does not guarantee an emergency dispatch." :busy="busy" confirm-label="Submit report" @close="pendingSubmit = false" @confirm="send" /></template>

<style scoped>
.report-form :is(.form-control-input, .form-control-select, .form-control-textarea)[aria-invalid="true"] { border-color: #a33327; }
</style>
