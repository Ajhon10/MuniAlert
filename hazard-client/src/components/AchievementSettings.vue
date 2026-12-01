<script setup lang="ts">
import { computed, onMounted, nextTick, ref, useId } from 'vue';
import { Pencil, Plus, Trash2 } from '@lucide/vue';
import type { Badge } from '../types';
import { api } from '../services/api';
import { notify, useFeedback } from '../services/feedback';
import AppForm from './AppForm.vue';
import ConfirmDialog from './ConfirmDialog.vue';
import FormInput from './FormInput.vue';
import FormSelect from './FormSelect.vue';
import FormTextarea from './FormTextarea.vue';
import Modal from './Modal.vue';

type AchievementDraft = Pick<Badge, 'name' | 'color' | 'description' | 'reward_type' | 'reward_description'> & {
  id: number | null;
  threshold: number | string;
  cash_amount: number | string | null;
};
const formId = useId();
const addButton = ref<HTMLButtonElement>();
const badges = ref<Badge[]>([]);
const orderedBadges = computed(() => [...badges.value].sort((a, b) => a.threshold - b.threshold));
const draft = ref<AchievementDraft | null>(null);
const deleting = ref<Badge | null>(null);
const loading = ref(true);
const ready = ref(false);
const busy = ref(false);
const error = ref('');
const money = new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' });
useFeedback([error]);

async function load() {
  loading.value = true;
  error.value = '';
  try {
    badges.value = await api<Badge[]>('/api/badges');
    ready.value = true;
  } catch (e) {
    error.value = (e as Error).message;
  } finally {
    loading.value = false;
  }
}
onMounted(load);

function edit(badge?: Badge) {
  error.value = '';
  draft.value = badge ? { ...badge } : {
    id: null, name: '', description: '', threshold: '', color: 'bronze',
    reward_type: 'none', cash_amount: null, reward_description: null,
  };
}

function close() {
  if (busy.value) return;
  error.value = '';
  draft.value = null;
  deleting.value = null;
}

async function save() {
  if (!draft.value || busy.value) return;
  const { id, name, description, threshold, color, reward_type, cash_amount, reward_description } = draft.value;
  busy.value = true;
  error.value = '';
  try {
    const body = JSON.stringify({
      name, description, threshold, color, reward_type,
      cash_amount: reward_type === 'cash' ? cash_amount : null,
      reward_description: reward_type === 'gift' ? reward_description : null,
    });
    const badge = await api<Badge>(id === null ? '/api/admin/badges' : `/api/admin/badges/${id}`, { method: id === null ? 'POST' : 'PATCH', body });
    badges.value = [...badges.value.filter(existing => existing.id !== badge.id), badge];
    draft.value = null;
    notify(id === null ? 'Achievement added.' : 'Achievement updated.');
  } catch (e) {
    error.value = (e as Error).message;
  } finally {
    busy.value = false;
  }
}

async function remove() {
  if (!deleting.value || busy.value) return;
  const { id } = deleting.value;
  busy.value = true;
  error.value = '';
  try {
    await api(`/api/admin/badges/${id}`, { method: 'DELETE' });
    badges.value = badges.value.filter(badge => badge.id !== id);
    deleting.value = null;
    notify('Achievement deleted.');
    await nextTick();
    addButton.value?.focus();
  } catch (e) {
    error.value = (e as Error).message;
  } finally {
    busy.value = false;
  }
}
</script>

<template>
  <section class="cms-card achievement-settings" aria-label="Achievement badges & rewards">
    <header class="achievement-heading">
      <h2>Achievement badges & rewards</h2>
      <button v-if="ready" ref="addButton" type="button" class="button primary" aria-haspopup="dialog" @click="edit()">
        <Plus :size="18" aria-hidden="true" />Add achievement
      </button>
    </header>
    <p class="field-help">Badges are earned through verified reports. The municipality handles any cash or gift rewards.</p>
    <p v-if="loading" role="status">Loading achievements…</p>
    <button v-else-if="!ready" type="button" class="button secondary" @click="load">Retry loading achievements</button>
    <p v-else-if="!badges.length" class="field-help">No achievements yet.</p>
    <div v-else class="achievement-cards">
      <article v-for="badge in orderedBadges" :key="badge.id" class="achievement-card" :aria-label="badge.name">
        <header class="achievement-card-header">
          <h3 class="achievement-badge" :class="badge.color">{{ badge.name }}</h3>
          <div class="achievement-actions">
            <button type="button" class="icon-button" :aria-label="`Edit ${badge.name}`" title="Edit achievement" aria-haspopup="dialog" @click="edit(badge)"><Pencil :size="18" aria-hidden="true" /></button>
            <button type="button" class="icon-button" :aria-label="`Delete ${badge.name}`" title="Delete achievement" aria-haspopup="dialog" @click="error = ''; deleting = badge"><Trash2 :size="18" aria-hidden="true" /></button>
          </div>
        </header>
        <p class="achievement-threshold"><strong>{{ badge.threshold.toLocaleString('en-PH') }}</strong> verified {{ badge.threshold === 1 ? 'report' : 'reports' }}</p>
        <p class="achievement-description">{{ badge.description }}</p>
        <p v-if="badge.reward_type === 'cash'" class="field-help">Cash reward {{ money.format(Number(badge.cash_amount)) }}</p>
        <p v-if="badge.reward_type === 'gift'" class="field-help">Gift reward · {{ badge.reward_description }}</p>
      </article>
    </div>
  </section>

  <Modal v-if="draft" :title="draft.id === null ? 'Add achievement' : 'Edit achievement'" @close="close">
    <AppForm :id="formId" class="form-body" @submit.prevent="save">
      <label>Badge name<FormInput v-model="draft.name" name="name" required minlength="2" maxlength="80" autofocus /></label>
      <div class="form-grid">
        <label>Verified reports required<FormInput v-model.number="draft.threshold" name="threshold" type="number" min="1" max="4294967295" step="1" required /></label>
        <label>Badge color<FormSelect v-model="draft.color" name="color" aria-label="Badge color"><option value="bronze">Bronze</option><option value="silver">Silver</option><option value="gold">Gold</option><option value="platinum">Platinum</option></FormSelect></label>
      </div>
      <label>Description<FormTextarea v-model="draft.description" name="description" required minlength="5" maxlength="1000" rows="3" /></label>
      <label>Reward<FormSelect v-model="draft.reward_type" name="reward_type" aria-label="Reward"><option value="none">No reward</option><option value="cash">Cash bonus</option><option value="gift">Gift</option></FormSelect></label>
      <label v-if="draft.reward_type === 'cash'">Cash amount (PHP)<FormInput v-model.number="draft.cash_amount" name="cash_amount" type="number" min="0" max="1000000" step="0.01" required /></label>
      <label v-if="draft.reward_type === 'gift'">Gift description<FormInput v-model="draft.reward_description" name="reward_description" maxlength="255" required /></label>
    </AppForm>
    <template #footer><button type="submit" :form="formId" class="button primary" :disabled="busy">{{ busy ? 'Saving…' : 'Save achievement' }}</button></template>
  </Modal>
  <ConfirmDialog v-if="deleting" title="Delete achievement?" :message="`Delete ${deleting.name}? The badge will be removed from the catalog and from profiles that earned it.`" danger confirm-label="Delete achievement" :busy="busy" :error="error" @close="close" @confirm="remove" />
</template>

<style scoped>
.achievement-heading, .achievement-actions { display: flex; align-items: center; gap: 8px; }
.achievement-heading { flex-wrap: wrap; justify-content: space-between; gap: 12px; margin-bottom: 8px; }
.achievement-heading h2 { font-size: 1.1875rem; }
.achievement-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 17rem), 1fr)); gap: 16px; }
.achievement-card { display: grid; align-content: start; gap: 10px; min-width: 0; padding: 16px; background: var(--panel, white); border: 1px solid var(--border); border-radius: 14px; overflow-wrap: anywhere; }
.achievement-card-header { display: grid; grid-template-columns: minmax(0, 1fr) auto; align-items: start; gap: 8px; }
.achievement-card-header h3 { justify-self: start; max-width: 100%; white-space: normal; text-align: left; }
.achievement-actions .icon-button { width: 40px; min-height: 40px; height: 40px; padding: 0; }
.achievement-threshold { color: var(--text-muted); }
.achievement-description { line-height: 1.55; }
.achievement-card :is(p, h3) { margin: 0; }
</style>
