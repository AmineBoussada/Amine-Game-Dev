import React from "react";
import { Easing, interpolate, useCurrentFrame, useVideoConfig } from "remotion";

/** Brand colours taken from the TS logo. */
export const T = {
  bg: "#12161d",
  bg2: "#1d2530",
  charcoal: "#2b3440",
  orange: "#ff9a1f",
  orange2: "#ffb54d",
  chartOrange: "#e07a10",
  chartBlue: "#5f8fd0",
  white: "#f5f7fa",
  wa: "#25d366",
};

export const clamp = { extrapolateLeft: "clamp", extrapolateRight: "clamp" } as const;
export const SMOOTH = Easing.bezier(0.16, 1, 0.3, 1);

/** Frosted glass surface, as in the reference video's floating labels. */
export const Glass: React.FC<{
  readonly children: React.ReactNode;
  readonly style?: React.CSSProperties;
}> = ({ children, style }) => (
  <div
    style={{
      background: "rgba(255,255,255,0.10)",
      border: "1.5px solid rgba(255,255,255,0.30)",
      backdropFilter: "blur(18px)",
      WebkitBackdropFilter: "blur(18px)",
      borderRadius: 40,
      boxShadow: "0 24px 60px rgba(0,0,0,.40), inset 0 1px 0 rgba(255,255,255,.30)",
      ...style,
    }}
  >
    {children}
  </div>
);

/** Glass pill with an icon, popping in like a map label. */
export const Tag: React.FC<{
  readonly delay: number;
  readonly icon: string;
  readonly children: React.ReactNode;
  readonly size?: number;
  readonly style?: React.CSSProperties;
}> = ({ delay, icon, children, size = 42, style }) => {
  const frame = useCurrentFrame();
  const { fps } = useVideoConfig();
  const p = interpolate(frame, [delay * fps, (delay + 0.8) * fps], [0, 1], {
    ...clamp,
    easing: Easing.bezier(0.34, 1.56, 0.64, 1),
  });
  const o = interpolate(frame, [delay * fps, (delay + 0.4) * fps], [0, 1], clamp);
  return (
    <div style={{ position: "absolute", opacity: o, scale: String(0.6 + 0.4 * p), ...style }}>
      <Glass
        style={{
          display: "flex",
          alignItems: "center",
          gap: 16,
          padding: `${size * 0.42}px ${size * 0.8}px`,
          borderRadius: 999,
          fontSize: size,
          fontWeight: 700,
          whiteSpace: "nowrap",
        }}
      >
        <span dir="rtl">{children}</span>
        <span style={{ fontSize: size * 0.95 }}>{icon}</span>
      </Glass>
    </div>
  );
};

/** Fades a whole block out at the end of its sequence. */
export const FadeOut: React.FC<{
  readonly at: number;
  readonly children: React.ReactNode;
}> = ({ at, children }) => {
  const frame = useCurrentFrame();
  const { fps } = useVideoConfig();
  return (
    <div
      style={{
        position: "absolute",
        inset: 0,
        opacity: interpolate(frame, [at * fps, (at + 0.5) * fps], [1, 0], clamp),
        filter: `blur(${interpolate(frame, [at * fps, (at + 0.5) * fps], [0, 12], clamp)}px)`,
      }}
    >
      {children}
    </div>
  );
};

/** Full-screen column layout used by every scene. */
export const Stage: React.FC<{
  readonly children: React.ReactNode;
  readonly justify?: React.CSSProperties["justifyContent"];
  readonly pad?: number;
}> = ({ children, justify = "center", pad = 0 }) => (
  <div
    style={{
      position: "absolute",
      inset: 0,
      display: "flex",
      flexDirection: "column",
      alignItems: "center",
      justifyContent: justify,
      padding: `${pad}px 80px`,
    }}
  >
    {children}
  </div>
);

/** Charcoal background with drifting brand-orange glow. */
export const BrandBackground: React.FC = () => {
  const frame = useCurrentFrame();
  const gx = 20 + Math.sin(frame / 80) * 25;
  const gy = 25 + Math.cos(frame / 120) * 15;
  return (
    <div
      style={{
        position: "absolute",
        inset: 0,
        background: `radial-gradient(900px 900px at ${gx}% ${gy}%, rgba(255,154,31,.22), transparent 60%),
          radial-gradient(800px 800px at ${100 - gx}% ${100 - gy}%, rgba(95,143,208,.14), transparent 60%),
          linear-gradient(165deg, ${T.bg}, ${T.bg2})`,
      }}
    />
  );
};
