import { Audio } from "@remotion/media";
import { TransitionSeries } from "@remotion/transitions";
import React from "react";
import { AbsoluteFill, interpolate, Sequence, staticFile, useVideoConfig } from "remotion";
import { TOTAL_FRAMES } from "./timing";
import "../fonts";
import { FONT } from "../fonts";
import { FilmLook, LightLeakOverlay, Particles, ProgressBar } from "../fx";
import { BrandBackground, T } from "./kit";
import {
  SceneCity,
  SceneContact,
  SceneCustomers,
  SceneModels,
  ScenePhotos,
  SceneQuestion,
  SceneSolution,
  SceneVisibility,
} from "./Scenes";
import { S } from "./timing";

const Voice: React.FC<{ readonly file: string; readonly at: number; readonly name: string }> = ({ file, at, name }) => {
  const { fps } = useVideoConfig();
  return (
    <Sequence name={name} from={Math.round(at * fps)} layout="none">
      <Audio src={staticFile(`voice/${file}`)} />
    </Sequence>
  );
};

/** Background music: quiet bed under the voice, fades in and out. */
const Music: React.FC = () => (
  <Audio
    name="Music"
    src={staticFile("music.wav")}
    volume={(f) =>
      0.13 *
      interpolate(f, [0, 20, TOTAL_FRAMES - 60, TOTAL_FRAMES], [0, 1, 1, 0], {
        extrapolateLeft: "clamp",
        extrapolateRight: "clamp",
      })
    }
  />
);

// Scene lengths come from ./timing (fitted to the voice-over). Overlays do not shorten the timeline.
export const PromoTS: React.FC = () => {
  const { fps } = useVideoConfig();
  return (
    <AbsoluteFill style={{ fontFamily: FONT, color: T.white, backgroundColor: T.bg }}>
      <Music />
      <BrandBackground />
      <Particles />
      <TransitionSeries name="Scenes">
        <TransitionSeries.Sequence name="City" durationInFrames={Math.round((S.search + S.stat) * fps)}>
          <SceneCity />
          <Voice name="Voice: city" file="v1-city.wav" at={0.4} />
          <Voice name="Voice: statistic" file="v2-stat.wav" at={S.search + 0.3} />
        </TransitionSeries.Sequence>
        <TransitionSeries.Overlay durationInFrames={30}>
          <LightLeakOverlay seed={5} />
        </TransitionSeries.Overlay>
        <TransitionSeries.Sequence name="Question" durationInFrames={Math.round(S.question * fps)}>
          <SceneQuestion />
          <Voice name="Voice: question" file="v3-question.wav" at={0.3} />
        </TransitionSeries.Sequence>
        <TransitionSeries.Overlay durationInFrames={30}>
          <LightLeakOverlay seed={8} />
        </TransitionSeries.Overlay>
        <TransitionSeries.Sequence name="Solution" durationInFrames={Math.round(S.solution * fps)}>
          <SceneSolution />
          <Voice name="Voice: solution" file="v4-solution.wav" at={0.3} />
        </TransitionSeries.Sequence>
        <TransitionSeries.Overlay durationInFrames={30}>
          <LightLeakOverlay seed={1} />
        </TransitionSeries.Overlay>
        <TransitionSeries.Sequence name="Customers chart" durationInFrames={Math.round(S.customers * fps)}>
          <SceneCustomers />
          <Voice name="Voice: customers" file="v5-customers.wav" at={0.2} />
        </TransitionSeries.Sequence>
        <TransitionSeries.Overlay durationInFrames={24}>
          <LightLeakOverlay seed={6} />
        </TransitionSeries.Overlay>
        <TransitionSeries.Sequence name="Visibility chart" durationInFrames={Math.round(S.visibility * fps)}>
          <SceneVisibility />
          <Voice name="Voice: visibility" file="v6-visibility.wav" at={0.2} />
        </TransitionSeries.Sequence>
        <TransitionSeries.Overlay durationInFrames={30}>
          <LightLeakOverlay seed={2} />
        </TransitionSeries.Overlay>
        <TransitionSeries.Sequence name="Photos" durationInFrames={Math.round((S.photosA + S.photosB) * fps)}>
          <ScenePhotos />
          <Voice name="Voice: photos" file="v7-photos.wav" at={0.2} />
        </TransitionSeries.Sequence>
        <TransitionSeries.Overlay durationInFrames={30}>
          <LightLeakOverlay seed={9} />
        </TransitionSeries.Overlay>
        <TransitionSeries.Sequence name="Models" durationInFrames={Math.round(S.models * fps)}>
          <SceneModels />
          <Voice name="Voice: models" file="v8-models.wav" at={0.2} />
        </TransitionSeries.Sequence>
        <TransitionSeries.Overlay durationInFrames={24}>
          <LightLeakOverlay seed={4} />
        </TransitionSeries.Overlay>
        <TransitionSeries.Sequence name="Contact" durationInFrames={Math.round(S.contact * fps)}>
          <SceneContact />
          <Voice name="Voice: contact" file="v9-contact.wav" at={0.3} />
        </TransitionSeries.Sequence>
      </TransitionSeries>
      <FilmLook />
      <ProgressBar />
    </AbsoluteFill>
  );
};
