import { Audio } from "@remotion/media";
import { linearTiming, TransitionSeries } from "@remotion/transitions";
import { fade } from "@remotion/transitions/fade";
import React from "react";
import { AbsoluteFill, interpolate, staticFile, useVideoConfig } from "remotion";
import "./fonts";
import { FONT } from "./fonts";
import { Background, FilmLook, LightLeakOverlay, Particles, ProgressBar } from "./fx";
import {
  SceneBenefits,
  SceneContact,
  SceneModels,
  SceneQuestion,
  SceneSearch,
  SceneStat,
  SceneWebsite,
} from "./scenes";
import { C } from "./ui";

// 210 + 180 + 195 + 195 + 330 + 135 + 135 − 2 × 15 (fades) = 1350 frames = 45 s
export const Promo: React.FC = () => {
  const { fps, durationInFrames } = useVideoConfig();
  return (
    <AbsoluteFill style={{ fontFamily: FONT, color: C.white, backgroundColor: C.navy }}>
      <Background />
      <Particles />
      <TransitionSeries name="Scenes">
        <TransitionSeries.Sequence name="Google" durationInFrames={7 * fps}>
          <SceneSearch />
        </TransitionSeries.Sequence>
        <TransitionSeries.Overlay durationInFrames={30}>
          <LightLeakOverlay seed={1} />
        </TransitionSeries.Overlay>
        <TransitionSeries.Sequence name="Statistic" durationInFrames={6 * fps}>
          <SceneStat />
        </TransitionSeries.Sequence>
        <TransitionSeries.Transition presentation={fade()} timing={linearTiming({ durationInFrames: 15 })} />
        <TransitionSeries.Sequence name="Question" durationInFrames={6.5 * fps}>
          <SceneQuestion />
        </TransitionSeries.Sequence>
        <TransitionSeries.Overlay durationInFrames={30}>
          <LightLeakOverlay seed={4} />
        </TransitionSeries.Overlay>
        <TransitionSeries.Sequence name="Website" durationInFrames={6.5 * fps}>
          <SceneWebsite />
        </TransitionSeries.Sequence>
        <TransitionSeries.Overlay durationInFrames={30}>
          <LightLeakOverlay seed={7} />
        </TransitionSeries.Overlay>
        <TransitionSeries.Sequence name="Benefits" durationInFrames={11 * fps}>
          <SceneBenefits />
        </TransitionSeries.Sequence>
        <TransitionSeries.Transition presentation={fade()} timing={linearTiming({ durationInFrames: 15 })} />
        <TransitionSeries.Sequence name="Models" durationInFrames={4.5 * fps}>
          <SceneModels />
        </TransitionSeries.Sequence>
        <TransitionSeries.Overlay durationInFrames={30}>
          <LightLeakOverlay seed={2} />
        </TransitionSeries.Overlay>
        <TransitionSeries.Sequence name="Contact" durationInFrames={4.5 * fps}>
          <SceneContact />
        </TransitionSeries.Sequence>
      </TransitionSeries>
      <FilmLook />
      <ProgressBar />
      <Audio
        name="Music"
        src={staticFile("music.wav")}
        volume={(f) =>
          interpolate(f, [0, fps, durationInFrames - 2 * fps, durationInFrames], [0, 0.8, 0.8, 0], {
            extrapolateLeft: "clamp",
            extrapolateRight: "clamp",
          })
        }
      />
    </AbsoluteFill>
  );
};
