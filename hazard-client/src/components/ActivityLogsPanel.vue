<script setup lang="ts">
import { ChevronLeft, ChevronRight, History, RefreshCw } from '@lucide/vue';
import { ref, watch } from 'vue';
import { api } from '../services/api';
import DataTable from './DataTable.vue';
import FormInput from './FormInput.vue';
import FormSelect from './FormSelect.vue';

const outcomeLabels = { completed: 'Completed', denied: 'Denied', throttled: 'Rate limited' } as const;
type Outcome = keyof typeof outcomeLabels;
type Entry = { id: number; action: string; outcome: Outcome; actor_name: string | null; actor_role: 'admin' | 'citizen'; report_reference: string | null; created_at: string };
type ActivityPage = { data: Entry[]; actions: string[]; meta: { current_page: number; last_page: number; total: number } };

const role = ref('');
const action = ref('');
const outcome = ref('');
const day = ref('');
const page = ref(1);
const refresh = ref(0);
const entries = ref<ActivityPage>();
const loading = ref(false);
const error = ref('');
const date = new Intl.DateTimeFormat('en-PH', { dateStyle: 'medium', timeStyle: 'short', timeZone: 'Asia/Manila' });

function filter() {
  page.value = 1;
  refresh.value++;
}

watch([page, refresh], async (_, __, onCleanup) => {
  const controller = new AbortController();
  onCleanup(() => controller.abort());
  const params = new URLSearchParams({ page: String(page.value) });
  if (role.value) params.set('role', role.value);
  if (action.value) params.set('action', action.value);
  if (outcome.value) params.set('outcome', outcome.value);
  if (day.value) params.set('day', day.value);
  loading.value = true;
  error.value = '';
  try {
    entries.value = await api<ActivityPage>('/api/admin/activity-logs?' + params, { signal: controller.signal });
  } catch (e) {
    if (!controller.signal.aborted) error.value = (e as Error).message;
  } finally {
    if (!controller.signal.aborted) loading.value = false;
  }
}, { immediate: true });
</script>

<template>
  <section class="activity-panel" aria-label="Workspace activity logs" :aria-busy="loading">
    <div class="activity-filters">
      <label>Actor role
        <FormSelect v-model="role" @change="filter">
          <option value="">All roles</option><option value="admin">Administrator</option><option value="citizen">Community member</option>
        </FormSelect>
      </label>
      <label>Action
        <FormSelect v-model="action" @change="filter">
          <option value="">All actions</option>
          <option v-for="option in entries?.actions" :key="option">{{ option }}</option>
        </FormSelect>
      </label>
      <label>Outcome
        <FormSelect v-model="outcome" @change="filter">
          <option value="">All outcomes</option>
          <option v-for="(label, key) in outcomeLabels" :key="key" :value="key">{{ label }}</option>
        </FormSelect>
      </label>
      <label>Date (PHT)<FormInput v-model="day" type="date" @change="filter" /></label>
      <button type="button" class="button secondary" :disabled="loading" @click="refresh++"><RefreshCw :size="17" aria-hidden="true" />Refresh</button>
    </div>
    <p v-if="error" role="alert">{{ error }}</p>
    <p v-else-if="loading" role="status">Loading activity…</p>
    <p v-else-if="!entries?.data.length" class="empty-state"><History :size="21" aria-hidden="true" /> No activity matches these filters.</p>
    <DataTable v-else :rows="entries.data" :columns="[{ label: 'Action' }, { label: 'Actor' }, { label: 'Outcome' }, { label: 'Date and time' }]">
      <template #row="{ row: entry }">
        <td><strong>{{ entry.action }}</strong><small v-if="entry.report_reference">{{ entry.report_reference }}</small></td>
        <td>{{ entry.actor_name || 'Unavailable account' }}<small>{{ entry.actor_role === 'admin' ? 'Administrator' : 'Community member' }}</small></td>
        <td>{{ outcomeLabels[entry.outcome] }}</td>
        <td><time :datetime="entry.created_at">{{ date.format(new Date(entry.created_at)) }} PHT</time></td>
      </template>
    </DataTable>
    <footer v-if="entries && !error" class="table-footer">
      <span>{{ entries.meta.total }} {{ entries.meta.total === 1 ? 'action' : 'actions' }}</span>
      <div v-if="entries.meta.last_page > 1" class="pagination">
        <button type="button" class="icon-button" aria-label="Previous activity page" :disabled="loading || page <= 1" @click="page--"><ChevronLeft :size="17" aria-hidden="true" /></button>
        <span>{{ page }} / {{ entries.meta.last_page }}</span>
        <button type="button" class="icon-button" aria-label="Next activity page" :disabled="loading || page >= entries.meta.last_page" @click="page++"><ChevronRight :size="17" aria-hidden="true" /></button>
      </div>
    </footer>
  </section>
</template>

<style scoped>
.activity-panel { background: var(--surface, #fff); border: 1px solid var(--border); border-radius: 16px; overflow: hidden; container-type: inline-size; }
.activity-filters { display: grid; grid-template-columns: minmax(135px, 1fr) minmax(145px, 1.5fr) minmax(130px, 1fr) minmax(130px, 1fr) auto; align-items: end; gap: 12px; padding: 16px; }
.activity-filters label { display: grid; gap: 6px; min-width: 0; font-weight: 600; }
.activity-panel > p { padding: 16px; }
.activity-panel :deep(td small) { display: block; color: var(--text-muted); }
.activity-panel :deep(td) { overflow-wrap: anywhere; }
@container (max-width: 760px) { .activity-filters { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
</style>
