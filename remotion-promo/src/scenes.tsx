import React from "react";
import {
  Easing,
  interpolate,
  useCurrentFrame,
  useVideoConfig,
} from "remotion";
import { C, Camera, Reveal, Words, useEnter } from "./ui";

const clamp = { extrapolateLeft: "clamp", extrapolateRight: "clamp" } as const;
const H1: React.CSSProperties = { fontSize: 92, fontWeight: 800, lineHeight: 1.45 };
const H2: React.CSSProperties = { fontSize: 76, fontWeight: 800, lineHeight: 1.5 };
const SUB: React.CSSProperties = { fontSize: 48, fontWeight: 400, lineHeight: 1.6, opacity: 0.9 };

/* ---------- 1. آلاف الجزائريين يبحثون عبر Google ---------- */

const Typing: React.FC<{ readonly text: string; readonly start: number; readonly dur: number }> = ({
  text,
  start,
  dur,
}) => {
  const frame = useCurrentFrame();
  const { fps } = useVideoConfig();
  const chars = Array.from(text);
  const n = Math.round(
    interpolate(frame, [start * fps, (start + dur) * fps], [0, chars.length], clamp),
  );
  const caret = Math.floor(frame / 15) % 2 === 0;
  return (
    <span dir="rtl" style={{ fontSize: 44, color: "#202124" }}>
      {chars.slice(0, n).join("")}
      <span style={{ opacity: caret ? 1 : 0, color: "#4285f4" }}>|</span>
    </span>
  );
};

const GoogleLogo = () => (
  <div dir="ltr" style={{ fontSize: 130, fontWeight: 700, letterSpacing: -2, fontFamily: "Arial, sans-serif" }}>
    <span style={{ color: "#4285f4" }}>G</span>
    <span style={{ color: "#ea4335" }}>o</span>
    <span style={{ color: "#fbbc05" }}>o</span>
    <span style={{ color: "#4285f4" }}>g</span>
    <span style={{ color: "#34a853" }}>l</span>
    <span style={{ color: "#ea4335" }}>e</span>
  </div>
);

const Chip: React.FC<{ readonly delay: number; readonly children: string }> = ({ delay, children }) => (
  <Reveal delay={delay} kind="pop" dur={0.8}>
    <div
      style={{
        fontSize: 46,
        fontWeight: 700,
        padding: "18px 42px",
        borderRadius: 60,
        background: "rgba(255,255,255,.08)",
        border: `2px solid ${C.gold}88`,
      }}
    >
      {children}
    </div>
  </Reveal>
);

export const SceneSearch: React.FC = () => (
  <Camera>
    <Reveal delay={0.2} kind="pop">
      <GoogleLogo />
    </Reveal>
    <Reveal delay={0.7} style={{ marginTop: 40 }}>
      <div
        style={{
          width: 920,
          height: 124,
          borderRadius: 62,
          background: "#fff",
          display: "flex",
          alignItems: "center",
          gap: 26,
          padding: "0 46px",
          boxShadow: "0 30px 70px rgba(0,0,0,.45)",
        }}
        dir="rtl"
      >
        <span style={{ fontSize: 48 }}>🔍</span>
        <Typing text="شقة للبيع في الجزائر" start={1.3} dur={1.6} />
      </div>
    </Reveal>
    <Words
      text={"يبحث *آلاف* *الجزائريين*\nيومياً عبر Google عن"}
      delay={3.0}
      style={{ ...H2, marginTop: 80 }}
    />
    <div dir="rtl" style={{ display: "flex", gap: 22, marginTop: 60, flexWrap: "wrap", justifyContent: "center" }}>
      <Chip delay={4.4}>شقق</Chip>
      <Chip delay={4.75}>فيلات</Chip>
      <Chip delay={5.1}>منازل</Chip>
      <Chip delay={5.45}>أراضٍ</Chip>
    </div>
    <Reveal delay={5.9} style={{ ...SUB, marginTop: 40 }}>
      <div dir="rtl">للبيع والكراء</div>
    </Reveal>
  </Camera>
);

/* ---------- 2. الإحصائية ---------- */

const Counter: React.FC<{ readonly to: number; readonly start: number; readonly dur: number }> = ({
  to,
  start,
  dur,
}) => {
  const frame = useCurrentFrame();
  const { fps } = useVideoConfig();
  const v = interpolate(frame, [start * fps, (start + dur) * fps], [0, to], {
    ...clamp,
    easing: Easing.bezier(0.22, 1, 0.36, 1),
  });
  return <span style={{ display: "inline-block", minWidth: 280 }}>{Math.round(v)}</span>;
};

export const SceneStat: React.FC = () => (
  <Camera from={1.08}>
    <Words text="تشير تقديرات إلى تسجيل" delay={0.3} style={SUB} />
    <Reveal delay={0.9} kind="pop" style={{ marginTop: 20 }}>
      <div dir="ltr" style={{ fontSize: 180, fontWeight: 800, color: C.gold, lineHeight: 1.15 }}>
        <Counter to={100} start={1.0} dur={2.4} /> – <Counter to={200} start={1.0} dur={2.4} />
      </div>
    </Reveal>
    <Words text="ألف عملية بحث *شهرياً*" delay={1.8} style={{ fontSize: 68, fontWeight: 800 }} />
    <Words
      text={"عن الكلمات المرتبطة\nبالعقارات في الجزائر"}
      delay={2.9}
      style={{ ...SUB, marginTop: 36 }}
    />
  </Camera>
);

/* ---------- 3. هل يجد وكالتكم؟ ---------- */

const Result: React.FC<{ readonly delay: number; readonly url: string; readonly title: string }> = ({
  delay,
  url,
  title,
}) => (
  <Reveal delay={delay} kind="side">
    <div dir="rtl" style={{ background: "#fff", borderRadius: 24, padding: "28px 38px", textAlign: "right" }}>
      <div dir="ltr" style={{ fontSize: 28, color: "#188038", textAlign: "right" }}>
        {url}
      </div>
      <div style={{ fontSize: 40, fontWeight: 700, color: "#1a0dab", marginTop: 8 }}>{title}</div>
    </div>
  </Reveal>
);

const MissingSlot: React.FC<{ readonly delay: number }> = ({ delay }) => {
  const frame = useCurrentFrame();
  const { fps } = useVideoConfig();
  const glow = 0.5 + 0.5 * Math.sin(((frame - delay * fps) / fps) * Math.PI * 1.6);
  return (
    <Reveal delay={delay} kind="pop">
      <div
        dir="rtl"
        style={{
          border: `4px dashed ${C.gold}`,
          borderRadius: 24,
          padding: 42,
          fontSize: 50,
          fontWeight: 800,
          color: C.gold,
          boxShadow: `0 0 ${20 + glow * 40}px rgba(232,180,76,${0.15 + glow * 0.35})`,
        }}
      >
        وكالتكم؟
      </div>
    </Reveal>
  );
};

export const SceneQuestion: React.FC = () => (
  <Camera>
    <Words text={"عندما يبحث زبون عن عقار\nفي Google"} delay={0.3} style={H2} />
    <div style={{ width: 920, display: "flex", flexDirection: "column", gap: 24, marginTop: 60 }}>
      <Result delay={1.5} url="www.agence-1.dz" title="وكالة عقارية – شقق للبيع" />
      <Result delay={2.0} url="www.immo-2.dz" title="فيلات ومنازل للبيع والكراء" />
      <MissingSlot delay={2.8} />
    </div>
    <Words text="هل يجد *وكالتكم؟*" delay={3.7} style={{ ...H1, marginTop: 70 }} />
  </Camera>
);

/* ---------- 4. نوفر لكم موقعاً ---------- */

const Card: React.FC<{
  readonly delay?: number;
  readonly grad: string;
  readonly price: string;
  readonly label: string;
}> = ({ delay, grad, price, label }) => {
  const body = (
    <div style={{ borderRadius: 18, border: "1px solid #e5e9f3", overflow: "hidden", background: "#fff" }}>
      <div style={{ height: 250, background: grad }} />
      <div style={{ padding: "18px 22px" }}>
        <div style={{ fontSize: 32, fontWeight: 800, color: C.navy2 }}>{price}</div>
        <div style={{ fontSize: 24, color: "#7a869f", marginTop: 6 }}>{label}</div>
      </div>
    </div>
  );
  return (
    <div style={{ flex: 1 }}>
      {delay === undefined ? body : <Reveal delay={delay} kind="pop" dur={0.9}>{body}</Reveal>}
    </div>
  );
};

const SiteScroll: React.FC<{ readonly children: React.ReactNode }> = ({ children }) => {
  const frame = useCurrentFrame();
  const { fps } = useVideoConfig();
  return (
    <div
      style={{
        translate: `0px ${interpolate(frame, [3.7 * fps, 5.7 * fps], [0, -560], {
          ...clamp,
          easing: Easing.bezier(0.65, 0, 0.35, 1),
        })}px`,
      }}
    >
      {children}
    </div>
  );
};

export const SceneWebsite: React.FC = () => (
  <Camera from={1.04}>
    <Words text={"نوفر لكم *موقعاً* *إلكترونياً*\nخاصاً بوكالتكم"} delay={0.3} style={H2} />
    <Reveal delay={1.1} style={{ marginTop: 56 }}>
      <div
        dir="rtl"
        style={{
          zoom: 0.72,
          width: 1300,
          height: 1000,
          borderRadius: 24,
          background: "#fff",
          overflow: "hidden",
          boxShadow: "0 60px 120px rgba(0,0,0,.55)",
          color: "#14203f",
          textAlign: "right",
        }}
      >
        <div dir="ltr" style={{ height: 64, background: "#e9edf6", display: "flex", alignItems: "center", gap: 12, padding: "0 24px" }}>
          {["#ff5f57", "#febc2e", "#28c840"].map((c) => (
            <span key={c} style={{ width: 16, height: 16, borderRadius: 8, background: c }} />
          ))}
          <div style={{ marginLeft: 20, flex: 1, height: 38, borderRadius: 19, background: "#fff", color: "#7a869f", fontSize: 24, display: "flex", alignItems: "center", padding: "0 20px" }}>
            🔒 www.votre-agence.dz
          </div>
        </div>
        <div style={{ height: 936, overflow: "hidden" }}>
          <SiteScroll>
            <div style={{ display: "flex", justifyContent: "space-between", alignItems: "center", padding: "24px 40px", borderBottom: "1px solid #e5e9f3" }}>
              <b style={{ fontSize: 34, color: C.navy2 }}>🏠 وكالتكم العقارية</b>
              <div style={{ display: "flex", gap: 34, fontSize: 26, color: "#55627f" }}>
                <span>الرئيسية</span><span>للبيع</span><span>للكراء</span><span>اتصل بنا</span>
              </div>
            </div>
            <Reveal delay={1.7}>
              <div style={{ height: 300, margin: "28px 40px 0", borderRadius: 20, background: "linear-gradient(120deg,#12214a,#2a4a9a)", color: "#fff", padding: "44px 50px", position: "relative" }}>
                <div style={{ fontSize: 54, fontWeight: 800 }}>اعثر على عقارك المثالي</div>
                <div style={{ fontSize: 30, opacity: 0.85, marginTop: 14 }}>شقق · فيلات · منازل · أراضٍ</div>
                <div style={{ position: "absolute", left: 50, bottom: 40, background: C.gold, color: C.navy2, padding: "16px 40px", borderRadius: 40, fontSize: 30, fontWeight: 700 }}>
                  ابحث الآن
                </div>
              </div>
            </Reveal>
            <div style={{ display: "flex", gap: 26, margin: "30px 40px" }}>
              <Card delay={2.3} grad="linear-gradient(135deg,#7fb3ff,#c3dcff)" price="45 000 دج/شهر" label="شقة F3 للكراء · وهران" />
              <Card delay={2.6} grad="linear-gradient(135deg,#ffcf8a,#ffe8c4)" price="4.5 مليار سنتيم" label="فيلا · الجزائر العاصمة" />
              <Card delay={2.9} grad="linear-gradient(135deg,#8fe0c9,#cdf5ea)" price="1.2 مليار سنتيم" label="أرض · قسنطينة" />
            </div>
            <div style={{ display: "flex", gap: 26, margin: "0 40px 30px" }}>
              <Card grad="linear-gradient(135deg,#d7b8ff,#efe3ff)" price="60 000 دج/شهر" label="محل تجاري · سطيف" />
              <Card grad="linear-gradient(135deg,#ffb3b3,#ffe0e0)" price="2.3 مليار سنتيم" label="منزل · تلمسان" />
              <Card grad="linear-gradient(135deg,#9fd4ff,#dff0ff)" price="1.6 مليار سنتيم" label="شقة F4 · البليدة" />
            </div>
            <div style={{ margin: "10px 40px 40px", padding: "36px 40px", borderRadius: 20, background: C.navy2, color: "#fff", display: "flex", justifyContent: "space-between", alignItems: "center", fontSize: 32 }}>
              <span>📍 تواصلوا معنا مباشرة</span>
              <span style={{ background: C.wa, padding: "14px 34px", borderRadius: 40, fontWeight: 700 }}>💬 واتساب</span>
            </div>
          </SiteScroll>
        </div>
      </div>
    </Reveal>
  </Camera>
);

/* ---------- 5. المزايا ---------- */

const Benefit: React.FC<{
  readonly delay: number;
  readonly until: number;
  readonly icon: string;
  readonly children: React.ReactNode;
}> = ({ delay, until, icon, children }) => {
  const frame = useCurrentFrame();
  const { fps } = useVideoConfig();
  const active = interpolate(
    frame,
    [delay * fps, (delay + 0.6) * fps, until * fps, (until + 0.5) * fps],
    [0, 1, 1, 0],
    clamp,
  );
  const icp = useEnter(delay + 0.3, 0.8);
  return (
    <Reveal delay={delay} kind="side" dur={1.2}>
      <div
        dir="rtl"
        style={{
          display: "flex",
          alignItems: "center",
          gap: 30,
          padding: "34px 36px",
          borderRadius: 30,
          textAlign: "right",
          background: `rgba(255,255,255,${0.06 + active * 0.06})`,
          border: `2px solid rgba(232,180,76,${0.35 + active * 0.65})`,
          boxShadow: `0 0 ${active * 50}px rgba(232,180,76,${active * 0.35})`,
          scale: String(1 + active * 0.03),
        }}
      >
        <div
          style={{
            flex: "none",
            width: 112,
            height: 112,
            borderRadius: 56,
            background: `linear-gradient(135deg, ${C.gold}, ${C.gold2})`,
            display: "flex",
            alignItems: "center",
            justifyContent: "center",
            fontSize: 58,
            rotate: `${(1 - icp) * -90}deg`,
            scale: String(0.4 + 0.6 * icp),
          }}
        >
          {icon}
        </div>
        <div style={{ fontSize: 44, fontWeight: 700, lineHeight: 1.5 }}>{children}</div>
      </div>
    </Reveal>
  );
};

export const SceneBenefits: React.FC = () => (
  <Camera from={1.03}>
    <Words text="موقع يساعدكم على" delay={0.3} style={H2} />
    <div style={{ width: 920, display: "flex", flexDirection: "column", gap: 30, marginTop: 64 }}>
      <Benefit delay={1.0} until={3.3} icon="🌍">توسيع شريحة الزبائن والوصول إلى مناطق جديدة</Benefit>
      <Benefit delay={3.4} until={5.7} icon="🔝">
        الظهور أمام الباحثين عن العقارات في النتائج الأولى عبر <span dir="ltr">Google</span>
      </Benefit>
      <Benefit delay={5.8} until={8.1} icon="🏘️">عرض عقاراتكم بطريقة احترافية ومنظمة</Benefit>
      <Benefit delay={8.2} until={10.4} icon="⭐">التميز عن المنافسين وتعزيز ثقة العملاء</Benefit>
    </div>
  </Camera>
);

/* ---------- 6. النماذج ---------- */

const Mock: React.FC<{ readonly delay: number; readonly head: string; readonly a: string; readonly b: string; readonly tilt: number }> = ({
  delay,
  head,
  a,
  b,
  tilt,
}) => {
  const frame = useCurrentFrame();
  const { fps } = useVideoConfig();
  const float = Math.sin((frame / fps) * 2 + tilt) * 10;
  return (
    <Reveal delay={delay} kind="pop">
      <div
        style={{
          width: 290,
          height: 540,
          borderRadius: 32,
          background: "#fff",
          overflow: "hidden",
          boxShadow: "0 30px 70px rgba(0,0,0,.45)",
          translate: `0px ${float}px`,
          rotate: `${tilt * 3}deg`,
        }}
      >
        <div style={{ height: 180, background: head }} />
        <div style={{ height: 22, margin: "22px 24px 0", borderRadius: 11, background: "#e5e9f3" }} />
        <div style={{ height: 22, width: "60%", margin: "22px 24px 0", borderRadius: 11, background: "#e5e9f3" }} />
        <div style={{ height: 130, margin: "22px 24px 0", borderRadius: 16, background: a }} />
        <div style={{ height: 130, margin: "22px 24px 0", borderRadius: 16, background: b }} />
      </div>
    </Reveal>
  );
};

export const SceneModels: React.FC = () => (
  <Camera>
    <Words
      text={"إذا كنتم مهتمين،\nلدينا *عدة* *نماذج*\nلوكالات عقارية ومشاريع\nللاطلاع عليها"}
      delay={0.3}
      stagger={0.12}
      style={H2}
    />
    <div style={{ display: "flex", gap: 28, marginTop: 70 }}>
      <Mock delay={2.0} tilt={-1} head="linear-gradient(135deg,#7a4b00,#e8b44c)" a="#ffe8c4" b="#c3dcff" />
      <Mock delay={2.3} tilt={0} head="linear-gradient(135deg,#0f5132,#2ec4b6)" a="#cdf5ea" b="#e5e9f3" />
      <Mock delay={2.6} tilt={1} head="linear-gradient(135deg,#12214a,#2a4a9a)" a="#c3dcff" b="#ffe8c4" />
    </div>
  </Camera>
);

/* ---------- 7. مرحبا بيكم + التواصل ---------- */

const CtaButton: React.FC<{
  readonly delay: number;
  readonly bg: string;
  readonly color: string;
  readonly pulse?: boolean;
  readonly children: React.ReactNode;
}> = ({ delay, bg, color, pulse, children }) => {
  const frame = useCurrentFrame();
  const { fps } = useVideoConfig();
  const ph = ((frame - (delay + 1) * fps) / (1.4 * fps)) % 1;
  const ring = pulse && frame > (delay + 1) * fps ? ph : 1;
  return (
    <Reveal delay={delay} kind="pop" dur={0.9}>
      <div
        dir="rtl"
        style={{
          display: "flex",
          alignItems: "center",
          justifyContent: "center",
          gap: 24,
          fontSize: 54,
          fontWeight: 800,
          padding: 34,
          borderRadius: 80,
          background: bg,
          color,
          boxShadow: `0 0 0 ${ring * 46}px rgba(37,211,102,${0.6 * (1 - ring)})`,
        }}
      >
        {children}
      </div>
    </Reveal>
  );
};

export const SceneContact: React.FC = () => (
  <Camera from={1.05}>
    <Reveal delay={0.2} kind="pop" dur={1}>
      <div dir="rtl" style={{ fontSize: 116, fontWeight: 800, color: C.gold }}>
        مرحبا بيكم
      </div>
    </Reveal>
    <Words text="راسلونا عبر واتساب أو اتصلوا بنا" delay={0.8} style={{ ...SUB, marginTop: 20 }} />
    <Reveal delay={1.4} style={{ marginTop: 40 }}>
      <div dir="ltr" style={{ fontSize: 108, fontWeight: 800, whiteSpace: "nowrap" }}>
        0541 61 65 49
      </div>
    </Reveal>
    <div style={{ width: 860, display: "flex", flexDirection: "column", gap: 34, marginTop: 64 }}>
      <CtaButton delay={1.9} bg={C.wa} color="#fff" pulse>
        💬 واتساب
      </CtaButton>
      <CtaButton delay={2.2} bg={`linear-gradient(135deg, ${C.gold}, ${C.gold2})`} color={C.navy2}>
        📞 اتصال هاتفي
      </CtaButton>
    </div>
  </Camera>
);
