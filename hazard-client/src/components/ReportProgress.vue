<script setup lang="ts">
import { Check, ClipboardList } from '@lucide/vue';
import { computed, onMounted, ref, watch } from 'vue';
import { ApiHttpError, api } from '../services/api';
import { useVisiblePolling } from '../composables/useVisiblePolling';
import { acceptedStatuses, labels, type Hazard, type ReportProgress, type Status } from '../types';

const props = defineProps<{ report: Hazard; demo: boolean; privateView?: boolean }>();
const emit = defineEmits<{ status: [status: Status]; unavailable: [] }>();
const progress = ref<ReportProgress>();
const failed = ref(false);
const refreshing = ref(false);
const unavailable = ref(false);
const status = computed(() => props.privateView ? props.report.status : progress.value?.status ?? props.report.status);
const currentStage = computed(() => acceptedStatuses.indexOf(status.value));
const dateFormat = new Intl.DateTimeFormat('en-PH', {
  timeZone: 'Asia/Manila', dateStyle: 'medium', timeStyle: 'short',
});
function dateTime(value: string) { return `${dateFormat.format(new Date(value))} PHT`; }
function reachedAt(stage: Status) {
  return progress.value?.milestones[stage]
    ?? (stage === 'verified' ? props.report.fact_checked_at : stage === 'responding' ? props.report.responded_at : stage === 'resolved' ? props.report.resolved_at : null);
}
const refreshProgress = useVisiblePolling(async signal => {
  refreshing.value = true;
  try {
    const data = await api<ReportProgress>(`/api/reports/${props.report.id}/progress`, { signal });
    if (signal.aborted) return;
    progress.value = data;
    failed.value = false;
    if (!props.privateView) emit('status', data.status);
  } catch (error) {
    if (signal.aborted) return;
    if (error instanceof ApiHttpError && error.status === 404 && !props.privateView) {
      progress.value = undefined;
      unavailable.value = true;
      emit('unavailable');
      return;
    }
    failed.value = true;
    return false;
  } finally {
    refreshing.value = false;
  }
}, () => 10000, () => !props.demo && !unavailable.value);
onMounted(refreshProgress);
watch(() => props.report.updated_at, refreshProgress);
</script>

<template>
  <section class="report-progress" aria-label="Resolution progress">
    <div class="progress-heading">
      <h3><ClipboardList :size="20" aria-hidden="true" /> Resolution progress</h3>
      <button v-if="!demo" type="button" class="text-button" :disabled="refreshing" @click="refreshProgress">Refresh progress</button>
    </div>
    <ol class="progress-stages">
      <li v-for="(stage, index) in acceptedStatuses" :key="stage" :class="{ reached: index <= currentStage }" :aria-current="stage === status ? 'step' : undefined">
        <span class="stage-icon" aria-hidden="true"><Check v-if="index < currentStage" :size="14" /><span v-else></span></span>
        <div><strong>{{ labels[stage] }}</strong><time v-if="reachedAt(stage)" :datetime="reachedAt(stage) || undefined">{{ dateTime(reachedAt(stage)!) }}</time></div>
      </li>
    </ol>
    <p v-if="failed" class="field-help" role="status">Showing the last available progress. Retrying automatically.</p>
    <div v-if="progress?.updates.length" class="public-progress-updates">
      <h4>Community updates</h4>
      <ol><li v-for="update in progress.updates" :key="update.id">
        <div><strong>{{ labels[update.status] }}</strong><time :datetime="update.created_at">{{ dateTime(update.created_at) }}</time></div>
        <p>{{ update.note }}</p>
      </li></ol>
    </div>
  </section>
</template>

<style scoped>
.report-progress { display: grid; gap: 14px; margin-block: 18px; padding: 16px; border: 1px solid var(--border, #d5e3db); border-radius: 14px; background: #f4faf6; }
.progress-heading, .progress-heading h3, .public-progress-updates li > div { display: flex; align-items: center; gap: 9px; }
.progress-heading, .public-progress-updates li > div { justify-content: space-between; flex-wrap: wrap; }
.progress-heading button { min-height: 36px; }
.progress-stages { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 10px; list-style: none; margin: 0; padding: 0; }
.progress-stages li { display: flex; flex-direction: column; min-width: 0; gap: 6px; color: #586b63; overflow-wrap: anywhere; }
.progress-stages .reached { color: #255444; }
.progress-stages [aria-current] { border-bottom: 2px solid #26765d; padding-bottom: 5px; }
.stage-icon { width: 23px; height: 23px; display: grid; place-items: center; border: 1px solid #a6bdb1; border-radius: 50%; }
.stage-icon span { width: 7px; height: 7px; border-radius: 50%; background: currentColor; opacity: .7; }
.reached .stage-icon { background: #dcefe4; border-color: #57917a; }
time { display: block; font-size: .8rem; line-height: 1.5; }
.public-progress-updates ol { padding: 0; margin: 7px 0 0; list-style: none; }
.public-progress-updates li { border-top: 1px solid var(--border, #d5e3db); padding-block: 9px; }
.public-progress-updates p { margin-top: 4px; overflow-wrap: anywhere; white-space: pre-wrap; }
@media (max-width: 639px) {
  .progress-stages { grid-template-columns: 1fr; gap: 6px; }
  .progress-stages li { flex-direction: row; align-items: flex-start; }
  .stage-icon { flex-shrink: 0; }
  .progress-stages [aria-current] { border-bottom: 0; border-inline-start: 2px solid #26765d; padding-block: 0; padding-inline-start: 5px; }
}
</style>
