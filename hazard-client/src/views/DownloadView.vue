<script setup lang="ts">
import { Download, ExternalLink, Share, Smartphone } from '@lucide/vue';
import { androidApkUrl, iosAppUrl, iosAppLabel } from '../config/mobileDownloads';
</script>

<template>
  <div class="download-platforms">
    <section class="download-platform" aria-labelledby="android-install">
      <header>
        <span class="download-icon"><Smartphone :size="24" aria-hidden="true" /></span>
        <h2 id="android-install">Android</h2>
      </header>
      <div class="download-release">
        <a v-if="androidApkUrl" class="button green" :href="androidApkUrl">
          <Download :size="18" aria-hidden="true" /> Download Android APK
        </a>
        <p v-else>Android APK is currently unavailable.</p>
      </div>
      <div class="download-instructions">
        <h3>Install from Chrome</h3>
        <ol>
          <li>Open MuniAlert in Chrome on your Android phone.</li>
          <li>In Chrome’s <strong>⋮ menu</strong>, choose <strong>Install and create shortcut</strong> or <strong>Add to Home screen</strong>.</li>
          <li>Choose <strong>Install</strong> and follow Chrome’s prompts.</li>
        </ol>
      </div>
    </section>

    <section class="download-platform" aria-labelledby="ios-install">
      <header>
        <span class="download-icon"><Smartphone :size="24" aria-hidden="true" /></span>
        <h2 id="ios-install">iPhone &amp; iPad</h2>
      </header>
      <div class="download-release">
        <a v-if="iosAppUrl" class="button green" :href="iosAppUrl">
          <ExternalLink :size="18" aria-hidden="true" /> {{ iosAppLabel }}
        </a>
        <p v-else>Native iOS app is currently unavailable.</p>
      </div>
      <div class="download-instructions">
        <h3>Install from Safari</h3>
        <ol>
          <li>Open MuniAlert in Safari on your iPhone or iPad.</li>
          <li>Tap <strong>Share</strong> <Share class="share-icon" :size="16" aria-hidden="true" /> (in the page menu if needed), then choose <strong>Add to Home Screen</strong>.</li>
          <li>Turn on <strong>Open as Web App</strong> if shown, then tap <strong>Add</strong>.</li>
        </ol>
      </div>
    </section>
  </div>
</template>

<style scoped>
.download-platforms {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(min(100%, 23rem), 1fr));
  align-items: stretch;
  gap: 16px;
  max-width: 960px;
}
.download-platform {
  display: grid;
  gap: 16px;
  align-content: start;
  min-width: 0;
  padding: clamp(16px, 3vw, 28px);
  border: 1px solid var(--border);
  border-top: 3px solid var(--green);
  border-radius: 12px;
  background: #fff;
}
.download-platform header {
  display: flex;
  align-items: center;
  gap: 12px;
}
.download-platform h2 {
  font-size: 1.25rem;
  line-height: 1.25;
}
.download-icon {
  display: grid;
  flex: none;
  place-items: center;
  width: 44px;
  height: 44px;
  border-radius: 10px;
  background: #eaf2ed;
  color: var(--green);
}
.download-release {
  display: flex;
  align-items: center;
  min-height: 44px;
  font-size: .875rem;
  color: #485f56;
}
.download-release .button {
  min-height: 44px;
  font-size: .875rem;
  white-space: normal;
}
.download-instructions {
  border-top: 1px solid var(--border);
  padding-top: 16px;
  font-size: .9375rem;
  line-height: 1.55;
}
.download-instructions h3 {
  font-size: 1rem;
}
.download-instructions ol {
  display: grid;
  gap: 6px;
  margin: 8px 0 0;
  padding-inline-start: 1.5em;
}
.share-icon {
  vertical-align: -.15em;
}
</style>
