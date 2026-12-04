import { Audio } from "@remotion/media";
import { TransitionSeries } from "@remotion/transitions";
import React from "react";
import { AbsoluteFill, interpolate, staticFile, useVideoConfig } from "remotion";
import "../fonts";
import { FONT } from "../fonts";
import { FilmLook, LightLeakOverlay, Particles, ProgressBar } from "../fx";
import { BrandBackground, T } from "./kit";
import {
  SceneCity,
  SceneContact,
  SceneCustomers,
  SceneLogo,
  SceneModels,
  ScenePhotos,
  SceneQuestion,
  SceneSolution,
  SceneVisibility,
} from "./Scenes";

// 3.5 + 13 + 6.5 + 8 + 5.5 + 6 + 7 + 4.5 + 4 = 58 s (overlays do not shorten the timeline)
export const PromoTS: React.FC = () => {
  const { fps, durationInFrames } = useVideoConfig();
  return (
    <AbsoluteFill style={{ fontFamily: FONT, color: T.white, backgroundColor: T.bg }}>
      <BrandBackground />
      <Particles />
      <TransitionSeries name="Scenes">
        <TransitionSeries.Sequence name="Logo" durationInFrames={3.5 * fps}>
          <SceneLogo />
        </TransitionSeries.Sequence>
        <TransitionSeries.Overlay durationInFrames={30}>
          <LightLeakOverlay seed={3} />
        </TransitionSeries.Overlay>
        <TransitionSeries.Sequence name="City" durationInFrames={13 * fps}>
          <SceneCity />
        </TransitionSeries.Sequence>
        <TransitionSeries.Overlay durationInFrames={30}>
          <LightLeakOverlay seed={5} />
        </TransitionSeries.Overlay>
        <TransitionSeries.Sequence name="Question" durationInFrames={6.5 * fps}>
          <SceneQuestion />
        </TransitionSeries.Sequence>
        <TransitionSeries.Overlay durationInFrames={30}>
          <LightLeakOverlay seed={8} />
        </TransitionSeries.Overlay>
        <TransitionSeries.Sequence name="Solution" durationInFrames={8 * fps}>
          <SceneSolution />
        </TransitionSeries.Sequence>
        <TransitionSeries.Overlay durationInFrames={30}>
          <LightLeakOverlay seed={1} />
        </TransitionSeries.Overlay>
        <TransitionSeries.Sequence name="Customers chart" durationInFrames={5.5 * fps}>
          <SceneCustomers />
        </TransitionSeries.Sequence>
        <TransitionSeries.Overlay durationInFrames={24}>
          <LightLeakOverlay seed={6} />
        </TransitionSeries.Overlay>
        <TransitionSeries.Sequence name="Visibility chart" durationInFrames={6 * fps}>
          <SceneVisibility />
        </TransitionSeries.Sequence>
        <TransitionSeries.Overlay durationInFrames={30}>
          <LightLeakOverlay seed={2} />
        </TransitionSeries.Overlay>
        <TransitionSeries.Sequence name="Photos" durationInFrames={7 * fps}>
          <ScenePhotos />
        </TransitionSeries.Sequence>
        <TransitionSeries.Overlay durationInFrames={30}>
          <LightLeakOverlay seed={9} />
        </TransitionSeries.Overlay>
        <TransitionSeries.Sequence name="Models" durationInFrames={4.5 * fps}>
          <SceneModels />
        </TransitionSeries.Sequence>
        <TransitionSeries.Overlay durationInFrames={24}>
          <LightLeakOverlay seed={4} />
        </TransitionSeries.Overlay>
        <TransitionSeries.Sequence name="Contact" durationInFrames={4 * fps}>
          <SceneContact />
        </TransitionSeries.Sequence>
      </TransitionSeries>
      <FilmLook />
      <ProgressBar />
      <Audio
        name="Music"
        src={staticFile("music58.wav")}
        volume={(f) =>
          interpolate(f, [0, fps, durationInFrames - 2 * fps, durationInFrames], [0, 0.7, 0.7, 0], {
            extrapolateLeft: "clamp",
            extrapolateRight: "clamp",
          })
        }
      />
    </AbsoluteFill>
  );
};
