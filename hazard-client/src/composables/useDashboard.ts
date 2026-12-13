
import { computed, onMounted, onBeforeUnmount, ref, watch, nextTick } from 'vue';
import { ShieldCheck, LayoutDashboard, Map as MapIcon, ClipboardList, Bell, TriangleAlert, Clock3, Radio, CheckCircle2, Newspaper, Settings, ChartColumn, Smartphone, Users, History } from '@lucide/vue';
import { pendingMfa, mfaIntent, recoveryLink, clearAccountSecurity } from '../services/accountSecurity';
import { notify, useFeedback } from '../services/feedback';
import { bindReadingAccount } from '../services/readingAccount';
import { api, clearToken } from '../services/api';
import { connectionStatus } from '../services/connection';
import { useConnectionMonitor } from './useConnectionMonitor';
import { useVisiblePolling } from './useVisiblePolling';
import { categories as demoCategories, departments as demoDepartments, demoReports, countStats } from '../data/demo';
import { loadVerification } from '../services/verification';
import { type Category, type Department, type Hazard, type Notice, type Page, type Stats, type User, labels, relativeTime, active } from '../types';
import { enablePush, unregisterDevice } from '../services/notificationService';
import municipalityConfig from '../config/municipality.json';
import { municipalSettings, loadMunicipalSettings } from '../services/municipalSettings';



export function useDashboard() {
type View = 'overview' | 'map' | 'reports' | 'mine' | 'activity' | 'activity-logs' | 'news' | 'cms' | 'profile' | 'analytics' | 'guide' | 'settings' | 'users' | 'download';
const initialQuery = new URLSearchParams(location.search);
const view = ref<View>(initialQuery.has('news') ? 'news' : initialQuery.get('view') === 'download' ? 'download' : 'overview');
const mobileNav = ref(false); const demo = ref(initialQuery.get('demo') === '1');
const pendingView = ref<View | null>(null);
useConnectionMonitor(demo);
const user = ref<User | null>(null); const reports = ref<Hazard[]>([]); const categories = ref<Category[]>(demoCategories); const departments = ref<Department[]>(demoDepartments);
watch(() => user.value?.id ?? null, () => bindReadingAccount(user.value), { immediate: true, flush: 'sync' });
const stats = ref<Stats>({ total: 0, active: 0, pending: 0, responding: 0, resolved: 0 }); const notices = ref<Notice[]>([]);
const loading = ref(true); const online = computed(() => connectionStatus.value === 'connected'); const error = ref(''); const search = ref(''); const category = ref(''); const status = ref(''); const page = ref(1); const lastPage = ref(1); const total = ref(0);
const inboxReady = ref(false); const noticesOpen = ref(false); const noticeBusy = ref(false); const assistanceNeeded = ref(false);
const modal = ref<'auth' | 'emergency' | 'report' | null>(null); const selected = ref<Hazard | null>(null); const pendingReport = ref(false); const synced = ref(''); const pushBusy = ref(false);
if (recoveryLink.value) modal.value = 'auth';
watch(pendingMfa, value => { if (value) { modal.value = 'auth'; pendingReport.value = mfaIntent.value === 'report'; } });
const municipality = import.meta.env.VITE_MUNICIPALITY || municipalityConfig.office; let filterTimer: ReturnType<typeof setTimeout>; let generation = 0; let refreshing = false;
const citizenNavigation = [{ id: 'overview', label: 'Dashboard', icon: LayoutDashboard }, { id: 'map', label: 'Hazard map', icon: MapIcon }, { id: 'news', label: 'Verified news', icon: Newspaper }, { id: 'mine', label: 'My reports', icon: ShieldCheck }] as const;
const adminNavigation = [{ id: 'overview', label: 'Dashboard', icon: LayoutDashboard }, { id: 'map', label: 'Operations map', icon: MapIcon }, { id: 'reports', label: 'Review reports', icon: ClipboardList }, { id: 'news', label: 'Community news', icon: Newspaper }, { id: 'analytics', label: 'Incident summary', icon: ChartColumn }, { id: 'cms', label: 'Dynamic settings', icon: Settings }, { id: 'users', label: 'Users', icon: Users }, { id: 'activity-logs', label: 'Activity logs', icon: History }] as const;
const restrictedAdmin = computed(() => user.value?.role === 'admin' && user.value.account_ready === false);
const downloadNavigation = { id: 'download', label: 'Download app', icon: Smartphone } as const;
const navigation = computed(() => {
  if (restrictedAdmin.value) return [{ id: 'settings', label: 'Account verification', icon: ShieldCheck }, downloadNavigation] as const;
  return [...(user.value?.role === 'admin' ? adminNavigation : citizenNavigation), downloadNavigation];
});
const heading = computed(() => ({ overview: user.value?.role === 'admin' ? 'Municipal dashboard' : 'Community dashboard', map: user.value?.role === 'admin' ? 'Operations hazard map' : 'Community hazard map', reports: user.value?.role === 'admin' ? 'Report review' : 'Verified community hazards', mine: 'My reports', activity: 'Notifications', 'activity-logs': 'Activity logs', news: 'Verified community news', cms: 'Dynamic settings', profile: 'My profile & badges', analytics: 'Incident summary', users: 'Users', settings: 'Settings', guide: 'Guide & user manual', download: downloadNavigation.label }[view.value]));
const filtered = computed(() => reports.value.filter(r => (!category.value || r.category.id === category.value) && (!status.value || r.status === status.value) && (!search.value || `${r.title} ${r.reference_number} ${r.barangay} ${r.address}`.toLowerCase().includes(search.value.toLowerCase()))));
const urgent = computed(() => filtered.value.filter(r => active(r.status))
  .sort((a, b) => Number(!!b.assistance_needed) - Number(!!a.assistance_needed)).slice(0, 3));
const unread = computed(() => notices.value.filter(n => !n.read_at).length);
const metricCards = computed(() => [{ label: 'Active hazards', value: stats.value.active, icon: TriangleAlert, color: 'orange', detail: 'Requiring community attention' }, { label: user.value?.role === 'admin' ? 'Awaiting verification' : 'Verified reports', value: user.value?.role === 'admin' ? stats.value.pending : stats.value.total, icon: Clock3, color: 'yellow', detail: user.value?.role === 'admin' ? 'Ready for municipal review' : 'Accepted by your municipality' }, { label: 'Response in progress', value: stats.value.responding, icon: Radio, color: 'blue', detail: 'Teams responding to reports' }, { label: 'Resolved hazards', value: stats.value.resolved, icon: CheckCircle2, color: 'green', detail: 'Safer places for everyone' }]);
useFeedback([error]);
async function refresh(quiet = false, signal?: AbortSignal) {
  if (signal && refreshing) return;
  const version = ++generation;
  if (!quiet) loading.value = true;
  if (!signal) error.value = '';
  if (demo.value) { reports.value = user.value?.role === 'admin' ? demoReports() : demoReports().filter(report => ['verified', 'assigned', 'responding', 'resolved', 'closed'].includes(report.status)); stats.value = countStats(reports.value); total.value = filtered.value.length; lastPage.value = 1; loading.value = false; return; }
  if (restrictedAdmin.value) { reports.value = []; notices.value = []; stats.value = { total: 0, active: 0, pending: 0, responding: 0, resolved: 0 }; total.value = 0; loading.value = false; return; }
  refreshing = true;
  try {
    const params = new URLSearchParams({ page: String(page.value), ...(category.value ? { category: category.value } : {}), ...(status.value ? { status: status.value } : {}), ...(search.value ? { search: search.value } : {}) });
    const endpoint = view.value === 'mine' ? '/api/reports/mine' : user.value?.role === 'admin' ? '/api/admin/reports' : '/api/reports';
    if (view.value === 'mine' && !user.value) { reports.value = []; return; }
    const options = signal ? { signal } : undefined;
    const [catalog, counts, list] = await Promise.all([
      signal ? null : api<{ categories: Category[]; departments: Department[] }>('/api/catalog'),
      api<Stats>(user.value?.role === 'admin' ? '/api/admin/stats' : '/api/stats', options),
      api<Page>(`${endpoint}?${params}`, options),
    ]);
    if (version !== generation || signal?.aborted) return;
    if (!counts || !(['total', 'active', 'pending', 'responding', 'resolved'] as const).every(key => Number.isSafeInteger(counts[key]) && counts[key] >= 0)
      || (!signal && (!Array.isArray(catalog?.categories) || !Array.isArray(catalog?.departments))) || !Array.isArray(list?.data)
      || !Number.isSafeInteger(list?.meta?.total) || !Number.isSafeInteger(list?.meta?.last_page)) {
      throw new Error('The municipal server returned incomplete dashboard data. Please retry or contact the administrator.');
    }
    if (catalog) { categories.value = catalog.categories; departments.value = catalog.departments; }
    stats.value = counts;
    if (JSON.stringify(reports.value) !== JSON.stringify(list.data)) reports.value = list.data;
    total.value = list.meta.total;
    lastPage.value = list.meta.last_page;
    synced.value = new Date().toLocaleTimeString('en-PH', { timeZone: 'Asia/Manila', hour: '2-digit', minute: '2-digit' });
    error.value = '';
    if (!signal) void refreshNotices();
  } catch (e) {
    if (!signal && version === generation) error.value = (e as Error).message;
    return false;
  } finally {
    if (version === generation) { refreshing = false; loading.value = false; }
  }
}
const viewingReports = () => ['overview', 'map', 'reports', 'mine'].includes(view.value);
const pollReportsNow = useVisiblePolling(signal => refresh(true, signal), () => user.value ? 8000 : 30000,
  () => viewingReports() && !demo.value && !restrictedAdmin.value);
watch(connectionStatus, (status, previous) => {
  if (status === 'connected' && ['offline', 'server-unavailable'].includes(previous) && !demo.value) {
    // A successful health check only proves the API is reachable; it does not
    // clear a failed dashboard request. Refresh immediately after recovery,
    // even when the user has navigated away from a report view.
    if (viewingReports()) pollReportsNow();
    else void refresh(true);
  }
});
function navigate(next: View) { if (restrictedAdmin.value && !['settings', 'profile', 'guide', 'download'].includes(next)) next = 'settings'; if (next === 'activity') { openNotifications(); return; } if (next === 'reports' && user.value?.role !== 'admin') next = 'map'; const retainMapFilters = ['overview', 'map'].includes(view.value) && ['overview', 'map'].includes(next); if (((next === 'mine') && !demo.value || next === 'profile') && !user.value) { pendingView.value = next; modal.value = 'auth'; mobileNav.value = false; return; } if (['cms', 'analytics', 'users', 'activity-logs'].includes(next) && user.value?.role !== 'admin') return; if (user.value?.role === 'admin' && ['mine', 'activity'].includes(next)) return; view.value = next; const url = new URL(location.href); url.searchParams.delete('news'); if (next === 'overview') url.searchParams.delete('view'); else url.searchParams.set('view', next); if (url.href !== location.href) history.pushState(null, '', url); if (!retainMapFilters) { page.value = 1; search.value = ''; category.value = ''; status.value = ''; } mobileNav.value = false; if (['overview', 'map', 'reports', 'mine', 'activity'].includes(next)) void refresh(); void nextTick(() => { window.scrollTo(0, 0); document.getElementById('main-content')?.focus({ preventScroll: true }); }); }
function cancelAuth() { pendingMfa.value = null; recoveryLink.value = null; modal.value = null; pendingReport.value = false; pendingView.value = null; }
function startReport() { if (user.value?.role === 'admin') return; assistanceNeeded.value = false; try { sessionStorage.removeItem('munialert-report-urgency'); } catch {} modal.value = 'emergency'; }
async function proceedReport(urgent: boolean) { assistanceNeeded.value = urgent; try { sessionStorage.setItem('munialert-report-urgency', JSON.stringify({ urgent, expires: Date.now() + 900000 })); } catch {} if (!user.value && !demo.value) { pendingReport.value = true; modal.value = 'auth'; } else if (demo.value) modal.value = 'report'; else await verifiedReport(); }
async function verifiedReport() { const account = user.value?.id; try { const state = await loadVerification(); if (user.value?.id !== account) return; if (state.can_report) modal.value = 'report'; else { modal.value = null; navigate('settings'); notify('Verify your email and accept the current policies in Settings before reporting. ID verification is optional.', 'info'); } } catch (e) { if (user.value?.id === account) notify((e as Error).message, 'error'); } }
let noticeLoading = false;
async function refreshNotices(signal?: AbortSignal) {
  if (!user.value || restrictedAdmin.value || demo.value || noticeLoading) return;
  const { id, role } = user.value;
  noticeLoading = true;
  try {
    const inbox = await api<Notice[]>('/api/notifications', signal ? { signal } : undefined);
    if (!signal?.aborted && user.value?.id === id && user.value.role === role) {
      const read = new Map(notices.value.map(notice => [notice.id, notice.read_at]));
      notices.value = inbox.map(notice => ({ ...notice, read_at: notice.read_at ?? read.get(notice.id) ?? null }));
      inboxReady.value = true;
    }
  } catch { return false; }
  finally { noticeLoading = false; }
}
useVisiblePolling(refreshNotices, () => user.value?.role === 'admin' ? 5000 : 8000,
  () => !!user.value && !restrictedAdmin.value && !demo.value);
function openNotifications() { if (restrictedAdmin.value) { navigate('settings'); return; } mobileNav.value = false; noticesOpen.value = true; void refreshNotices(); }
function signInForNotices() { noticesOpen.value = false; pendingView.value = 'activity'; modal.value = 'auth'; }
function clearReportSnapshot(clearFilters = false) { generation++; refreshing = false; inboxReady.value = false; noticesOpen.value = false; noticeBusy.value = false; reports.value = []; stats.value = { total: 0, active: 0, pending: 0, responding: 0, resolved: 0 }; notices.value = []; selected.value = null; total.value = 0; lastPage.value = 1; page.value = 1; loading.value = true; if (clearFilters) { search.value = ''; category.value = ''; status.value = ''; } }
async function signedIn(value: User, registered = false) { if (user.value?.id !== value.id || user.value?.role !== value.role) clearReportSnapshot(); user.value = value; demo.value = false; if (value.role === 'admin') view.value = restrictedAdmin.value ? 'settings' : 'overview'; if (pendingReport.value && value.role === 'citizen') { try { const pending = JSON.parse(sessionStorage.getItem('munialert-report-urgency') || 'null'); assistanceNeeded.value = !!(pending?.expires > Date.now() && pending.urgent); } catch {} await verifiedReport(); } else { modal.value = null; if (registered && value.role === 'citizen' && view.value !== 'guide') navigate('settings'); } pendingReport.value = false; notify(`Welcome, ${value.name.split(' ')[0]}.`); const destination = pendingView.value; pendingView.value = null; if (destination && value.role === 'citizen') { navigate(destination); if (destination === 'activity') await refresh(); } else await refresh(); }
async function logout() { try { await unregisterDevice(); await api('/api/auth/logout', { method: 'POST' }); await clearToken(); clearAccountSecurity(); clearReportSnapshot(true); user.value = null; navigate('overview'); notify('You have been signed out.'); await refresh(); } catch (e) { notify((e as Error).message, 'error'); } }
function created(report?: Hazard) {
  modal.value = null;
  if (report) {
    notify(`${report.reference_number} submitted. You can track it in My reports.`);
    navigate('mine');
    selected.value = report;
  } else {
    notify('Your confirmation has been recorded.');
    void refresh();
  }
}
function toggleDemo(value: boolean) { demo.value = value; view.value = 'overview'; page.value = 1; const url = new URL(location.href); url.searchParams.delete('view'); url.searchParams.delete('news'); if (value) url.searchParams.set('demo', '1'); else url.searchParams.delete('demo'); history.replaceState(null, '', url); void refresh(); notify(value ? 'Demo workspace opened. Reports here are fictional.' : 'Live workspace opened.', 'info'); }
async function push() { pushBusy.value = true; try { await enablePush(notify); notify('Push notifications are enabled on this device.'); } catch (e) { notify((e as Error).message, 'error'); } finally { pushBusy.value = false; } }
async function markRead() { const id = user.value?.id; const role = user.value?.role; try { await api('/api/notifications/read', { method: 'PATCH' }); if (user.value?.id !== id || user.value?.role !== role) return; notices.value = notices.value.map(n => ({ ...n, read_at: new Date().toISOString() })); notify('All notifications marked as read.'); } catch (e) { notify((e as Error).message, 'error'); } }
async function openNotice(notice: Notice) {
  if (!user.value || noticeBusy.value) return;
  if (!/^[0-9a-f-]{36}$/i.test(notice.data.report_id || '')) { notify('This notification has no available report.', 'info'); return; }
  const id = user.value.id; const role = user.value.role; noticeBusy.value = true;
  try {
    const report = (await api<{ data: Hazard }>(`/api/reports/${notice.data.report_id}`)).data;
    if (user.value?.id !== id || user.value.role !== role || !noticesOpen.value) return;
    await api(`/api/notifications/${notice.id}/read`, { method: 'PATCH' });
    if (user.value?.id !== id || user.value.role !== role || !noticesOpen.value) return;
    notices.value = notices.value.map(item => item.id === notice.id ? { ...item, read_at: item.read_at || new Date().toISOString() } : item);
    noticesOpen.value = false; navigate(role === 'admin' ? 'reports' : 'mine'); selected.value = report;
  } catch (e) { if (user.value?.id === id) notify((e as Error).message, 'error'); } finally { noticeBusy.value = false; }
}
function exportCsv() { const escape = (value: string) => `"${(/^[=+@\-\t\r]/.test(value) ? "'" : '') + value.replaceAll('"', '""')}"`; const rows = [['Reference', 'Title', 'Barangay', 'Category', 'Status', 'Severity', 'Latitude', 'Longitude'], ...filtered.value.map(r => [r.reference_number, r.title, r.barangay, r.category.name, labels[r.status], r.severity, String(r.verified_latitude ?? r.selected_latitude), String(r.verified_longitude ?? r.selected_longitude)])]; const url = URL.createObjectURL(new Blob(['\uFEFF' + rows.map(row => row.map(escape).join(',')).join('\r\n')], { type: 'text/csv;charset=utf-8' })); const a = document.createElement('a'); a.href = url; a.download = `munialert-${demo.value ? 'demo-' : ''}reports.csv`; a.click(); URL.revokeObjectURL(url); notify('Report page prepared for download.'); }
async function refreshReports() { await refresh(); if (!error.value) notify(demo.value ? 'Demo reports refreshed.' : 'Reports refreshed.'); }
function verificationRequired(event: Event) { if ((event as CustomEvent).detail?.account_id !== user.value?.id) return; user.value!.account_ready = false; clearReportSnapshot(true); modal.value = null; loading.value = false; navigate('settings'); }
function expired() { if (!user.value) return; clearAccountSecurity(); notify('Your session has expired. Sign in again to manage your reports.', 'info'); clearReportSnapshot(true); pendingView.value = null; user.value = null; modal.value = null; pendingReport.value = false; if (view.value !== 'download') view.value = 'overview'; void refresh(); }
function restoreView(refreshData: unknown = true) {
  const query = new URLSearchParams(location.search);
  const requested = query.has('news') ? 'news' : query.get('view') || 'overview';
  if (requested === 'activity') { const url = new URL(location.href); url.searchParams.delete('view'); history.replaceState(null, '', url); view.value = 'overview'; openNotifications(); if (refreshData !== false) void refresh(); return; }
  const next = requested === 'reports' && user.value?.role !== 'admin' ? 'map' : requested;
  if (next !== requested) { const url = new URL(location.href); url.searchParams.set('view', next); history.replaceState(null, '', url); }
  const allowed = ['guide', 'settings', 'profile'].includes(next) || navigation.value.some(item => item.id === next);
  const requiresLogin = ['mine', 'activity', 'profile'].includes(next);
  view.value = allowed && (!requiresLogin || user.value || demo.value) ? next as View : 'overview';
  mobileNav.value = false; page.value = 1;
  if (refreshData !== false) void refresh();
}
watch([search, category, status], () => { clearTimeout(filterTimer); page.value = 1; filterTimer = setTimeout(() => void refresh(), 350); });
onMounted(async () => {
  window.addEventListener('account-verification-required', verificationRequired);
  window.addEventListener('session-expired', expired);
  window.addEventListener('popstate', restoreView);
  if (!demo.value) { try { user.value = await api<User>('/api/auth/me'); } catch {} }
  restoreView(false);
  if (restrictedAdmin.value && view.value !== 'download') view.value = 'settings';
  void loadMunicipalSettings().catch(() => {});
  await refresh();
});
onBeforeUnmount(() => {
  generation++;
  clearTimeout(filterTimer);
  window.removeEventListener('account-verification-required', verificationRequired);
  window.removeEventListener('session-expired', expired);
  window.removeEventListener('popstate', restoreView);
});

return { inboxReady,noticesOpen,noticeBusy,assistanceNeeded,openNotifications,signInForNotices,proceedReport,view,mobileNav,demo,user,reports,categories,departments,stats,notices,loading,online,error,search,category,status,page,lastPage,total,modal,selected,pendingReport,synced,pushBusy,municipality,navigation,heading,filtered,urgent,unread,metricCards,municipalSettings,notify,refresh,navigate,startReport,cancelAuth,signedIn,logout,created,toggleDemo,push,markRead,openNotice,exportCsv,refreshReports };
}
