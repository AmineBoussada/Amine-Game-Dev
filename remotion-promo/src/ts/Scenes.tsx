import { Video } from "@remotion/media";
import React from "react";
import {
  Easing,
  Img,
  interpolate,
  Sequence,
  staticFile,
  useCurrentFrame,
  useVideoConfig,
} from "remotion";
import { Reveal, Words } from "../ui";
import { CustomersChart, VisibilityChart } from "./Charts";
import { City3D } from "./City3D";
import { clamp, FadeOut, Glass, SMOOTH, Stage, T, Tag } from "./kit";
import { Phone } from "./Phone";
import { S } from "./timing";

const H: React.CSSProperties = { fontSize: 80, fontWeight: 800, lineHeight: 1.45 };
const SUB: React.CSSProperties = { fontSize: 46, fontWeight: 400, lineHeight: 1.55 };
const A = T.orange;

/* ------------------------------------------------ 1. Logo intro */

export const SceneLogo: React.FC = () => {
  const frame = useCurrentFrame();
  const { fps } = useVideoConfig();
  const draw = interpolate(frame, [0, 1.2 * fps], [0, 1], { ...clamp, easing: SMOOTH });
  const card = interpolate(frame, [0.7 * fps, 1.6 * fps], [0, 1], {
    ...clamp,
    easing: Easing.bezier(0.34, 1.56, 0.64, 1),
  });
  const ring = ((frame - 1.4 * fps) / (1.6 * fps)) % 1;
  return (
    <Stage>
      {/* light rays */}
      <div
        style={{
          position: "absolute",
          width: 1800,
          height: 1800,
          borderRadius: "50%",
          background:
            "repeating-conic-gradient(from 0deg, rgba(255,154,31,.10) 0deg 6deg, transparent 6deg 18deg)",
          rotate: `${frame * 0.25}deg`,
          opacity: card * 0.9,
          maskImage: "radial-gradient(circle, #000 20%, transparent 65%)",
          WebkitMaskImage: "radial-gradient(circle, #000 20%, transparent 65%)",
        }}
      />
      {/* swoosh arrow drawing upward */}
      <svg width={1080} height={1920} style={{ position: "absolute", inset: 0 }}>
        <defs>
          <filter id="sw" x="-50%" y="-50%" width="200%" height="200%">
            <feGaussianBlur stdDeviation="10" result="b" />
            <feMerge>
              <feMergeNode in="b" />
              <feMergeNode in="SourceGraphic" />
            </feMerge>
          </filter>
        </defs>
        <path
          d="M 120 1500 C 420 1450, 260 1150, 520 1050 S 820 820, 960 520"
          fill="none"
          stroke={T.orange}
          strokeWidth={14}
          strokeLinecap="round"
          pathLength={1}
          strokeDasharray="1 1"
          strokeDashoffset={1 - draw}
          filter="url(#sw)"
          opacity={interpolate(frame, [1.4 * fps, 2.2 * fps], [1, 0.25], clamp)}
        />
      </svg>
      {frame > 1.4 * fps && (
        <div
          style={{
            position: "absolute",
            width: 420,
            height: 420,
            borderRadius: 110,
            border: `4px solid ${T.orange}`,
            scale: String(1 + ring * 0.6),
            opacity: 1 - ring,
          }}
        />
      )}
      <div
        style={{
          width: 420,
          height: 420,
          borderRadius: 110,
          background: "#fff",
          display: "flex",
          alignItems: "center",
          justifyContent: "center",
          scale: String(card),
          opacity: Math.min(1, card * 1.5),
          boxShadow: `0 0 120px rgba(255,154,31,.55), 0 40px 80px rgba(0,0,0,.5)`,
        }}
      >
        <Img src={staticFile("img/logo-white.png")} style={{ height: 330 }} />
      </div>
    </Stage>
  );
};

/* ------------------------------------------------ 2. City: searches */

const Typing: React.FC<{ readonly text: string; readonly start: number; readonly dur: number }> = ({
  text,
  start,
  dur,
}) => {
  const frame = useCurrentFrame();
  const { fps } = useVideoConfig();
  const chars = Array.from(text);
  const n = Math.round(interpolate(frame, [start * fps, (start + dur) * fps], [0, chars.length], clamp));
  return (
    <span dir="rtl" style={{ fontSize: 46 }}>
      {chars.slice(0, n).join("")}
      <span style={{ opacity: Math.floor(frame / 15) % 2 ? 0 : 1, color: T.orange }}>|</span>
    </span>
  );
};

const Counter: React.FC<{ readonly to: number; readonly start: number }> = ({ to, start }) => {
  const frame = useCurrentFrame();
  const { fps } = useVideoConfig();
  const v = interpolate(frame, [start * fps, (start + 2.6) * fps], [0, to], {
    ...clamp,
    easing: Easing.bezier(0.22, 1, 0.36, 1),
  });
  return <span style={{ display: "inline-block", minWidth: 260, textAlign: "center" }}>{Math.round(v)}</span>;
};

const Scrim: React.FC<{ readonly top?: boolean }> = ({ top }) => (
  <div
    style={{
      position: "absolute",
      left: 0,
      right: 0,
      height: 700,
      [top ? "top" : "bottom"]: 0,
      background: `linear-gradient(${top ? "180deg" : "0deg"}, rgba(18,22,29,.92), rgba(18,22,29,0))`,
    }}
  />
);

export const SceneCity: React.FC = () => {
  const { fps } = useVideoConfig();
  return (
    <>
      <City3D beamsFrom={(S.search + 0.2) * fps} />
      <Scrim top />
      <Scrim />
      <Sequence name="Searches" durationInFrames={Math.round(S.search * fps)} layout="none">
        <FadeOut at={S.search - 0.5}>
          <Stage justify="flex-start" pad={210}>
            <Reveal delay={0.3}>
              <Glass
                style={{
                  width: 900,
                  height: 120,
                  borderRadius: 60,
                  display: "flex",
                  alignItems: "center",
                  gap: 24,
                  padding: "0 44px",
                }}
              >
                <span dir="rtl" style={{ display: "flex", gap: 24, alignItems: "center" }}>
                  <span style={{ fontSize: 46 }}>🔍</span>
                  <Typing text="شقة للبيع في الجزائر" start={0.8} dur={1.6} />
                </span>
              </Glass>
            </Reveal>
          </Stage>
          <Tag delay={3.6} icon="🏢" style={{ top: 640, left: 110 }}>شقق</Tag>
          <Tag delay={4.0} icon="🏡" style={{ top: 760, right: 120 }}>فيلات</Tag>
          <Tag delay={4.4} icon="🏠" style={{ top: 930, left: 200 }}>منازل</Tag>
          <Tag delay={4.8} icon="📍" style={{ top: 1060, right: 200 }}>أراضٍ</Tag>
          <Stage justify="flex-end" pad={200}>
            <Words text={"يبحث *آلاف* *الجزائريين*\nيومياً عبر Google عن"} delay={2.4} accent={A} style={H} />
            <Reveal delay={5.2} style={{ ...SUB, marginTop: 18, color: T.orange2 }}>
              <div dir="rtl">للبيع والكراء</div>
            </Reveal>
          </Stage>
        </FadeOut>
      </Sequence>
      <Sequence name="Statistic" from={Math.round(S.search * fps)} durationInFrames={Math.round(S.stat * fps)} layout="none">
        <Stage justify="flex-start" pad={210}>
          <Words text="تشير تقديرات إلى تسجيل" delay={0.3} style={SUB} />
        </Stage>
        <Stage>
          <Reveal delay={0.8} kind="pop">
            <Glass style={{ padding: "40px 60px", textAlign: "center" }}>
              <div dir="ltr" style={{ fontSize: 150, fontWeight: 800, color: T.orange, lineHeight: 1.1 }}>
                <Counter to={100} start={1.0} /> – <Counter to={200} start={1.0} />
              </div>
              <div dir="rtl" style={{ fontSize: 64, fontWeight: 800 }}>
                ألف عملية بحث شهرياً
              </div>
            </Glass>
          </Reveal>
        </Stage>
        <Stage justify="flex-end" pad={220}>
          <Words text={"عن الكلمات المرتبطة\nبالعقارات في *الجزائر*"} delay={2.6} accent={A} style={{ ...SUB, fontWeight: 700 }} />
        </Stage>
      </Sequence>
    </>
  );
};

/* ------------------------------------------------ 3. Question */

const GoogleScreen: React.FC = () => (
  <div style={{ width: 1080, height: 2268, zoom: 0.405, background: "#fff", color: "#202124", padding: "120px 50px" }}>
    <div dir="ltr" style={{ textAlign: "center", fontSize: 140, fontWeight: 700, fontFamily: "Arial, sans-serif" }}>
      <span style={{ color: "#4285f4" }}>G</span>
      <span style={{ color: "#ea4335" }}>o</span>
      <span style={{ color: "#fbbc05" }}>o</span>
      <span style={{ color: "#4285f4" }}>g</span>
      <span style={{ color: "#34a853" }}>l</span>
      <span style={{ color: "#ea4335" }}>e</span>
    </div>
    <div
      dir="rtl"
      style={{ marginTop: 50, height: 130, borderRadius: 65, border: "2px solid #dfe1e5", display: "flex", alignItems: "center", gap: 30, padding: "0 50px", fontSize: 50, boxShadow: "0 4px 14px rgba(0,0,0,.08)" }}
    >
      🔍 <span>وكالة عقارية الجزائر</span>
    </div>
  </div>
);

const Result: React.FC<{ readonly delay: number; readonly url: string; readonly title: string }> = ({ delay, url, title }) => (
  <Reveal delay={delay} kind="side" dur={0.9}>
    <div dir="rtl" style={{ background: "#fff", borderRadius: 26, padding: "24px 30px", border: "1px solid #e3e6ea", boxShadow: "0 6px 18px rgba(0,0,0,.08)" }}>
      <div dir="ltr" style={{ fontSize: 30, color: "#188038", textAlign: "right" }}>{url}</div>
      <div style={{ fontSize: 42, fontWeight: 700, color: "#1a0dab", marginTop: 6 }}>{title}</div>
    </div>
  </Reveal>
);

const Missing: React.FC<{ readonly delay: number }> = ({ delay }) => {
  const frame = useCurrentFrame();
  const { fps } = useVideoConfig();
  const g = 0.5 + 0.5 * Math.sin(((frame - delay * fps) / fps) * Math.PI * 2);
  return (
    <Reveal delay={delay} kind="pop">
      <div
        dir="rtl"
        style={{
          border: `5px dashed ${T.orange}`,
          borderRadius: 26,
          padding: 44,
          fontSize: 56,
          fontWeight: 800,
          color: T.chartOrange,
          textAlign: "center",
          background: `rgba(255,154,31,${0.06 + g * 0.1})`,
        }}
      >
        وكالتكم؟
      </div>
    </Reveal>
  );
};

export const SceneQuestion: React.FC = () => {
  const frame = useCurrentFrame();
  const { fps, durationInFrames } = useVideoConfig();
  const rotY = interpolate(frame, [0, durationInFrames], [-28, -6], clamp);
  const lift = interpolate(frame, [0, 1 * fps], [200, 0], { ...clamp, easing: SMOOTH });
  return (
    <>
      <Stage justify="flex-start" pad={170}>
        <Words text={"عندما يبحث زبون عن عقار\nفي Google"} delay={0.3} style={{ ...H, fontSize: 70 }} />
      </Stage>
      <Stage>
        <div style={{ translate: `0px ${lift + 60}px`, opacity: interpolate(frame, [0, 0.6 * fps], [0, 1], clamp) }}>
          <Phone width={470} rotY={rotY} rotX={6}>
            <div style={{ position: "absolute", inset: 0, background: "#fff" }}>
              <GoogleScreen />
              <div style={{ position: "absolute", top: 330, left: 0, width: 1080, zoom: 0.405, padding: "0 50px", display: "flex", flexDirection: "column", gap: 30 }}>
                <Result delay={0.8} url="www.agence-1.dz" title="وكالة عقارية – شقق للبيع" />
                <Result delay={1.05} url="www.immo-2.dz" title="فيلات ومنازل للبيع والكراء" />
                <Result delay={1.3} url="www.annonces-3.dz" title="عقارات للكراء في الجزائر" />
                <Missing delay={1.7} />
              </div>
            </div>
          </Phone>
        </div>
      </Stage>
      <Stage justify="flex-end" pad={150}>
        <Words text="هل يجد *وكالتكم؟*" delay={2.4} accent={A} style={{ ...H, fontSize: 96 }} />
      </Stage>
    </>
  );
};

/* ------------------------------------------------ 4. Solution */

export const SceneSolution: React.FC = () => {
  const frame = useCurrentFrame();
  const { fps, durationInFrames } = useVideoConfig();
  const rotY = interpolate(frame, [0, durationInFrames], [22, -14], clamp);
  const rise = interpolate(frame, [0.5 * fps, 1.6 * fps], [500, 0], { ...clamp, easing: SMOOTH });
  return (
    <>
      <Stage justify="flex-start" pad={170}>
        <Words text={"نوفر لكم *موقعاً* *إلكترونياً*\nخاصاً بوكالتكم"} delay={0.3} accent={A} style={H} />
      </Stage>
      <Stage>
        <div style={{ translate: `0px ${rise + 150}px` }}>
          <Phone width={480} rotY={rotY} rotX={4} glow={0.9}>
            <Video
              src={staticFile("vid/tasili-light.mp4")}
              muted
              playbackRate={0.9}
              style={{ width: "100%", height: "100%", objectFit: "cover" }}
            />
          </Phone>
        </div>
      </Stage>
      <Tag delay={2.0} icon="💬" style={{ top: 720, left: 40 }}>واتساب مباشر</Tag>
      <Tag delay={2.8} icon="📱" style={{ top: 930, right: 30 }}>متوافق مع الهاتف</Tag>
      <Tag delay={3.6} icon="📍" style={{ top: 1260, left: 30 }}>العقار على الخريطة</Tag>
      <Tag delay={4.4} icon="🔍" style={{ top: 1480, right: 50 }}>ظاهر في Google</Tag>
    </>
  );
};

/* ------------------------------------------------ 5–6. Charts */

export const SceneCustomers: React.FC = () => (
  <>
    <Stage justify="flex-start" pad={200}>
      <Words text={"توسيع *شريحة* *الزبائن*\nوالوصول إلى مناطق جديدة"} delay={0.3} accent={A} style={{ ...H, fontSize: 68 }} />
    </Stage>
    <Stage>
      <div style={{ marginTop: 300 }}>
        <CustomersChart delay={0.6} dur={2.3} />
      </div>
    </Stage>
  </>
);

export const SceneVisibility: React.FC = () => (
  <>
    <Stage justify="flex-start" pad={200}>
      <Words
        text={"الظهور أمام الباحثين\nعن العقارات في *النتائج*\n*الأولى* عبر Google"}
        delay={0.3}
        stagger={0.12}
        accent={A}
        style={{ ...H, fontSize: 70 }}
      />
    </Stage>
    <Stage>
      <div style={{ marginTop: 300 }}>
        <VisibilityChart delay={0.7} step={0.2} />
      </div>
    </Stage>
  </>
);

/* ------------------------------------------------ 7. Real photos */

const PhotoCard: React.FC<{
  readonly src: string;
  readonly width: number;
  readonly height: number;
  readonly delay: number;
  readonly tilt?: number;
  readonly style?: React.CSSProperties;
}> = ({ src, width, height, delay, tilt = 0, style }) => {
  const frame = useCurrentFrame();
  const { fps } = useVideoConfig();
  const zoom = interpolate(frame, [delay * fps, (delay + 4) * fps], [1.15, 1.0], clamp);
  const draw = interpolate(frame, [(delay + 0.5) * fps, (delay + 1.7) * fps], [0, 1], { ...clamp, easing: SMOOTH });
  return (
    <div style={{ position: "absolute", ...style }}>
      <Reveal delay={delay} kind="blur" dur={1}>
        <div style={{ position: "relative", width, height, rotate: `${tilt}deg` }}>
          <div style={{ width, height, borderRadius: 30, overflow: "hidden", boxShadow: "0 40px 90px rgba(0,0,0,.55)" }}>
            <Img src={staticFile(src)} style={{ width: "100%", height: "100%", objectFit: "cover", scale: String(zoom) }} />
          </div>
          <svg width={width + 24} height={height + 24} style={{ position: "absolute", left: -12, top: -12, overflow: "visible" }}>
            <rect
              x={4}
              y={4}
              width={width + 16}
              height={height + 16}
              rx={36}
              fill="none"
              stroke={T.orange}
              strokeWidth={5}
              pathLength={1}
              strokeDasharray="1 1"
              strokeDashoffset={1 - draw}
              style={{ filter: "drop-shadow(0 0 12px rgba(255,154,31,.9))" }}
            />
          </svg>
        </div>
      </Reveal>
    </div>
  );
};

export const ScenePhotos: React.FC = () => {
  const { fps } = useVideoConfig();
  return (
    <>
      <Sequence name="Professional" durationInFrames={Math.round(S.photosA * fps)} layout="none">
        <FadeOut at={S.photosA - 0.4}>
          <Stage justify="flex-start" pad={190}>
            <Words text={"عرض عقاراتكم بطريقة\n*احترافية* *ومنظمة*"} delay={0.2} accent={A} style={H} />
          </Stage>
          <PhotoCard src="img/living.jpg" width={920} height={460} delay={0.5} style={{ top: 560, left: 80 }} />
          <PhotoCard src="img/bedroom.jpg" width={560} height={440} delay={1.2} tilt={-3} style={{ top: 1120, left: 90 }} />
          <Tag delay={1.6} icon="🏠" style={{ top: 520, right: 70 }}>شقة F4</Tag>
          <Tag delay={2.0} icon="📍" style={{ top: 1180, right: 60 }}>الجزائر</Tag>
          <Tag delay={2.4} icon="📐" style={{ top: 1380, right: 90 }}><span dir="ltr">45 m²</span></Tag>
        </FadeOut>
      </Sequence>
      <Sequence name="Trust" from={Math.round(S.photosA * fps)} durationInFrames={Math.round(S.photosB * fps)} layout="none">
        <Stage justify="flex-start" pad={190}>
          <Words text={"التميز عن المنافسين\nوتعزيز *ثقة* *العملاء*"} delay={0.2} accent={A} style={H} />
        </Stage>
        <PhotoCard src="img/facade.jpg" width={620} height={490} delay={0.4} tilt={2} style={{ top: 580, right: 80 }} />
        <PhotoCard src="img/hallway.jpg" width={520} height={410} delay={1.0} tilt={-3} style={{ top: 1060, left: 80 }} />
        <Tag delay={1.5} icon="✅" style={{ top: 640, left: 60 }}>صور حقيقية</Tag>
        <Tag delay={1.9} icon="⭐" style={{ top: 1180, right: 70 }}>ثقة العملاء</Tag>
        <Tag delay={2.3} icon="📞" style={{ top: 1380, right: 110 }}>تواصل مباشر</Tag>
      </Sequence>
    </>
  );
};

/* ------------------------------------------------ 8. Models */

export const SceneModels: React.FC = () => {
  const frame = useCurrentFrame();
  const { fps } = useVideoConfig();
  const swap = 3.0;
  const rise = interpolate(frame, [0.3 * fps, 1.2 * fps], [700, 0], { ...clamp, easing: SMOOTH });
  const rotY = interpolate(frame, [0, 6.5 * fps], [-7, 7], clamp);
  const slide = interpolate(frame, [(swap - 0.25) * fps, (swap + 0.35) * fps], [0, 1], {
    ...clamp,
    easing: Easing.bezier(0.65, 0, 0.35, 1),
  });
  return (
    <>
      <Stage justify="flex-start" pad={140}>
        <Words
          text={"إذا كنتم مهتمين، لدينا *عدة* *نماذج*\nلوكالات عقارية ومشاريع للاطلاع عليها"}
          delay={0.1}
          stagger={0.08}
          accent={A}
          style={{ ...H, fontSize: 46 }}
        />
      </Stage>
      <div style={{ position: "absolute", top: 330, left: 0, right: 0, display: "flex", justifyContent: "center", translate: `0px ${rise}px` }}>
        <Phone width={660} rotY={rotY} rotX={3} glow={1}>
          <div style={{ position: "absolute", inset: 0, translate: `${-slide * 100}% 0px` }}>
            <Video src={staticFile("vid/nova.mp4")} muted style={{ width: "100%", height: "100%", objectFit: "cover" }} />
          </div>
          <Sequence from={Math.round((swap - 0.25) * fps)} layout="none">
            <div style={{ position: "absolute", inset: 0, translate: `${(1 - slide) * 100}% 0px` }}>
              <Video src={staticFile("vid/tasili-listing.mp4")} muted style={{ width: "100%", height: "100%", objectFit: "cover" }} />
            </div>
          </Sequence>
        </Phone>
      </div>
      <Sequence durationInFrames={Math.round(swap * fps)} layout="none">
        <Tag delay={1.0} icon="🏛️" style={{ top: 420, right: 70 }}><span dir="ltr">NOVA Immobilier</span></Tag>
      </Sequence>
      <Sequence from={Math.round(swap * fps)} layout="none">
        <Tag delay={0.2} icon="⛰️" style={{ top: 420, right: 70 }}><span dir="ltr">Tasili</span></Tag>
      </Sequence>
    </>
  );
};

/* ------------------------------------------------ 9. Contact */

const Btn: React.FC<{
  readonly delay: number;
  readonly bg: string;
  readonly color: string;
  readonly pulse?: boolean;
  readonly children: React.ReactNode;
}> = ({ delay, bg, color, pulse, children }) => {
  const frame = useCurrentFrame();
  const { fps } = useVideoConfig();
  const ph = ((frame - (delay + 0.9) * fps) / (1.3 * fps)) % 1;
  const ring = pulse && frame > (delay + 0.9) * fps ? ph : 1;
  return (
    <Reveal delay={delay} kind="pop" dur={0.8}>
      <div
        dir="rtl"
        style={{
          display: "flex",
          alignItems: "center",
          justifyContent: "center",
          gap: 22,
          fontSize: 52,
          fontWeight: 800,
          padding: 32,
          borderRadius: 80,
          background: bg,
          color,
          boxShadow: `0 0 0 ${ring * 44}px rgba(37,211,102,${0.55 * (1 - ring)})`,
        }}
      >
        {children}
      </div>
    </Reveal>
  );
};

export const SceneContact: React.FC = () => (
  <Stage>
    <Reveal delay={0.1} kind="pop">
      <div
        style={{
          width: 230,
          height: 230,
          borderRadius: 64,
          background: "#fff",
          display: "flex",
          alignItems: "center",
          justifyContent: "center",
          boxShadow: "0 0 80px rgba(255,154,31,.5)",
        }}
      >
        <Img src={staticFile("img/logo-white.png")} style={{ height: 180 }} />
      </div>
    </Reveal>
    <Reveal delay={0.5} kind="pop" style={{ marginTop: 50 }}>
      <div dir="rtl" style={{ fontSize: 120, fontWeight: 800, color: T.orange }}>مرحبا بيكم</div>
    </Reveal>
    <Words text="راسلونا عبر واتساب أو اتصلوا بنا" delay={1.0} style={{ ...SUB, marginTop: 10 }} />
    <Reveal delay={1.4} style={{ marginTop: 40 }}>
      <Glass style={{ borderRadius: 999, padding: "26px 60px", display: "flex", alignItems: "center", gap: 26 }}>
        <span dir="ltr" style={{ fontSize: 88, fontWeight: 800, whiteSpace: "nowrap" }}>0541 61 65 49</span>
        <span style={{ fontSize: 70 }}>📞</span>
      </Glass>
    </Reveal>
    <div style={{ width: 860, display: "flex", flexDirection: "column", gap: 30, marginTop: 56 }}>
      <Btn delay={1.9} bg={T.wa} color="#fff" pulse>💬 واتساب</Btn>
      <Btn delay={2.2} bg={`linear-gradient(135deg, ${T.orange}, ${T.orange2})`} color="#1a1206">📞 اتصال هاتفي</Btn>
    </div>
  </Stage>
);
