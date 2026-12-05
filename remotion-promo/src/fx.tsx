import { lightLeak } from "@remotion/effects/light-leak";
import React from "react";
import {
  AbsoluteFill,
  interpolate,
  random,
  Solid,
  useCurrentFrame,
  useVideoConfig,
} from "remotion";
import { C } from "./ui";

const clamp = { extrapolateLeft: "clamp", extrapolateRight: "clamp" } as const;

/** Navy gradient background with slowly drifting warm and teal glows. */
export const Background: React.FC = () => {
  const frame = useCurrentFrame();
  const { durationInFrames } = useVideoConfig();
  const t = frame / durationInFrames;
  const gx = 15 + Math.sin(frame / 90) * 20;
  const gy = 18 + t * 40;
  const tx = 85 - Math.sin(frame / 110) * 20;
  const ty = 85 - t * 35;
  return (
    <AbsoluteFill
      style={{
        background: `radial-gradient(800px 800px at ${gx}% ${gy}%, rgba(232,180,76,.24), transparent 60%),
          radial-gradient(900px 900px at ${tx}% ${ty}%, rgba(46,196,182,.20), transparent 60%),
          linear-gradient(160deg, ${C.navy}, ${C.navy2})`,
      }}
    >
      <AbsoluteFill
        style={{
          opacity: 0.06,
          backgroundImage:
            "linear-gradient(#fff 1px, transparent 1px), linear-gradient(90deg, #fff 1px, transparent 1px)",
          backgroundSize: "90px 90px",
          translate: `0px ${-(frame * 0.4) % 90}px`,
        }}
      />
    </AbsoluteFill>
  );
};

/** Gold dust floating upward. */
export const Particles: React.FC = () => {
  const frame = useCurrentFrame();
  const { height, width } = useVideoConfig();
  return (
    <AbsoluteFill style={{ pointerEvents: "none" }}>
      {new Array(50).fill(0).map((_, i) => {
        const size = 5 + random(`s${i}`) * 16;
        const speed = 1.2 + random(`v${i}`) * 2.2;
        const travel = height + 200;
        const y = height + 60 - ((frame * speed + random(`o${i}`) * travel) % travel);
        const x = random(`x${i}`) * width + Math.sin((frame + i * 40) / 50) * 30;
        const life = (height - y) / height;
        return (
          <div
            key={i}
            style={{
              position: "absolute",
              left: x,
              top: y,
              width: size,
              height: size,
              borderRadius: "50%",
              background:
                "radial-gradient(circle, #ffe7a8, rgba(232,180,76,0) 70%)",
              opacity: interpolate(life, [0, 0.1, 0.85, 1], [0, 0.9, 0.7, 0], clamp),
            }}
          />
        );
      })}
    </AbsoluteFill>
  );
};

/** Film grain (new noise pattern each frame), vignette and cinematic bars. */
export const FilmLook: React.FC = () => {
  const frame = useCurrentFrame();
  const { fps } = useVideoConfig();
  const bars = interpolate(frame, [0.1 * fps, 1.3 * fps], [0, 90], clamp);
  return (
    <AbsoluteFill style={{ pointerEvents: "none" }}>
      <svg width="100%" height="100%" style={{ position: "absolute", opacity: 0.1 }}>
        <filter id="grain">
          <feTurbulence
            type="fractalNoise"
            baseFrequency="0.9"
            numOctaves={2}
            seed={frame % 12}
            stitchTiles="stitch"
          />
        </filter>
        <rect width="100%" height="100%" filter="url(#grain)" />
      </svg>
      <AbsoluteFill
        style={{
          background:
            "radial-gradient(ellipse at center, transparent 50%, rgba(0,0,0,.65) 100%)",
        }}
      />
      <div style={{ position: "absolute", top: 0, left: 0, right: 0, height: bars, background: "#000" }} />
      <div style={{ position: "absolute", bottom: 0, left: 0, right: 0, height: bars, background: "#000" }} />
    </AbsoluteFill>
  );
};

export const ProgressBar: React.FC = () => {
  const frame = useCurrentFrame();
  const { durationInFrames } = useVideoConfig();
  return (
    <div
      style={{
        position: "absolute",
        bottom: 0,
        right: 0,
        width: "100%",
        height: 10,
        transformOrigin: "right",
        scale: `${frame / durationInFrames} 1`,
        background: `linear-gradient(90deg, ${C.teal}, ${C.gold})`,
      }}
    />
  );
};

/** Warm light leak played over a cut point. */
export const LightLeakOverlay: React.FC<{ readonly seed?: number }> = ({
  seed = 0,
}) => {
  const frame = useCurrentFrame();
  const { durationInFrames, height, width } = useVideoConfig();
  return (
    <Solid
      width={width}
      height={height}
      style={{ mixBlendMode: "screen", opacity: 0.8 }}
      effects={[
        lightLeak({
          seed,
          hueShift: 0,
          progress: interpolate(frame, [0, durationInFrames - 1], [0, 1], clamp),
        }),
      ]}
    />
  );
};
