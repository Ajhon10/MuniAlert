import { onBeforeUnmount, onMounted, watch } from 'vue';

export function useVisiblePolling(
  poll: (signal: AbortSignal) => Promise<boolean | void>,
  interval: () => number,
  enabled: () => boolean,
) {
  let timer: ReturnType<typeof setTimeout>;
  let request: AbortController | undefined;
  let failures = 0;
  let mounted = false;
  const available = () => mounted && enabled() && !document.hidden && navigator.onLine;

  function stop() {
    clearTimeout(timer);
    request?.abort();
    request = undefined;
  }

  function schedule(delay: number) {
    clearTimeout(timer);
    if (available() && !request) timer = setTimeout(() => void run(), delay);
  }

  async function run() {
    if (!available() || request) return;
    const current = new AbortController();
    request = current;
    let succeeded = false;
    const timeout = setTimeout(() => current.abort(), 12000);
    try {
      succeeded = (await poll(current.signal)) !== false && !current.signal.aborted;
    } catch {
      // Keep the interval bounded during outages and after a rate-limit response.
    } finally {
      clearTimeout(timeout);
      if (request === current) {
        request = undefined;
        failures = succeeded ? 0 : Math.min(failures + 1, 4);
        schedule(Math.min(interval() * 2 ** failures, 60000));
      }
    }
  }

  function refreshNow() {
    stop();
    schedule(0);
  }

  function visibilityChanged() {
    if (available()) schedule(0);
    else stop();
  }

  watch([enabled, interval], ([active, delay]) => {
    if (active) schedule(delay);
    else stop();
  });

  onMounted(() => {
    mounted = true;
    document.addEventListener('visibilitychange', visibilityChanged);
    window.addEventListener('online', visibilityChanged);
    window.addEventListener('offline', visibilityChanged);
    schedule(interval());
  });
  onBeforeUnmount(() => {
    mounted = false;
    stop();
    document.removeEventListener('visibilitychange', visibilityChanged);
    window.removeEventListener('online', visibilityChanged);
    window.removeEventListener('offline', visibilityChanged);
  });

  return refreshNow;
}
