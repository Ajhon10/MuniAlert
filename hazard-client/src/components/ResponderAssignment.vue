<script setup lang="ts">
import { ref, watch } from 'vue';
import FormInput from './FormInput.vue';
import FormSelect from './FormSelect.vue';
import { api } from '../services/api';

type Responder = { id: number; name: string };
const props = defineProps<{ current?: { id: number; name: string }; required: boolean }>();
const selected = defineModel<number | null>({ required: true });
const search = ref('');
const options = ref<Responder[]>([]);
const loading = ref(false);
const error = ref('');
const attempt = ref(0);

watch([search, attempt], (_, old, onCleanup) => {
  const controller = new AbortController();
  loading.value = true;
  error.value = '';
  const timer = setTimeout(async () => {
    try {
      const responders = await api<Responder[]>('/api/admin/responders?' + new URLSearchParams({ search: search.value.trim() }), { signal: controller.signal });
      if (controller.signal.aborted) return;
      const keep = options.value.find(item => item.id === selected.value) || props.current;
      options.value = keep && !responders.some(item => item.id === keep.id) ? [keep, ...responders] : responders;
    } catch (e) {
      if (!controller.signal.aborted) error.value = (e as Error).message;
    } finally {
      if (!controller.signal.aborted) loading.value = false;
    }
  }, old.length ? 250 : 0);
  onCleanup(() => { clearTimeout(timer); controller.abort(); });
}, { immediate: true });
</script>

<template>
  <div class="assignment-fields">
    <label>Find a responder by name<FormInput v-model="search" type="search" maxlength="80" autocomplete="off" /></label>
    <label>Emergency responder
      <FormSelect v-model="selected" name="assigned_responder_id" aria-label="Emergency responder" :required="required">
        <option :value="null">{{ required ? 'Choose an emergency responder' : 'Keep current assignment' }}</option>
        <option v-for="item in options" :key="item.id" :value="item.id">{{ item.name }}</option>
      </FormSelect>
    </label>
    <p v-if="loading" class="field-help" role="status">Loading responders…</p>
    <p v-else-if="error" class="field-help" role="alert">{{ error }} <button type="button" class="text-button" @click="attempt++">Retry</button></p>
    <p v-else-if="!options.length" class="field-help" role="status">{{ search ? 'No matching responders. Try another name.' : 'Create a responder in Users. They must complete MFA and accept the current policies before receiving assignments.' }}</p>
    <p v-else class="field-help">The selected responder receives an in-app assignment with directions to the verified incident.</p>
  </div>
</template>

<style scoped>
.assignment-fields { display: grid; gap: 8px; }
</style>
