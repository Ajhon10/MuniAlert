<script setup lang="ts">
import { ClipboardList, Eye, FilePenLine, FilePlus2 } from '@lucide/vue';
import { computed } from 'vue';
import { acceptedStatuses, type Hazard } from '../types';
import InfoTooltip from './InfoTooltip.vue';

const props = defineProps<{ report: Hazard; track?: boolean }>();
const emit = defineEmits<{ view: []; compose: [] }>();
const canPost = computed(() => !!props.report.fact_checked_at && acceptedStatuses.includes(props.report.status));
const postLabel = computed(() => props.report.published_at ? 'Edit post' : 'Create post');
</script>

<template>
  <div class="report-review-actions">
    <button v-if="track" type="button" class="button secondary small track-action" :aria-label="'Track report ' + report.reference_number" @click="emit('view')">
      <ClipboardList :size="17" aria-hidden="true" />Track
    </button>
    <InfoTooltip v-else action :label="'View report ' + report.reference_number" text="View report" @activate="emit('view')">
      <Eye :size="18" aria-hidden="true" />
    </InfoTooltip>
    <InfoTooltip v-if="!track" action :unavailable="!canPost" :label="postLabel + ' for ' + report.reference_number"
      :text="canPost ? postLabel : 'Verify the report before creating a post'" @activate="emit('compose')">
      <FilePenLine v-if="report.published_at" :size="18" aria-hidden="true" />
      <FilePlus2 v-else :size="18" aria-hidden="true" />
    </InfoTooltip>
  </div>
</template>

<style scoped>
.report-review-actions { display: flex; gap: 7px; align-items: center; }
.track-action { min-height: 44px; white-space: nowrap; }
</style>
