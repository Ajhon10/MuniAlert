<script setup lang="ts">
import { ShieldCheck } from '@lucide/vue';
import { computed } from 'vue';
import type { Hazard } from '../types';
import EvidencePhotos from './EvidencePhotos.vue';
import NewsIncidentDetails from './NewsIncidentDetails.vue';
import NewsPostImages from './NewsPostImages.vue';

const props = defineProps<{ report: Hazard; title?: string; summary?: string; draftPhotos?: Hazard['photos'] }>();
const titleText = computed(() => (props.title ?? props.report.public_title)?.trim() || props.report.category.name + ' in ' + props.report.barangay);
const summaryText = computed(() => props.summary ?? props.report.public_summary);
</script>

<template>
  <article class="post-preview" aria-label="Public preview · verified incident">
    <span class="post-preview-label"><ShieldCheck :size="17" aria-hidden="true" />Public preview · verified incident</span>
    <h3>{{ titleText }}</h3>
    <p v-if="summaryText">{{ summaryText }}</p>
    <EvidencePhotos v-if="draftPhotos" :photos="draftPhotos" kind="incident" preview />
    <NewsPostImages v-else :urls="report.news_photo_urls" />
    <NewsIncidentDetails :report="report" />
    <slot />
  </article>
</template>

<style scoped>
.post-preview > h3 { margin-block: 12px 8px; font-size: 1.25rem; overflow-wrap: anywhere; }
</style>
