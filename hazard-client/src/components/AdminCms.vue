<script setup lang="ts">
import { onMounted, ref } from 'vue';
import AppForm from './AppForm.vue';
import FormInput from './FormInput.vue';
import FormSelect from './FormSelect.vue';
import ConfirmDialog from './ConfirmDialog.vue';
import DashboardAppearance from './DashboardAppearance.vue';
import DepartmentManager from './DepartmentManager.vue';
import AchievementSettings from './AchievementSettings.vue';
import { notify, useFeedback } from '../services/feedback';
import { api } from '../services/api';
import { municipalSettings } from '../services/municipalSettings';
import type { MunicipalSettings } from '../types';

const emit = defineEmits<{ changed: [] }>();
const settings = ref<MunicipalSettings>();
const error = ref('');
const pending = ref(false);
const busy = ref(false);
const loading = ref(true);
useFeedback([error]);

async function load() {
  loading.value = true;
  error.value = '';
  try {
    settings.value = await api<MunicipalSettings>('/api/settings');
  } catch (e) {
    error.value = (e as Error).message;
  } finally {
    loading.value = false;
  }
}
onMounted(load);

async function save() {
  if (!settings.value || busy.value) return;
  busy.value = true;
  error.value = '';
  try {
    settings.value = await api<MunicipalSettings>('/api/admin/settings', { method: 'PUT', body: JSON.stringify(settings.value) });
    municipalSettings.value = settings.value;
    pending.value = false;
    notify('Map and hotlines saved.');
  } catch (e) {
    error.value = (e as Error).message;
  } finally {
    busy.value = false;
  }
}
</script>

<template>
  <div class="dynamic-settings">
    <DepartmentManager @changed="emit('changed')" />
    <DashboardAppearance />
    <section class="cms-card">
      <h2>Municipal map & emergency hotlines</h2>
      <p class="field-help">Set the default map location and publish approved emergency numbers.</p>
      <p v-if="loading" role="status">Loading map and hotlines…</p>
      <AppForm v-else-if="settings" class="form-body" @submit.prevent="pending = true">
        <div class="map-fields">
          <label>Default latitude<FormInput v-model.number="settings.map.latitude" type="number" step="any" min="-90" max="90" required name="map.latitude" /></label>
          <label>Default longitude<FormInput v-model.number="settings.map.longitude" type="number" step="any" min="-180" max="180" required name="map.longitude" /></label>
          <label>Default zoom<FormInput v-model.number="settings.map.zoom" type="number" step="any" min="3" max="19" required name="map.zoom" /></label>
        </div>
        <h3>Emergency hotlines</h3>
        <div v-if="settings.hotlines.length" class="hotline-fields">
          <div v-for="(line, index) in settings.hotlines" :key="index" class="hotline-edit">
            <label>Service<FormInput v-model="line.name" required minlength="2" maxlength="80" placeholder="Municipal disaster office" :name="`hotlines.${index}.name`" /></label>
            <label>Agency type<FormSelect v-model="line.service" :name="`hotlines.${index}.service`"><option value="other">Other</option><option value="police">Police</option><option value="fire">Fire</option><option value="medical">Medical</option><option value="rescue">Rescue / disaster response</option></FormSelect></label>
            <label>Service area (optional)<FormInput v-model="line.area" maxlength="80" placeholder="Town or barangay served" :name="`hotlines.${index}.area`" /></label>
            <label>Agency address (optional)<FormInput v-model="line.address" maxlength="160" :name="`hotlines.${index}.address`" /></label>
            <label>Agency latitude (optional)<FormInput v-model.number="line.latitude" type="number" step="any" min="-90" max="90" :name="`hotlines.${index}.latitude`" /></label>
            <label>Agency longitude (optional)<FormInput v-model.number="line.longitude" type="number" step="any" min="-180" max="180" :name="`hotlines.${index}.longitude`" /></label>
            <label>Phone number<FormInput v-model="line.number" required maxlength="30" pattern="[+0-9\(\) \-]+" placeholder="Phone number" :name="`hotlines.${index}.number`" /></label>
            <button class="text-button" type="button" @click="settings.hotlines.splice(index, 1); notify('Hotline removed from the draft. Save to publish your changes.', 'info')">Remove</button>
          </div>
        </div>
        <div class="button-row">
          <button class="button secondary" type="button" :disabled="settings.hotlines.length >= 20" @click="settings.hotlines.push({ name: '', number: '' }); notify('Hotline row added. Enter the service and phone number.', 'info')">Add hotline</button>
          <button class="button primary" type="submit">Save map and hotlines</button>
        </div>
      </AppForm>
      <button v-else class="button secondary" type="button" @click="load">Retry loading map and hotlines</button>
    </section>
    <AchievementSettings />
  </div>
  <ConfirmDialog v-if="pending" title="Publish map and hotlines?" message="These changes will be visible in the citizen app immediately." :busy="busy" :error="error" confirm-label="Publish changes" @close="!busy && (pending = false)" @confirm="save" />
</template>

<style scoped>
.dynamic-settings { display: grid; grid-template-columns: minmax(0, 1fr); gap: 24px; }
.dynamic-settings > :deep(.cms-card) { margin-bottom: 0; }
.map-fields, .hotline-fields { display: grid; gap: 16px; }
.map-fields { grid-template-columns: repeat(auto-fit, minmax(min(100%, 13rem), 1fr)); }
.hotline-fields { grid-template-columns: repeat(auto-fit, minmax(min(100%, 24rem), 1fr)); container-type: inline-size; }
.hotline-edit { display: grid; grid-template-columns: minmax(0, 1fr); align-content: start; gap: 12px; min-width: 0; padding: 16px; border: 1px solid var(--border); border-radius: 12px; }
.hotline-edit label { min-width: 0; }
.dynamic-settings .button-row { flex-wrap: wrap; }
@container (min-width: 50rem) {
  .hotline-edit { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
</style>
