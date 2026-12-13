<script setup lang="ts">
import { ChevronRight, MapPin } from '@lucide/vue';
import ReportReviewActions from './ReportReviewActions.vue';
import HazardIcon from './HazardIcon.vue';
import { labels, relativeTime, type Hazard } from '../types';

defineProps<{ reports: Hazard[]; reviewActions?: boolean; trackActions?: boolean }>();
defineEmits<{ select: [report: Hazard]; compose: [report: Hazard] }>();
</script>

<template>
  <div class="mobile-report-list">
    <article v-for="report in reports" :key="report.id" :class="{ 'review-card': reviewActions || trackActions }">
    <button class="report-summary" :aria-label="`Open ${report.reference_number}`" @click="$emit('select', report)">
      <span class="category-icon" :class="report.category.id"><HazardIcon :category="report.category.id" /></span>
      <span class="report-summary-content">
        <span class="report-summary-title">{{ report.title }}</span>
        <span class="report-summary-location"><MapPin :size="14" aria-hidden="true" />{{ report.barangay }}</span>
        <span class="report-summary-meta">{{ report.reference_number }} · {{ relativeTime(report.created_at) }}</span>
        <span class="report-summary-tags"><span class="status" :class="report.status">{{ labels[report.status] }}</span><span class="severity" :class="report.severity">{{ report.severity }} priority</span><span v-if="report.assistance_needed" class="severity critical">Immediate assistance</span><span v-if="report.field_check && !report.fact_checked_at" class="status under_verification">Field check recorded</span></span>
      </span>
      <ChevronRight v-if="!reviewActions && !trackActions" :size="18" aria-hidden="true" />
    </button>
    <ReportReviewActions v-if="reviewActions || trackActions" :report="report" :track="trackActions" @view="$emit('select', report)" @compose="$emit('compose', report)" />
    </article>
  </div>
</template>

<style scoped>
.review-card { display: flex; align-items: center; border-top: 1px solid var(--border); padding-right: 12px; }
.review-card .report-summary { min-width: 0; border: 0; }
</style>
