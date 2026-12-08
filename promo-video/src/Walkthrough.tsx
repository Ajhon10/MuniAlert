import { Audio } from '@remotion/media';
import { TransitionSeries, linearTiming } from '@remotion/transitions';
import { fade } from '@remotion/transitions/fade';
import { AbsoluteFill, CanvasImage, Interactive, Sequence, interpolate, staticFile, useCurrentFrame, useVideoConfig } from 'remotion';
import { Mark } from './Visuals';

const ink = '#13372e';
const deep = '#112d28';
const paper = '#f4f0e2';
const accent = '#c3e48d';
const light = '#fdf8e8';
const easing = { extrapolateLeft: 'clamp', extrapolateRight: 'clamp' } as const;
const roles = ['Citizen', 'Barangay', 'Municipal', 'Responder'];

function SceneBase({ children, dark = false }: { children: React.ReactNode; dark?: boolean }) {
  const { width, height } = useVideoConfig();
  const landscape = width > height;
  return (
    <AbsoluteFill style={{ background: dark ? deep : paper, color: dark ? light : ink, fontFamily: 'Segoe UI, Arial, sans-serif', overflow: 'hidden' }}>
      <div style={{ position: 'absolute', inset: 0, backgroundImage: dark ? 'radial-gradient(#c3e48d24 1px, transparent 1px)' : 'radial-gradient(#315f4419 1px, transparent 1px)', backgroundSize: '27px 27px', maskImage: 'linear-gradient(122deg, transparent 35%, black 100%)' }} />
      <div style={{ position: 'absolute', top: landscape ? 59 : 101, left: 90, right: 90, display: 'flex', alignItems: 'center', justifyContent: 'space-between', fontSize: 27, fontWeight: 650 }}>
        <div style={{ display: 'flex', alignItems: 'center', gap: 14 }}><Mark light={dark} size={47} /><span>MuniAlert</span></div>
        <div style={{ color: dark ? '#cfe4d4' : '#426951' }}>Basista, Pangasinan</div>
      </div>
      {children}
      <div style={{ position: 'absolute', bottom: landscape ? 53 : 105, left: 90, right: 90, display: 'flex', justifyContent: 'space-between', color: dark ? '#cae3d3' : '#426951', fontSize: 25, fontWeight: 550 }}>
        <span>Emergency & public hazard reporting</span><span>Demonstration data</span>
      </div>
    </AbsoluteFill>
  );
}

function RolePath({ active }: { active: number }) {
  return (
    <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: 13, borderTop: '2px solid #4f6e5d65', paddingTop: 18 }}>
      {roles.map((role, index) => (
        <div key={role} style={{ fontSize: 26, fontWeight: index === active ? 750 : 600, color: index === active ? light : '#d0e0d2', display: 'flex', alignItems: 'center', gap: 8, whiteSpace: 'nowrap' }}>
          <span style={{ display: 'inline-block', width: index === active ? 15 : 10, height: index === active ? 15 : 10, borderRadius: 99, background: index === active ? accent : '#89ab94' }} />{role}
        </div>
      ))}
    </div>
  );
}

function Voice({ clip, name }: { clip: string; name: string }) {
  const { fps } = useVideoConfig();
  return <Audio name={name} src={staticFile('audio/walkthrough/' + clip + '.wav')} from={0.6 * fps} premountFor={fps} volume={0.95} />;
}

function StepArt({ image, caption }: { image: string; caption: string }) {
  const frame = useCurrentFrame();
  const { fps } = useVideoConfig();
  return (
    <Interactive.Div name="Screen capture and diagram annotation" style={{ width: '100%', height: '100%', boxSizing: 'border-box', position: 'relative', display: 'flex', flexDirection: 'column', minHeight: 0, padding: 24, gap: 15, borderRadius: 36, background: '#e2e8d7', boxShadow: '0 20px 50px #082a223a', opacity: interpolate(frame, [0, 0.35 * fps], [0, 1], easing), translate: interpolate(frame, [0, 0.45 * fps], ['0px 25px', '0px 0px'], easing) }}>
      <div style={{ display: 'flex', alignItems: 'center', gap: 8, fontSize: 22, color: ink, fontWeight: 700, letterSpacing: 1.25 }}><span style={{ width: 12, height: 12, borderRadius: 10, background: '#437e54' }} /> MUNIALERT INTERFACE</div>
      <div style={{ flex: 1, minHeight: 0, display: 'flex', justifyContent: 'center', alignItems: 'center', overflow: 'hidden', background: '#d4decb', borderRadius: 19 }}>
        <CanvasImage name="Synthetic test screen" src={staticFile(image)} premountFor={fps} style={{ display: 'block', width: '100%', height: '100%', objectFit: 'contain' }} />
      </div>
      <Interactive.Div name="Screen callout" style={{ background: '#1b4736', color: '#fff8e7', borderRadius: 15, padding: '14px 18px', display: 'flex', gap: 12, alignItems: 'center', fontSize: 28, lineHeight: 1.2, fontWeight: 700 }}><span style={{ color: accent }}>↳</span>{caption}</Interactive.Div>
    </Interactive.Div>
  );
}

type StepProps = { eyebrow: string; title: string; actions: readonly string[]; active: number; clip: string; children: React.ReactNode };
function Step({ eyebrow, title, actions, active, clip, children }: StepProps) {
  const { width, height } = useVideoConfig();
  const landscape = width > height;
  return (
    <SceneBase dark>
      <div style={{ position: 'absolute', left: 90, right: 90, top: landscape ? 157 : 213, bottom: landscape ? 127 : 206, display: 'grid', gridTemplateColumns: landscape ? '1.07fr 1fr' : '1fr', gridTemplateRows: landscape ? '1fr' : 'auto minmax(0, 1fr)', gap: landscape ? 64 : 32 }}>
        <div style={{ display: 'flex', flexDirection: 'column', alignItems: 'stretch', justifyContent: landscape ? 'center' : 'flex-start', minWidth: 0 }}>
          <Interactive.Div name="Role label" style={{ color: accent, fontSize: landscape ? 29 : 28, fontWeight: 750, letterSpacing: 2, textTransform: 'uppercase' }}>{eyebrow}</Interactive.Div>
          <Interactive.Div name="Scene title" style={{ marginTop: 10, fontSize: landscape ? 89 : 85, fontWeight: 780, letterSpacing: -3.7, lineHeight: 1.04 }}>{title}</Interactive.Div>
          <div style={{ marginTop: landscape ? 34 : 25, display: 'grid', gap: landscape ? 20 : 13 }}>
            {actions.map((action, index) => <div key={action} style={{ display: 'grid', gridTemplateColumns: '45px 1fr', gap: 12, color: light, alignItems: 'start', fontSize: landscape ? 40 : 42, lineHeight: 1.18 }}>
              <span style={{ display: 'grid', placeItems: 'center', width: 41, height: 41, marginTop: 4, borderRadius: 99, background: accent, color: ink, fontSize: 22, fontWeight: 750 }}>{index + 1}</span>
              <Interactive.Div name="Action instruction">{action}</Interactive.Div>
            </div>)}
          </div>
          <div style={{ marginTop: landscape ? 44 : 23 }}><RolePath active={active} /></div>
        </div>
        <div style={{ position: 'relative', minHeight: 0, minWidth: 0 }}>{children}</div>
      </div>
      <Voice clip={clip} name="Instruction narration" />
    </SceneBase>
  );
}

export function WalkthroughIntro() {
  const frame = useCurrentFrame();
  const { width, height, fps } = useVideoConfig();
  const landscape = width > height;
  return (
    <SceneBase>
      <div style={{ position: 'absolute', top: landscape ? 185 : 258, bottom: landscape ? 145 : 231, left: 90, right: 90, display: 'grid', gridTemplateColumns: landscape ? '1.12fr 0.88fr' : '1fr', gap: landscape ? 52 : 34, alignItems: 'center' }}>
        <div>
          <Interactive.Div name="Opening title" style={{ fontSize: landscape ? 123 : 115, lineHeight: 0.98, fontWeight: 800, letterSpacing: -7, opacity: interpolate(frame, [0, 0.6 * fps], [0, 1], easing) }}>Report a hazard.<br />Follow the response.</Interactive.Div>
          <div style={{ marginTop: 29, fontSize: 45, lineHeight: 1.25, color: '#355d49', fontWeight: 540 }}>One report connects residents and incident staff across Basista’s 13 barangays.</div>
        </div>
        <div style={{ borderRadius: 35, background: '#1b483a', padding: landscape ? 34 : 28, color: light, boxShadow: '0 24px 50px #1b483a28', display: 'grid', gap: 12 }}>
          {['Send the report', 'Check the site', 'Verify and assign', 'Respond and update'].map((item, index) => <div key={item} style={{ background: '#285342', borderRadius: 18, minHeight: landscape ? 97 : 91, padding: '13px 18px', display: 'flex', gap: 20, alignItems: 'center', fontSize: 35, fontWeight: 680, opacity: interpolate(frame, [0.2 * fps + index * 7, 0.65 * fps + index * 7], [0, 1], easing) }}>
            <span style={{ display: 'grid', placeItems: 'center', minWidth: 54, height: 54, borderRadius: 99, background: accent, color: ink, fontWeight: 780 }}>{index + 1}</span>{item}
          </div>)}
        </div>
      </div>
      <Voice clip="01-intro" name="Opening narration" />
    </SceneBase>
  );
}

export function CitizenScene() {
  const { fps } = useVideoConfig();
  return (
    <Step eyebrow="Citizen" title="Report what you saw" actions={['Open Report a hazard.', 'Add 1–3 safe photos and a description.', 'Choose the barangay, confirm the pin, and submit.']} active={0} clip="02-citizen">
      <Sequence name="Add incident photos" durationInFrames={7.2 * fps}><StepArt image="walkthrough/report.png" caption="Add hazard photos" /></Sequence>
      <Sequence name="Confirm the incident pin" from={7.2 * fps} premountFor={fps}><StepArt image="walkthrough/location.png" caption="Confirm the location, then submit" /></Sequence>
    </Step>
  );
}

export function BarangayScene() {
  return <Step eyebrow="Barangay Official" title="Check the incident site" actions={['Open Barangay reports.', 'Visit when safe and record what you found.', 'Tap Send field check.']} active={1} clip="03-barangay"><StepArt image="walkthrough/field.png" caption="Send field check to Municipal Admin" /></Step>;
}

export function MunicipalScene() {
  const { fps } = useVideoConfig();
  return (
    <Step eyebrow="Municipal Admin · MDRRMO Operations" title="Verify and assign" actions={['Open Review reports and check the evidence.', 'Verify or reject. Record a reason for an early urgent decision.', 'Assign a verified incident to a responder.']} active={2} clip="04-municipal">
      <Sequence name="Municipal factual review" durationInFrames={8 * fps}><StepArt image="walkthrough/verify.png" caption="Review findings and verify the incident" /></Sequence>
      <Sequence name="Choose the emergency responder" from={8 * fps} premountFor={fps}><StepArt image="walkthrough/assign.png" caption="Choose an Emergency Responder" /></Sequence>
    </Step>
  );
}

export function ResponderScene() {
  return <Step eyebrow="Emergency Responder" title="Respond and update" actions={['Open Assigned incidents and get directions.', 'Tap Mark as responding when you begin.', 'Add a note and mark the incident resolved.']} active={3} clip="05-response"><StepArt image="walkthrough/response.png" caption="Record what the crew is doing" /></Step>;
}

export function TrackScene() {
  return <Step eyebrow="Citizen follow-up" title="Follow your report" actions={['Open My reports or the notification bell.', 'Find the report by its reference number.', 'Check the status and response notes.']} active={0} clip="06-track"><StepArt image="walkthrough/tracking.png" caption="Find updates in your report timeline" /></Step>;
}

export function WalkthroughClosing() {
  const { width, height } = useVideoConfig();
  const landscape = width > height;
  return (
    <SceneBase>
      <div style={{ position: 'absolute', inset: landscape ? '176px 145px 130px' : '320px 90px 275px', display: 'grid', placeContent: 'center', justifyItems: 'center', textAlign: 'center', gap: 30 }}>
        <Mark size={landscape ? 110 : 151} />
        <Interactive.Div name="Closing title" style={{ fontSize: landscape ? 114 : 109, fontWeight: 800, letterSpacing: -5, lineHeight: 1 }}>Try MuniAlert</Interactive.Div>
        <Interactive.Div name="Guide call to action" style={{ fontSize: landscape ? 53 : 54, lineHeight: 1.28, fontWeight: 620 }}>Open Guide &amp; user manual</Interactive.Div>
        <div style={{ marginTop: 20, padding: '20px 24px', borderRadius: 20, background: '#175040', color: light, fontSize: 40, lineHeight: 1.24, fontWeight: 650 }}>Immediate danger? Call emergency services first.</div>
      </div>
      <Voice clip="07-closing" name="Closing narration" />
    </SceneBase>
  );
}

function MusicBed() {
  const frame = useCurrentFrame();
  const { fps, durationInFrames } = useVideoConfig();
  return <Audio name="Original instrumental" src={staticFile('audio/original-music.wav')} loop volume={interpolate(frame, [0, fps, durationInFrames - 1.5 * fps, durationInFrames], [0, 0.19, 0.19, 0], easing)} />;
}

export function Walkthrough() {
  const { fps } = useVideoConfig();
  return (
    <>
      <TransitionSeries>
        <TransitionSeries.Sequence name="Meet MuniAlert" durationInFrames={7 * fps} premountFor={fps}><WalkthroughIntro /></TransitionSeries.Sequence>
        <TransitionSeries.Transition presentation={fade()} timing={linearTiming({ durationInFrames: 0.5 * fps })} />
        <TransitionSeries.Sequence name="Citizen reporting" durationInFrames={15 * fps} premountFor={fps}><CitizenScene /></TransitionSeries.Sequence>
        <TransitionSeries.Transition presentation={fade()} timing={linearTiming({ durationInFrames: 0.5 * fps })} />
        <TransitionSeries.Sequence name="Barangay field check" durationInFrames={12 * fps} premountFor={fps}><BarangayScene /></TransitionSeries.Sequence>
        <TransitionSeries.Transition presentation={fade()} timing={linearTiming({ durationInFrames: 0.5 * fps })} />
        <TransitionSeries.Sequence name="Municipal decision and assignment" durationInFrames={14 * fps} premountFor={fps}><MunicipalScene /></TransitionSeries.Sequence>
        <TransitionSeries.Transition presentation={fade()} timing={linearTiming({ durationInFrames: 0.5 * fps })} />
        <TransitionSeries.Sequence name="Emergency response" durationInFrames={12 * fps} premountFor={fps}><ResponderScene /></TransitionSeries.Sequence>
        <TransitionSeries.Transition presentation={fade()} timing={linearTiming({ durationInFrames: 0.5 * fps })} />
        <TransitionSeries.Sequence name="Citizen tracking" durationInFrames={11 * fps} premountFor={fps}><TrackScene /></TransitionSeries.Sequence>
        <TransitionSeries.Transition presentation={fade()} timing={linearTiming({ durationInFrames: 0.5 * fps })} />
        <TransitionSeries.Sequence name="Guide and emergency reminder" durationInFrames={7 * fps} premountFor={fps}><WalkthroughClosing /></TransitionSeries.Sequence>
      </TransitionSeries>
      <MusicBed />
    </>
  );
}
