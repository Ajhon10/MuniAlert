import { onBeforeUnmount, onMounted, ref } from 'vue';
import { lockModalScroll } from '../services/modalScroll';
import { attachDevTools } from '../services/devToolsDialogs';

/** Shared native top-layer/focus lifecycle for modal forms and the guided tour. */
export function useNativeDialog() {
  const dialog = ref<HTMLDialogElement>();
  let release: (() => void) | undefined;
  let releaseDevTools: (() => void) | undefined;
  onMounted(() => {
    release = lockModalScroll();
    dialog.value?.showModal();
    if (import.meta.env.DEV && import.meta.env.VITE_COMPONENT_INSPECTOR && dialog.value) {
      releaseDevTools = attachDevTools(dialog.value);
    }
  });
  onBeforeUnmount(() => {
    dialog.value?.close();
    releaseDevTools?.();
    release?.();
  });
  return dialog;
}
