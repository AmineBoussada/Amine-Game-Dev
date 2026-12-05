import React from "react";
import { Easing, interpolate, useCurrentFrame, useVideoConfig } from "remotion";

export const C = {
  gold: "#e8b44c",
  gold2: "#ffd98a",
  navy: "#0a1226",
  navy2: "#12214a",
  teal: "#2ec4b6",
  white: "#f6f8ff",
  wa: "#25d366",
};

const SMOOTH = Easing.bezier(0.16, 1, 0.3, 1);
const clamp = { extrapolateLeft: "clamp", extrapolateRight: "clamp" } as const;

/** Progress 0→1 of an entrance that starts at `delay` seconds and lasts `dur` seconds. */
export const useEnter = (delay: number, dur = 1.1) => {
  const frame = useCurrentFrame();
  const { fps } = useVideoConfig();
  return interpolate(frame, [delay * fps, (delay + dur) * fps], [0, 1], {
    ...clamp,
    easing: SMOOTH,
  });
};

type RevealProps = {
  readonly delay: number;
  readonly dur?: number;
  readonly kind?: "up" | "pop" | "side" | "blur";
  readonly style?: React.CSSProperties;
  readonly children: React.ReactNode;
};

/** Smooth, unhurried entrance for any block. */
export const Reveal: React.FC<RevealProps> = ({
  delay,
  dur = 1.1,
  kind = "up",
  style,
  children,
}) => {
  const p = useEnter(delay, dur);
  const t =
    kind === "up"
      ? { translate: `0px ${(1 - p) * 70}px` }
      : kind === "side"
        ? { translate: `${(p - 1) * 160}px 0px` }
        : kind === "pop"
          ? { scale: String(0.55 + 0.45 * p) }
          : { scale: String(1.08 - 0.08 * p) };
  return (
    <div
      style={{
        ...style,
        opacity: p * Number(style?.opacity ?? 1),
        filter: `blur(${(1 - p) * 14}px)`,
        ...t,
      }}
    >
      {children}
    </div>
  );
};

/**
 * Arabic headline revealed word by word (never letter by letter, to keep the
 * letters joined). Wrap a word in *asterisks* to colour it gold.
 */
export const Words: React.FC<{
  readonly text: string;
  readonly delay: number;
  readonly stagger?: number;
  readonly style?: React.CSSProperties;
  readonly accent?: string;
}> = ({ text, delay, stagger = 0.16, style, accent = C.gold }) => {
  const lines = text.split("\n");
  let i = 0;
  return (
    <div dir="rtl" lang="ar" style={{ textAlign: "center", ...style }}>
      {lines.map((line, li) => (
        <div key={li}>
          {line.split(" ").map((raw) => {
            const idx = i++;
            const gold = raw.startsWith("*") && raw.endsWith("*");
            const w = gold ? raw.slice(1, -1) : raw;
            return (
              <Word key={idx} delay={delay + idx * stagger} color={gold ? accent : undefined}>
                {w}
              </Word>
            );
          })}
        </div>
      ))}
    </div>
  );
};

const Word: React.FC<{
  readonly delay: number;
  readonly color?: string;
  readonly children: string;
}> = ({ delay, color, children }) => {
  const p = useEnter(delay, 0.9);
  const latin = /^[A-Za-z0-9]/.test(children);
  return (
    <span
      dir={latin ? "ltr" : undefined}
      style={{
        display: "inline-block",
        margin: "0 0.14em",
        opacity: p,
        filter: `blur(${(1 - p) * 10}px)`,
        translate: `0px ${(1 - p) * 40}px`,
        color,
      }}
    >
      {children}
    </span>
  );
};

/** Slow "camera" push-in on a whole scene. */
export const Camera: React.FC<{
  readonly children: React.ReactNode;
  readonly from?: number;
  readonly to?: number;
}> = ({ children, from = 1.06, to = 1 }) => {
  const frame = useCurrentFrame();
  const { durationInFrames } = useVideoConfig();
  return (
    <div
      style={{
        position: "absolute",
        inset: 0,
        display: "flex",
        flexDirection: "column",
        alignItems: "center",
        justifyContent: "center",
        padding: "0 80px",
        scale: String(
          interpolate(frame, [0, durationInFrames], [from, to], clamp),
        ),
      }}
    >
      {children}
    </div>
  );
};
