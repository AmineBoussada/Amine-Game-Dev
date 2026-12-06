import React from "react";
import { Easing, interpolate, useCurrentFrame, useVideoConfig } from "remotion";
import { clamp, Glass, T } from "./kit";

/*
 * Illustrative curves only — they show the idea, not measured data.
 * Each chart says so on screen ("رسم توضيحي").
 */
const WITHOUT = [10, 11, 10, 12, 11, 12, 13, 12, 13, 13, 14, 13];
const WITH = [10, 12, 15, 19, 24, 30, 37, 45, 54, 64, 75, 88];

const W = 820;
const H = 470;
const PAD = { l: 40, r: 40, t: 40, b: 70 };
const x = (i: number) => PAD.l + (i / (WITH.length - 1)) * (W - PAD.l - PAD.r);
const y = (v: number) => H - PAD.b - (v / 100) * (H - PAD.t - PAD.b);

/** Smooth path through points (Catmull-Rom → Bézier). */
const smooth = (vals: number[]) => {
  const pts = vals.map((v, i) => [x(i), y(v)] as const);
  let d = `M ${pts[0][0]} ${pts[0][1]}`;
  for (let i = 0; i < pts.length - 1; i++) {
    const p0 = pts[i - 1] ?? pts[i];
    const p1 = pts[i];
    const p2 = pts[i + 1];
    const p3 = pts[i + 2] ?? p2;
    const c1 = [p1[0] + (p2[0] - p0[0]) / 6, p1[1] + (p2[1] - p0[1]) / 6];
    const c2 = [p2[0] - (p3[0] - p1[0]) / 6, p2[1] - (p3[1] - p1[1]) / 6];
    d += ` C ${c1[0]} ${c1[1]}, ${c2[0]} ${c2[1]}, ${p2[0]} ${p2[1]}`;
  }
  return d;
};

const at = (vals: number[], p: number) => {
  const f = p * (vals.length - 1);
  const i = Math.min(vals.length - 2, Math.floor(f));
  const t = f - i;
  return vals[i] + (vals[i + 1] - vals[i]) * t;
};

const Note = () => (
  <div dir="rtl" style={{ fontSize: 26, opacity: 0.55, marginTop: 10, textAlign: "center" }}>
    رسم توضيحي
  </div>
);

const LegendItem: React.FC<{ readonly color: string; readonly label: string }> = ({ color, label }) => (
  <div style={{ display: "flex", alignItems: "center", gap: 12 }}>
    <span style={{ width: 34, height: 8, borderRadius: 4, background: color }} />
    <span>{label}</span>
  </div>
);

/** Customers over time, with and without a website. */
export const CustomersChart: React.FC<{ readonly delay: number; readonly dur?: number }> = ({ delay, dur = 3 }) => {
  const frame = useCurrentFrame();
  const { fps } = useVideoConfig();
  const p = interpolate(frame, [delay * fps, (delay + dur) * fps], [0, 1], {
    ...clamp,
    easing: Easing.bezier(0.45, 0, 0.25, 1),
  });
  const show = interpolate(frame, [(delay - 0.6) * fps, delay * fps], [0, 1], clamp);
  const endX = x(p * (WITH.length - 1));
  const endY = y(at(WITH, p));
  const tagIn = interpolate(frame, [(delay + dur - 0.2) * fps, (delay + dur + 0.3) * fps], [0, 1], clamp);
  return (
    <Glass style={{ padding: "34px 30px 24px", opacity: show, width: 920 }}>
      <div
        dir="rtl"
        style={{ display: "flex", justifyContent: "space-between", alignItems: "center", fontSize: 32, padding: "0 16px 10px" }}
      >
        <span style={{ fontWeight: 700 }}>عدد الزبائن</span>
        <div style={{ display: "flex", gap: 30, fontSize: 28 }}>
          <LegendItem color={T.chartOrange} label="مع موقعكم" />
          <LegendItem color={T.chartBlue} label="بدون موقع" />
        </div>
      </div>
      <svg width={W} height={H} viewBox={`0 0 ${W} ${H}`} style={{ display: "block", margin: "0 auto", overflow: "visible" }}>
        <defs>
          <linearGradient id="area" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0%" stopColor={T.chartOrange} stopOpacity={0.45} />
            <stop offset="100%" stopColor={T.chartOrange} stopOpacity={0} />
          </linearGradient>
          <clipPath id="reveal">
            <rect x={0} y={0} width={endX} height={H} />
          </clipPath>
          <filter id="glow" x="-20%" y="-20%" width="140%" height="140%">
            <feGaussianBlur stdDeviation="6" result="b" />
            <feMerge>
              <feMergeNode in="b" />
              <feMergeNode in="SourceGraphic" />
            </feMerge>
          </filter>
        </defs>
        {[25, 50, 75].map((g) => (
          <line key={g} x1={PAD.l} x2={W - PAD.r} y1={y(g)} y2={y(g)} stroke="rgba(255,255,255,.08)" strokeWidth={2} />
        ))}
        <line x1={PAD.l} x2={W - PAD.r} y1={y(0)} y2={y(0)} stroke="rgba(255,255,255,.35)" strokeWidth={2} />
        <path d={`${smooth(WITH)} L ${x(11)} ${y(0)} L ${x(0)} ${y(0)} Z`} fill="url(#area)" clipPath="url(#reveal)" />
        <path
          d={smooth(WITHOUT)}
          fill="none"
          stroke={T.chartBlue}
          strokeWidth={6}
          strokeLinecap="round"
          pathLength={1}
          strokeDasharray="1 1"
          strokeDashoffset={1 - p}
        />
        <path
          d={smooth(WITH)}
          fill="none"
          stroke={T.chartOrange}
          strokeWidth={8}
          strokeLinecap="round"
          pathLength={1}
          strokeDasharray="1 1"
          strokeDashoffset={1 - p}
          filter="url(#glow)"
        />
        {p > 0.01 && (
          <>
            <circle cx={endX} cy={endY} r={22} fill={T.chartOrange} opacity={0.25} />
            <circle cx={endX} cy={endY} r={11} fill="#fff" stroke={T.chartOrange} strokeWidth={5} />
          </>
        )}
        <text x={x(0)} y={H - 22} fill="rgba(255,255,255,.7)" fontSize={26} textAnchor="start">
          اليوم
        </text>
        <text x={x(11)} y={H - 22} fill="rgba(255,255,255,.7)" fontSize={26} textAnchor="end">
          بعد 12 شهراً
        </text>
      </svg>
      <div style={{ position: "relative", height: 0 }}>
        <div
          dir="rtl"
          style={{
            position: "absolute",
            right: 30,
            top: -H + 10,
            opacity: tagIn,
            scale: String(0.7 + 0.3 * tagIn),
            background: T.orange,
            color: "#1a1206",
            fontWeight: 800,
            fontSize: 34,
            padding: "12px 26px",
            borderRadius: 999,
            boxShadow: "0 10px 30px rgba(255,154,31,.5)",
          }}
        >
          ↗ زبائن أكثر
        </div>
      </div>
      <Note />
    </Glass>
  );
};

const BARS = [8, 12, 17, 23, 30, 38, 47, 57, 68, 80];

/** Chances of appearing in Google results, growing month by month. */
export const VisibilityChart: React.FC<{ readonly delay: number; readonly step?: number }> = ({ delay, step = 0.28 }) => {
  const frame = useCurrentFrame();
  const { fps } = useVideoConfig();
  const show = interpolate(frame, [(delay - 0.6) * fps, delay * fps], [0, 1], clamp);
  const bw = 58;
  const gap = (W - PAD.l - PAD.r - BARS.length * bw) / (BARS.length - 1);
  const badgeAt = delay + step * BARS.length + 0.2;
  const badge = interpolate(frame, [badgeAt * fps, (badgeAt + 0.6) * fps], [0, 1], {
    ...clamp,
    easing: Easing.bezier(0.34, 1.56, 0.64, 1),
  });
  const lastTop = y(BARS[BARS.length - 1]);
  return (
    <Glass style={{ padding: "34px 30px 24px", opacity: show, width: 920 }}>
      <div dir="rtl" style={{ fontSize: 32, fontWeight: 700, padding: "0 16px 10px" }}>
        فرص الظهور في <span dir="ltr">Google</span>
      </div>
      <svg width={W} height={H} viewBox={`0 0 ${W} ${H}`} style={{ display: "block", margin: "0 auto", overflow: "visible" }}>
        <defs>
          <linearGradient id="bar" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0%" stopColor={T.orange2} />
            <stop offset="100%" stopColor={T.chartOrange} />
          </linearGradient>
        </defs>
        <line x1={PAD.l} x2={W - PAD.r} y1={y(0)} y2={y(0)} stroke="rgba(255,255,255,.35)" strokeWidth={2} />
        {BARS.map((v, i) => {
          const s = (delay + i * step) * fps;
          const k = interpolate(frame, [s, s + 0.7 * fps], [0, 1], {
            ...clamp,
            easing: Easing.bezier(0.16, 1, 0.3, 1),
          });
          const h = (y(0) - y(v)) * k;
          const bx = PAD.l + i * (bw + gap);
          return (
            <path
              key={i}
              d={`M ${bx} ${y(0)} V ${y(0) - h + 10} Q ${bx} ${y(0) - h} ${bx + 10} ${y(0) - h} H ${bx + bw - 10} Q ${bx + bw} ${y(0) - h} ${bx + bw} ${y(0) - h + 10} V ${y(0)} Z`}
              fill="url(#bar)"
              opacity={k > 0 ? 1 : 0}
            />
          );
        })}
        <text x={PAD.l} y={H - 22} fill="rgba(255,255,255,.7)" fontSize={26} textAnchor="start">
          اليوم
        </text>
        <text x={W - PAD.r} y={H - 22} fill="rgba(255,255,255,.7)" fontSize={26} textAnchor="end">
          مع الوقت
        </text>
        <g opacity={badge} transform={`translate(${W - PAD.r - 30} ${lastTop - 70}) scale(${0.6 + 0.4 * badge})`}>
          <rect x={-200} y={-34} width={230} height={64} rx={32} fill="#fff" />
          <text x={-85} y={10} fontSize={30} fontWeight={800} fill="#1a1206" textAnchor="middle">
            الصفحة الأولى ✓
          </text>
        </g>
      </svg>
      <Note />
    </Glass>
  );
};
