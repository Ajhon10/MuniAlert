<script setup lang="ts">
import FormInput from './FormInput.vue';
import FormSelect from './FormSelect.vue';
import { Volume2, VolumeX } from '@lucide/vue';
import { adminSounds, enableAdminSounds, muteAdminSounds, setSoundPromptHidden, setAlertVolume, setAlertTone, playHazardAlert, type AlertTone } from '../services/adminSounds';
import type { Category } from '../types';
defineProps<{ categories: Category[] }>();
</script>
<template>
  <section class="cms-card admin-alert-settings">
    <h2>Hazard sound alerts</h2>
    <p>Choose a sound for each hazard. Automatic sounds use an urgent pattern for assistance requests. Alerts play while the app is open.</p>
    <div class="sound-setup">
      <div class="button-row">
        <button type="button" class="button primary" @click="enableAdminSounds"><Volume2 :size="20" aria-hidden="true" />{{ adminSounds.enabled && adminSounds.ready ? 'Sound enabled' : 'Enable sound alerts' }}</button>
        <button type="button" class="button secondary" :disabled="!adminSounds.enabled" @click="muteAdminSounds"><VolumeX :size="20" aria-hidden="true" />Mute alerts</button>
        <button type="button" class="button secondary" @click="setSoundPromptHidden(!adminSounds.promptHidden)">{{ adminSounds.promptHidden ? 'Show sound alert prompt' : 'Hide sound alert prompt' }}</button>
      </div>
      <label class="alert-volume">Alert volume · {{ adminSounds.volume }}%<FormInput type="range" min="0" max="100" step="5" aria-label="Alert volume" :value="adminSounds.volume" @input="setAlertVolume(Number(($event.target as HTMLInputElement).value))" /></label>
    </div>
    <div class="alert-tone-grid">
      <div v-for="category in categories" :key="category.id" class="alert-tone-row">
        <label>
          {{ category.name }} sound
          <FormSelect :aria-label="`${category.name} sound`" :value="adminSounds.patterns[category.id] || 'auto'" @change="setAlertTone(category.id, ($event.target as HTMLSelectElement).value as AlertTone)">
            <option value="auto">Automatic</option><option value="chime">Chime</option><option value="pulse">Pulse</option><option value="urgent">Urgent pattern</option>
          </FormSelect>
        </label>
        <button type="button" class="button secondary" :disabled="!adminSounds.enabled || !adminSounds.ready" :aria-label="`Test ${category.name} alert`" @click="playHazardAlert(category.id)">Test sound</button>
      </div>
    </div>
    <p class="field-help">These preferences are saved for your account on this device. Enable sound again after a browser restart.</p>
  </section>
</template>

<style scoped>
.admin-alert-settings { display: grid; grid-template-columns: minmax(0, 1fr); gap: 16px; min-width: 0; container-type: inline-size; }
.admin-alert-settings > :is(h2, p) { margin: 0; }
.sound-setup, .alert-tone-grid, .alert-tone-row { display: grid; gap: 12px; }
.sound-setup { align-items: center; }
.alert-volume { display: grid; gap: 6px; max-width: 22rem; min-width: 0; }
.alert-volume input, .alert-tone-row select { width: 100%; }
.alert-tone-row { align-items: end; padding: 12px; border: 1px solid var(--border); border-radius: 12px; min-width: 0; }
.alert-tone-row label { display: grid; gap: 8px; min-width: 0; }
@container (min-width: 28rem) {
  .alert-tone-row { grid-template-columns: minmax(0, 1fr) auto; }
}
@container (min-width: 55rem) {
  .sound-setup { grid-template-columns: minmax(0, 3fr) minmax(0, 2fr); }
  .alert-tone-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
</style>
