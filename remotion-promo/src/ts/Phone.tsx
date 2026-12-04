import React from "react";
import { T } from "./kit";

/** A phone drawn with CSS 3D; tilt it with rotY / rotX (degrees). */
export const Phone: React.FC<{
  readonly children: React.ReactNode;
  readonly width?: number;
  readonly rotY?: number;
  readonly rotX?: number;
  readonly glow?: number;
  readonly style?: React.CSSProperties;
}> = ({ children, width = 560, rotY = 0, rotX = 0, glow = 0.6, style }) => {
  const height = Math.round(width * 2.1);
  return (
    <div style={{ perspective: 2600, ...style }}>
      <div
        style={{
          width,
          height,
          transform: `rotateY(${rotY}deg) rotateX(${rotX}deg)`,
          transformStyle: "preserve-3d",
          borderRadius: width * 0.13,
          background: "linear-gradient(145deg, #3a424e, #0b0d10 40%, #1a1f27)",
          padding: width * 0.03,
          boxShadow: `0 60px 120px rgba(0,0,0,.6), 0 0 ${120 * glow}px rgba(255,154,31,${0.35 * glow})`,
          border: "2px solid #4a525e",
          position: "relative",
        }}
      >
        <div
          style={{
            width: "100%",
            height: "100%",
            borderRadius: width * 0.105,
            overflow: "hidden",
            position: "relative",
            background: "#000",
          }}
        >
          {children}
          <div
            style={{
              position: "absolute",
              inset: 0,
              pointerEvents: "none",
              background: `linear-gradient(${115 + rotY}deg, rgba(255,255,255,0) 35%, rgba(255,255,255,.16) 48%, rgba(255,255,255,0) 60%)`,
            }}
          />
        </div>
        <div
          style={{
            position: "absolute",
            top: width * 0.045,
            left: "50%",
            translate: "-50% 0",
            width: width * 0.05,
            height: width * 0.05,
            borderRadius: "50%",
            background: "#050608",
            border: `2px solid ${T.charcoal}`,
          }}
        />
      </div>
    </div>
  );
};
