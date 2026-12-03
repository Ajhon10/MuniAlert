// Native dialogs make the ordinary document inert. Keep the development
// widget and its source highlight inside the active dialog's top layer.
const dialogs: HTMLDialogElement[] = [];
let host: HTMLDivElement | undefined;
let observer: MutationObserver | undefined;
const containerIds = ['__vue-devtools-container__', 'vue-inspector-container'];

function move(node: HTMLElement, target: HTMLElement & { moveBefore?: (node: Node, reference: Node | null) => void }) {
  if (node.parentElement === target) return;
  if (node.id === '__vue-devtools-container__') node.style.pointerEvents = target === document.body ? '' : 'auto';
  if (typeof target.moveBefore === 'function') target.moveBefore(node, null);
  else target.append(node);
}

function positionDevTools() {
  const containers = containerIds.map(id => document.getElementById(id));
  const dialog = dialogs.at(-1);
  if (!dialog || !containers.some(Boolean)) {
    if (host) {
      for (const element of containers) if (element) move(element, document.body);
      host.remove();
      host = undefined;
    }
    return;
  }
  if (host?.parentElement === dialog) {
    for (const element of containers) if (element) move(element, host);
    return;
  }
  const next = document.createElement('div');
  next.setAttribute('popover', 'manual');
  next.setAttribute('data-munialert-devtools', '');
  next.setAttribute('data-v-inspector-ignore', 'true');
  next.style.cssText = 'position:fixed;inset:0;width:100%;height:100%;max-width:none;max-height:none;padding:0;margin:0;border:0;background:transparent;overflow:visible;pointer-events:none;';
  dialog.append(next);
  next.showPopover?.();
  for (const element of containers) if (element) move(element, next);
  host?.remove();
  host = next;
}

export function attachDevTools(dialog: HTMLDialogElement) {
  if (!dialogs.length) {
    observer = new MutationObserver(positionDevTools);
    observer.observe(document.body, { childList: true });
  }
  dialogs.push(dialog);
  positionDevTools();
  return () => {
    const index = dialogs.indexOf(dialog);
    if (index !== -1) dialogs.splice(index, 1);
    positionDevTools();
    if (!dialogs.length) observer?.disconnect();
  };
}
