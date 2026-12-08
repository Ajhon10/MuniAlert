<script setup lang="ts">
import { computed, ref } from 'vue';
import { ClipboardCheck, Radio } from '@lucide/vue';
import AppForm from './AppForm.vue';
import FormInput from './FormInput.vue';
import FormSelect from './FormSelect.vue';
import FormTextarea from './FormTextarea.vue';
import { api } from '../services/api';
import { fieldCheckLabels, type Hazard, type UserRole } from '../types';

const props = defineProps<{ report: Hazard; role: UserRole }>();
const emit = defineEmits<{ updated: [report: Hazard] }>();
const result = ref('');
const note = ref('');
const visited = ref(false);
const busy = ref(false);
const error = ref('');
const success = ref('');
const nextStatus = computed(() => ({ assigned: 'responding', responding: 'resolved' } as const)[props.report.status as 'assigned' | 'responding']);

async function submit(action: 'field-check' | 'response') {
  if (busy.value) return;
  busy.value = true;
  error.value = '';
  success.value = '';
  try {
    const { data } = await api<{ data: Hazard }>(`/api/operations/reports/${props.report.id}/${action}`, {
      method: 'POST',
      body: JSON.stringify(action === 'field-check'
        ? { result: result.value, note: note.value, visited_site: visited.value }
        : { status: nextStatus.value, note: note.value }),
    });
    note.value = '';
    emit('updated', data);
    success.value = action === 'field-check' ? 'Field check sent to Municipal Admin.' : 'Response update saved.';
  } catch (e) { error.value = (e as Error).message; }
  finally { busy.value = false; }
}
</script>

<template>
  <section v-if="role === 'admin' || role === 'barangay_official'" class="review-step fact-check-panel">
    <h3><ClipboardCheck :size="21" aria-hidden="true" />Barangay field check</h3>
    <template v-if="report.field_check">
      <p><strong>{{ fieldCheckLabels[report.field_check.result] }}</strong></p>
      <p class="finding">{{ report.field_check.note }}</p>
    </template>
    <p v-else-if="report.fact_checked_at || report.status === 'rejected'" class="field-help">The municipality made its decision before a field check was recorded.</p>
    <p v-else class="field-help">Waiting for an on-site check from Barangay {{ report.barangay }}. Municipal Admin can decide urgent cases sooner after reviewing the available evidence.</p>

    <AppForm v-if="role === 'barangay_official' && !report.field_check && !['closed', 'rejected'].includes(report.status)" class="form-body" @submit.prevent="submit('field-check')">
      <p class="field-help">Visit the incident location when safe. Municipal Admin reviews your findings and makes the final decision.</p>
      <label>What did you find?
        <FormSelect v-model="result" name="result" aria-label="What did you find?" required>
          <option value="" disabled>Choose a finding</option>
          <option v-for="(label, value) in fieldCheckLabels" :key="value" :value="value">{{ label }}</option>
        </FormSelect>
      </label>
      <label>On-site findings<FormTextarea v-model="note" name="note" rows="3" required minlength="15" maxlength="1000" placeholder="Describe what you observed during the visit." /></label>
      <label class="checkbox-label"><FormInput v-model="visited" type="checkbox" name="visited_site" required />I visited the incident location.</label>
      <button type="submit" class="button primary" :disabled="busy">{{ busy ? 'Sending…' : 'Send field check' }}</button>
    </AppForm>
    <template v-if="role === 'admin' && report.urgent_review_reason">
      <p><strong>Urgent municipal decision</strong></p><p class="finding">{{ report.urgent_review_reason }}</p>
    </template>
    <p v-if="report.fact_checked_at && role === 'barangay_official'" class="field-help">Municipal verification complete.</p>
    <p v-if="error" role="alert">{{ error }}</p>
    <p v-if="success" role="status">{{ success }}</p>
  </section>
  <section v-else-if="role === 'responder'" class="review-step fact-check-panel">
    <h3><Radio :size="21" aria-hidden="true" />Your response</h3>
    <p class="field-help">Municipal Admin verified this incident and assigned it to you.</p>
    <AppForm v-if="nextStatus" class="form-body" @submit.prevent="submit('response')">
      <label>Response note<FormTextarea v-model="note" name="note" rows="3" required minlength="5" maxlength="1000" placeholder="Tell the reporter what is happening or what was done." /></label>
      <button class="button primary" type="submit" :disabled="busy">{{ busy ? 'Saving…' : nextStatus === 'responding' ? 'Mark as responding' : 'Mark as resolved' }}</button>
    </AppForm>
    <p v-else class="field-help">{{ report.status === 'closed' ? 'The municipality closed this incident.' : 'Resolution recorded. Municipal Admin will review it before closure.' }}</p>
    <p v-if="error" role="alert">{{ error }}</p>
    <p v-if="success" role="status">{{ success }}</p>
  </section>
</template>

<style scoped>
.finding { white-space: pre-wrap; overflow-wrap: anywhere; }
.fact-check-panel > [role="alert"] { color: var(--danger, #a12e21); }
</style>
