<script setup lang="ts">
import DataTable from '../components/DataTable.vue';
import FormSelect from '../components/FormSelect.vue';
import FormInput from '../components/FormInput.vue';
import { defineAsyncComponent, onMounted, onBeforeUnmount, ref, watch, nextTick, computed } from 'vue';
import { ShieldCheck, Bell, CircleHelp, ArrowUpRight, Plus, Search, Menu, ChevronRight, ChevronLeft, Download, RefreshCw, MapPin, ArrowRight, TriangleAlert, CheckCircle2, X, SlidersHorizontal, Building2 as BuildingIcon, ClipboardList, House, Map as MapIcon, Settings } from '@lucide/vue';
import { adminSounds, enableAdminSounds, setSoundPromptHidden } from '../services/adminSounds';
import { useAdminReportAlerts } from '../composables/useAdminReportAlerts';
import { labels, relativeTime, acceptedStatuses } from '../types';
import AccessibilityPanel from '../components/AccessibilityPanel.vue';
import SettingsPanel from '../components/SettingsPanel.vue';
import AdminAccountsPanel from '../components/AdminAccountsPanel.vue';
import DownloadView from './DownloadView.vue';
import EmergencyFirst from '../components/EmergencyFirst.vue';
import NotificationPanel from '../components/NotificationPanel.vue';
import { API_SERVER_URL } from '../config/api';
import { usePageMotion } from '../composables/usePageMotion';
import AnimatedNumber from '../components/AnimatedNumber.vue';
import identity from '../config/identity.json';
const UserGuide = defineAsyncComponent(() => import('../components/UserGuide.vue'));
const FeatureTour = defineAsyncComponent(() => import('../components/FeatureTour.vue'));
const touring = ref(false); const tourButton = ref<HTMLButtonElement>();
async function closeTour() { touring.value = false; await nextTick(); tourButton.value?.focus(); }
async function startTour() { navigate('overview'); await nextTick(); touring.value = true; }
import { useDashboard } from '../composables/useDashboard';
import WorkspaceHeader from '../components/WorkspaceHeader.vue';
import InfoTooltip from '../components/InfoTooltip.vue';
import ConnectionBanner from '../components/ConnectionBanner.vue';
import AuthForm from '../components/AuthForm.vue';
import ReportForm from '../components/ReportForm.vue';
import ReportDetail from '../components/ReportDetail.vue';
import ReportCards from '../components/ReportCards.vue';
import ReportReviewActions from '../components/ReportReviewActions.vue';
import NewsPostComposer from '../components/NewsPostComposer.vue';
import ActivityLogsPanel from '../components/ActivityLogsPanel.vue';
import type { Hazard } from '../types';
import HazardIcon from '../components/HazardIcon.vue';
import MapControls from '../components/MapControls.vue';
const mapView = ref<{ zoomTo: (level: number) => void; fitReports: () => void; fitServiceArea: () => void }>();
const mapZoom = ref(12.5);
import AdminCms from '../components/AdminCms.vue';
const IncidentAnalytics = defineAsyncComponent(() => import('../components/IncidentAnalytics.vue'));
import ProfilePanel from '../components/ProfilePanel.vue';
import NewsFeed from '../components/NewsFeed.vue';
import ConfirmDialog from '../components/ConfirmDialog.vue';
const confirmLogout = ref(false); const confirmCancel = ref(false); const philippineTime = ref(''); const currentTime = ref(new Date()); let clockTimer: ReturnType<typeof setInterval>;
function updateClock() { currentTime.value = new Date(); philippineTime.value = new Intl.DateTimeFormat('en-PH', { timeZone: 'Asia/Manila', weekday: 'short', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit', second: '2-digit' }).format(new Date()) + ' PHT'; }
onMounted(() => { updateClock(); clockTimer = setInterval(updateClock, 1000); }); onBeforeUnmount(() => clearInterval(clockTimer));
const HazardMap = defineAsyncComponent(() => import('../components/HazardMap.vue'));
const { staff,fieldStaff,queueLabel,inboxReady,noticesOpen,noticeBusy,assistanceNeeded,openNotifications,signInForNotices,proceedReport,view,mobileNav,demo,user,reports,categories,departments,stats,notices,loading,online,error,search,category,status,page,lastPage,total,modal,selected,pendingReport,synced,pushBusy,municipality,navigation,heading,filtered,urgent,unread,metricCards,municipalSettings,notify,refresh,navigate,startReport,cancelAuth,signedIn,logout,created,toggleDemo,push,markRead,openNotice,exportCsv,refreshReports } = useDashboard();
useAdminReportAlerts(user, notices, demo, inboxReady);
const greeting = computed(() => {
  const hour = Number(new Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Manila', hour: '2-digit', hourCycle: 'h23' }).format(currentTime.value));
  return hour >= 5 && hour < 12 ? 'Magandang umaga' : hour >= 12 && hour < 18 ? 'Magandang hapon' : 'Magandang gabi';
});
const composingReport = ref<Hazard | null>(null);
watch(() => user.value?.id, () => { composingReport.value = null; });
function finishPost() { composingReport.value = null; void refresh(true); }
const pageInfo = computed(() => {
  if (fieldStaff.value) return user.value?.role === 'responder' ? 'Open an assigned incident for directions and response updates.' : 'Open a report from your barangay, visit the site when safe and record what you find.';
  if (!staff.value && ['overview', 'map', 'reports'].includes(view.value)) return 'Only hazards fact-checked and accepted by the municipality appear here. Track your private submissions in My reports.';
  return ({ overview: 'Monitor municipal hazards, review submissions and coordinate response.', map: 'Use filters to explore incident locations. The map shows the currently loaded page of reports.', reports: 'Review private submissions, verify evidence and record municipal response before publishing news.', mine: 'All your submissions, including pending, accepted and rejected reports. Select one to view its history.', news: 'Read updates explicitly reviewed and published by the municipality. Acceptance alone does not publish a news post.', cms: 'Manage approved offices, hazard routing, map defaults, agency contacts and achievement definitions.', profile: 'Manage your account and track achievements earned from accepted reports.', analytics: 'Explore report totals by hazard type and Philippine date. Exports use your applied filters.', users: 'View administrator accounts and create accounts for authorized municipal staff.', settings: 'Manage reading preferences, account security and notification sounds.', guide: 'Search the bundled citizen and administrator instructions or launch the guided tour.', activity: 'Your private municipal response updates.', 'activity-logs': 'Review recorded account and municipal actions by actor, action or Philippine date.' } as Record<string, string>)[view.value] || '';
});
const readingOpen = ref(false);
const filterLabels = computed(() => (staff.value && user.value?.role !== 'responder') || view.value === 'mine' ? labels : Object.fromEntries(Object.entries(labels).filter(([status]) => acceptedStatuses.includes(status as keyof typeof labels))));
const mainContent = ref<HTMLElement | null>(null);
usePageMotion(mainContent, view);
const background = computed(() => municipalSettings.value.dashboard_background ? API_SERVER_URL + municipalSettings.value.dashboard_background : '');
const headerProps = computed(() => ({ section: view.value === 'guide' ? 'Settings / Guide' : navigation.value.find(item => item.id === view.value)?.label || heading.value, time: philippineTime.value, demo: demo.value, admin: user.value?.role === 'admin', unread: unread.value, name: user.value?.name, roleLabel: user.value?.role === 'barangay_official' ? 'Barangay Official' : user.value?.role === 'responder' ? 'Emergency Responder' : undefined, initial: user.value?.name.charAt(0).toUpperCase() || 'G' }));
const headerActions = { settings: () => navigate('settings'), notifications: openNotifications, profile: () => navigate('profile'), logout: () => { confirmLogout.value = true; }, account: () => { modal.value = 'auth'; } };
const compactQuery = window.matchMedia('(max-width: 1023px)');
const compact = ref(compactQuery.matches);
let drawerOverflow = '';
function updateCompact() { compact.value = compactQuery.matches; if (!compact.value) mobileNav.value = false; }
onMounted(() => compactQuery.addEventListener('change', updateCompact));
onBeforeUnmount(() => { compactQuery.removeEventListener('change', updateCompact); if (mobileNav.value) document.body.style.overflow = drawerOverflow; });
watch(mobileNav, async open => {
  if (open) { drawerOverflow = document.body.style.overflow; document.body.style.overflow = 'hidden'; }
  else document.body.style.overflow = drawerOverflow;
  await nextTick();
  if (open) document.querySelector<HTMLButtonElement>('.sidebar nav button')?.focus();
  else if (compact.value && !modal.value && !selected.value && !readingOpen.value) document.querySelector<HTMLButtonElement>('.nav-more')?.focus();
});
watch(modal, value => { if (value) mobileNav.value = false; });
</script>
<template>
  <ConnectionBanner :demo="demo" />
  <div class="app-layout" @keydown.esc="mobileNav = false">
    <a class="skip-link" href="#main-content">Skip to main content</a>
    <button v-if="mobileNav" class="sidebar-backdrop" aria-label="Close navigation" @click="mobileNav = false"></button>
    <aside id="workspace-navigation" aria-label="Workspace navigation" :inert="compact && !mobileNav" class="sidebar" :class="{ open: mobileNav }"><a class="brand" href="/" @click.prevent="navigate('overview')"><div class="brand-icon"><ShieldCheck :size="29" /></div><div><strong>{{ identity.name }}<span>.</span></strong><small>{{ identity.subtitle }}</small></div></a><span class="nav-caption">WORKSPACE</span><nav><button v-for="item in navigation" :key="item.id" :aria-current="view === item.id ? 'page' : undefined" :class="{ active: view === item.id }" @click="navigate(item.id)"><component :is="item.icon" :size="20" /><span>{{ item.label }}</span><span v-if="item.id === 'reports' && stats.active" class="nav-count">{{ stats.active }}</span></button></nav></aside>
    <div class="main-shell" :inert="compact && mobileNav"><WorkspaceHeader v-if="compact" v-bind="headerProps" v-on="headerActions" />
    <main id="main-content" ref="mainContent" :class="{ 'has-dashboard-background': view === 'overview' && background }" tabindex="-1">
      <div v-if="view === 'overview' && background" class="dashboard-backdrop" :style="{ backgroundImage: `url(${background})` }" aria-hidden="true"></div>
      <div v-if="demo" class="demo-banner"><span><strong>Demo workspace</strong> · Fictional reports for exploring the interface. No reports are sent.</span><button @click="toggleDemo(false)">Exit preview <X :size="14" /></button></div>
      <section class="page-heading"><div><div v-if="view !== 'download'" class="eyebrow workspace-eyebrow">{{ heading }}</div><div class="heading-with-info"><h1>{{ view === 'overview' ? `${greeting}, ${user?.name.split(' ')[0] || 'ka-bayan'}!` : heading }}</h1><InfoTooltip v-if="view !== 'download'" :label="`About ${heading.toLowerCase()}`" :text="pageInfo" /></div><p v-if="view === 'overview'" class="dashboard-municipality"><BuildingIcon :size="18" aria-hidden="true" /><strong>{{ municipality }}</strong><span>{{ staff ? 'Incident operations workspace' : 'Community safety workspace' }}</span></p></div><div class="heading-tools"><WorkspaceHeader v-if="!compact" v-bind="headerProps" v-on="headerActions" /><button v-if="view !== 'download' && !staff" class="button primary report-button" @click="startReport"><Plus :size="19" />Report a hazard</button></div></section>
      <p v-if="view === 'reports' && fieldStaff" class="notice neutral">{{ user?.role === 'barangay_official' ? `Barangay ${user.assigned_barangay} · Open a report to see the incident location and record your on-site findings.` : 'Open an assignment to get directions or let the municipality know you are responding.' }}</p>
      <div v-if="user?.role === 'admin' && user.account_ready !== false && !demo && !adminSounds.promptHidden" class="admin-sound-banner">
        <span>{{ adminSounds.enabled && adminSounds.ready ? 'Hazard sound alerts are enabled' : 'Enable sound to hear new hazard reports' }}</span>
        <div class="admin-sound-actions">
          <button type="button" class="button secondary" @click="enableAdminSounds">{{ adminSounds.enabled && adminSounds.ready ? 'Sound enabled' : 'Enable sound alerts' }}</button>
          <button type="button" class="button secondary" aria-label="Hide sound alert prompt" @click="setSoundPromptHidden(true)">Hide</button>
        </div>
      </div>
      <div v-if="error" class="server-error" role="alert"><TriangleAlert :size="23" /><div><strong>Unable to load dashboard</strong><p>{{ error }}</p></div><button class="button secondary" @click="refreshReports()">Retry</button><button class="text-button" @click="toggleDemo(true)">Explore demo</button></div>

      <template v-if="view === 'overview'"><section class="metrics"><article v-for="card in metricCards" :key="card.label" class="metric-card"><div class="metric-top"><span class="metric-label">{{ card.label }}<InfoTooltip :label="`About ${card.label.toLowerCase()}`" :text="card.detail" /></span><div class="metric-icon" :class="card.color"><component :is="card.icon" :size="19" /></div></div><div class="metric-value"><span v-if="loading" aria-label="Loading count">—</span><AnimatedNumber v-else rolling :value="card.value" :minimum-digits="2" /><span v-if="card.color === 'green'" class="tiny-check"><CheckCircle2 :size="14" />Community impact</span></div></article></section></template>
      <IncidentAnalytics v-if="view === 'overview' && user?.role === 'admin'" :categories="categories" /><template v-if="['overview', 'map', 'reports', 'mine'].includes(view)">
        <section class="filter-bar" aria-label="Report filters"><div class="search-field"><Search :size="18" /><FormInput v-model="search" aria-label="Search reports" placeholder="Search reports, locations, or reference number…" /><button v-if="search" class="icon-button" aria-label="Clear search" @click="search = ''"><X :size="15" /></button></div><div class="filter-selects"><SlidersHorizontal :size="16" /><FormSelect v-model="category" aria-label="Filter by category"><option value="">All categories</option><option v-for="item in categories" :key="item.id" :value="item.id">{{ item.name }}</option></FormSelect><FormSelect v-model="status" aria-label="Filter by status"><option value="">All statuses</option><option v-for="(label, value) in filterLabels" :key="value" :value="value">{{ label }}</option></FormSelect><button class="icon-button refresh-button" aria-label="Refresh reports" :disabled="loading" @click="refreshReports()"><RefreshCw :size="17" :class="{ spin: loading }" /></button></div></section>
        <div v-if="search || category || status" class="filter-summary"><span role="status">{{ loading ? 'Finding reports?' : `${total} matching reports` }}</span><button class="text-button" @click="search = ''; category = ''; status = ''">Clear filters</button></div>
        <section v-if="view === 'overview' || view === 'map'" class="map-section" :class="{ expanded: view === 'map' }"><div class="map-panel"><div class="panel-heading"><div><h2>Hazard map <span class="pill">{{ filtered.length }} on this page</span><InfoTooltip label="About the hazard map" text="A view of reported hazards in your community. Map counts and filters apply to the currently loaded page." /></h2></div><button class="text-button" @click="navigate(view === 'map' ? 'overview' : 'map')">{{ view === 'map' ? 'Dashboard' : 'Expand map' }}<ArrowUpRight :size="15" /></button></div><MapControls :categories="categories" :category="category" :visible="filtered.length" :total="total" :loading="loading" :zoom="mapZoom" @category="category = $event" @fit="mapView?.fitReports(); notify('Map fitted to the reports on this page.', 'info')" @area="mapView?.fitServiceArea(); notify('Map returned to the Basista area.', 'info')" @zoom="mapView?.zoomTo($event)" /><div class="dashboard-map"><HazardMap ref="mapView" :reports="filtered" @select="selected = $event" @zoom="mapZoom = $event" /></div><div class="map-footer"><div class="map-note" role="status"><span class="map-note-dot"></span>{{ demo ? 'Demonstration locations' : staff ? 'Private incident locations' : 'Approximate public areas' }}</div><div class="map-legend"><span><i class="critical"></i>Critical</span><span><i class="high"></i>High</span><span><i class="moderate"></i>Moderate / low</span><span><i class="resolved"></i>Resolved</span></div><p class="map-service-area">Basista, Pangasinan · 13 barangays</p></div><div v-if="view === 'map' && lastPage > 1" class="map-pagination"><span>Map page {{ page }} / {{ lastPage }}</span><button type="button" class="button secondary" :disabled="page <= 1 || loading" @click="page--; refresh()">Previous map page</button><button type="button" class="button secondary" :disabled="page >= lastPage || loading" @click="page++; refresh()">Next map page</button></div></div><aside v-if="view === 'overview'" class="attention-panel"><div class="panel-heading"><div><h2>Needs attention</h2><p>Recent active reports</p></div><span class="orange-dot"></span></div><div v-if="!urgent.length" class="small-empty"><ShieldCheck :size="29" /><strong>{{ loading ? 'Loading reports…' : 'No active reports to show' }}</strong><p>New reports will appear here.</p></div><button v-for="report in urgent" :key="report.id" class="attention-report" @click="selected = report"><div class="attention-top"><span class="category-icon" :class="report.category.id"><HazardIcon :category="report.category.id" :size="19" /></span><span class="severity" :class="report.severity">{{ report.severity }}</span></div><h3>{{ report.title }}</h3><p><MapPin :size="13" />{{ report.barangay }}</p><div class="attention-foot"><span class="status" :class="report.status">{{ labels[report.status] }}</span><small>{{ relativeTime(report.created_at) }}</small></div></button><button class="view-all" @click="navigate(staff ? 'reports' : 'map')">{{ staff ? 'View all reports' : 'View hazard map' }}<ArrowRight :size="16" /></button></aside></section>
        <section v-if="view !== 'map'" class="reports-panel" :aria-busy="loading"><div class="panel-heading"><div><h2>{{ view === 'mine' ? 'Your submitted reports' : fieldStaff ? queueLabel : user?.role === 'admin' ? 'Recent reports' : 'Verified hazards' }} <span class="pill">{{ total }}</span><InfoTooltip label="About the report list" :text="view === 'mine' ? 'All your submissions, including pending, accepted and rejected reports. Select one to view its history.' : 'Select a report to view its available details. Use the category, status and search filters to narrow this list.'" /></h2></div><button class="button secondary small" :disabled="!filtered.length" @click="exportCsv"><Download :size="15" />Export page</button></div><div v-if="!filtered.length" class="empty-state"><ClipboardList :size="34" /><h3>{{ loading ? 'Loading reports…' : 'No reports found' }}</h3><p>{{ search || category || status ? 'Try another search or clear your filters.' : user?.role === 'responder' ? 'Verified incidents will appear when Municipal Admin assigns them to you.' : user?.role === 'barangay_official' ? 'New reports from your assigned barangay will appear here.' : 'Reports will appear here when submitted to your municipality.' }}</p><button v-if="!loading && !online && !demo" class="button secondary" @click="toggleDemo(true)">Explore the demo workspace</button></div><template v-else><ReportCards :review-actions="view === 'reports' && user?.role === 'admin' && !demo" :track-actions="view === 'mine' && !!user && !demo" @compose="composingReport = $event" :reports="filtered.slice(0, view === 'overview' ? 5 : 100)" @select="selected = $event" /><DataTable :rows="filtered.slice(0, view === 'overview' ? 5 : 100)" :columns="[{ label: 'HAZARD DETAILS' }, { label: 'LOCATION' }, { label: 'PRIORITY' }, { label: 'STATUS' }, { label: 'REPORTED' }, { label: view === 'reports' ? 'ACTIONS' : 'Open report', hidden: view !== 'reports' }]"><template #row="{ row: report }"><td><button class="table-report" @click="selected = report"><span class="category-icon" :class="report.category.id"><HazardIcon :category="report.category.id" /></span><span><strong>{{ report.title }}</strong><small>{{ report.reference_number }} <span>·</span> {{ report.category.name }}</small></span></button></td><td><div class="table-location"><MapPin :size="14" />{{ report.barangay }}</div></td><td><span class="severity" :class="report.severity">{{ report.severity }}</span><small v-if="staff && report.assistance_needed" class="queue-urgency">Immediate help requested</small></td><td><span class="status" :class="report.status">{{ labels[report.status] }}</span><small v-if="report.field_check && !report.fact_checked_at" class="queue-urgency">Field check recorded</small></td><td class="muted nowrap">{{ relativeTime(report.created_at) }}</td><td><ReportReviewActions v-if="view === 'reports' && user?.role === 'admin' && !demo" :report="report" @view="selected = report" @compose="composingReport = report" /><button v-else class="icon-button" :aria-label="`Open ${report.reference_number}`" @click="selected = report"><ChevronRight :size="17" /></button></td></template></DataTable></template><footer class="table-footer"><span>Showing {{ Math.min(filtered.length, view === 'overview' ? 5 : 100) }} reports{{ demo ? ' · Demo data' : '' }}</span><button v-if="view === 'overview'" class="text-button" @click="navigate(staff ? 'reports' : 'map')">{{ staff ? 'View all reports' : 'View hazard map' }} <ArrowRight :size="15" /></button><div v-else class="pagination"><button class="icon-button" :disabled="page <= 1" aria-label="Previous page" @click="page--; refresh()"><ChevronLeft :size="17" /></button><span>{{ page }} / {{ lastPage }}</span><button class="icon-button" :disabled="page >= lastPage" aria-label="Next page" @click="page++; refresh()"><ChevronRight :size="17" /></button></div></footer></section>
      </template>

      <ActivityLogsPanel v-if="view === 'activity-logs' && user?.role === 'admin' && user.account_ready !== false" :key="user.id" />
      <AdminAccountsPanel v-if="view === 'users' && user?.role === 'admin' && user.account_ready !== false" :key="user.id" :account-id="user.id" />
      <section v-if="view === 'settings'"><SettingsPanel @verification="(id, ready, verified) => { if (user?.id === id) { const changed = user.account_ready !== ready; user.account_ready = ready; user.identity_verified = verified; user.account_verified = verified; if (changed) refresh(); } }" :user="user" :categories="categories" @reading="readingOpen = true" @guide="navigate('guide')" @sign-in="modal = 'auth'" /></section><section v-if="view === 'guide'"><button type="button" class="button secondary" @click="navigate('settings')">Back to settings</button><UserGuide :user="user" @tour="startTour" @report="startReport" @review="navigate('reports')" /></section>
      <section v-if="view === 'analytics' && user?.role === 'admin'"><IncidentAnalytics :categories="categories" /></section>
      <section v-if="view === 'cms' && user?.role === 'admin'"><AdminCms @changed="refresh()" /></section>
      <section v-if="view === 'profile' && user"><ProfilePanel :user="user" @updated="user = $event" /></section>
      <DownloadView v-if="view === 'download'" />
      <section v-if="view === 'news'"><NewsFeed :user="user" :demo="demo" @sign-in="modal = 'auth'" /></section>
      <section v-if="view === 'overview' && user?.role !== 'admin' && municipalSettings.hotlines.length" class="hotlines-card"><h2>Emergency hotlines</h2><p>Call directly if someone is in immediate danger.</p><div><a v-for="line in municipalSettings.hotlines" :key="line.name" :href="`tel:${line.number}`">{{ line.name }} ? {{ line.number }}</a></div></section>
      <footer class="page-footer"><span><ShieldCheck :size="14" />Built for a safer, more connected community.</span><span>{{ demo ? 'Preview · No live incidents' : synced ? `Last synced ${synced}` : identity.name + ' - ' + identity.subtitle }}</span></footer>
    </main></div>
    <nav v-liquid-glass class="mobile-dock" aria-label="Quick navigation" :inert="mobileNav || !!modal || !!selected || confirmLogout || confirmCancel || touring || readingOpen || noticesOpen">
      <button :aria-current="view === 'overview' ? 'page' : undefined" @click="navigate('overview')"><House :size="21" /><span>Home</span></button>
      <button :aria-current="view === 'map' ? 'page' : undefined" @click="navigate('map')"><MapIcon :size="21" /><span>Map</span></button>
      <button v-if="!staff" class="dock-report" aria-label="Create hazard report" @click="startReport"><Plus :size="23" /><span>Report</span></button>
      <button v-else :aria-current="view === 'reports' ? 'page' : undefined" @click="navigate('reports')"><ClipboardList :size="21" /><span>{{ user?.role === 'responder' ? 'Assigned' : 'Review' }}</span></button>
      <button v-if="user?.role !== 'admin'" :aria-current="view === 'activity' ? 'page' : undefined" @click="openNotifications"><span class="dock-icon"><Bell :size="21" /><i v-if="unread" class="dock-unread"></i></span><span>Updates</span></button>
      <button v-else :aria-current="view === 'cms' ? 'page' : undefined" @click="navigate('cms')"><Settings :size="21" /><span>Manage</span></button>
      <button class="nav-more" aria-label="More navigation" aria-controls="workspace-navigation" :aria-expanded="mobileNav" @click="mobileNav = true"><Menu :size="21" /><span>More</span></button>
    </nav>
    <button v-if="view !== 'download' && !fieldStaff && !touring && !modal && !selected && !readingOpen && !noticesOpen && !mobileNav && !confirmLogout && !confirmCancel" type="button" ref="tourButton" class="floating-tour-button" aria-label="Start guided tour" title="Start guided tour" @click="startTour"><CircleHelp :size="25" aria-hidden="true" /><span>Help tour</span></button>
    <NotificationPanel v-if="noticesOpen" :notices="notices" :unread="unread" :admin="staff" :signed-in="!!user" :push-busy="pushBusy" :busy="noticeBusy" :demo="demo" @close="noticesOpen = false" @open="openNotice" @read-all="markRead" @push="push" @sign-in="signInForNotices" />
    <EmergencyFirst v-if="modal === 'emergency'" @close="modal = null" @proceed="proceedReport" />
    <AccessibilityPanel v-if="readingOpen" @close="readingOpen = false" />
    <FeatureTour v-if="touring" :admin="user?.role === 'admin'" @close="closeTour" @manual="touring = false; navigate('guide')" />
    <AuthForm v-if="modal === 'auth'" @close="cancelAuth" @success="signedIn" />
    <ReportForm v-if="modal === 'report'" :assistance-needed="assistanceNeeded" :categories="categories" :departments="departments" :demo="demo" @close="confirmCancel = true" @created="created" />
    <NewsPostComposer v-if="composingReport && user?.role === 'admin'" :initial="composingReport" @close="composingReport = null" @updated="finishPost" />
    <ReportDetail v-if="selected" :initial="selected" @close="selected = null" :user="user" :departments="departments" :demo="demo" @updated="refresh(true)" @deleted="selected = null; notify('Unverified report deleted.'); refresh()" />
    <ConfirmDialog v-if="confirmLogout" title="Sign out?" message="You will need to sign in again to manage reports and your profile." confirm-label="Sign out" @close="confirmLogout = false" @confirm="confirmLogout = false; logout()" />
    <ConfirmDialog v-if="confirmCancel" title="Discard this report?" message="Your unsent report and selected photos will be lost." danger confirm-label="Discard report" @close="confirmCancel = false" @confirm="confirmCancel = false; modal = null; notify('Unsent report discarded.', 'info')" />
  </div>
</template>
