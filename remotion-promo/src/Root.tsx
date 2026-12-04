import { Composition } from "remotion";
import { Promo } from "./Promo";
import { PromoTS } from "./ts/PromoTS";

export const RemotionRoot: React.FC = () => {
  return (
    <>
      <Composition
        id="PromoTS"
        component={PromoTS}
        durationInFrames={1740}
        fps={30}
        width={1080}
        height={1920}
      />
      <Composition
        id="PromoDZ"
        component={Promo}
        durationInFrames={1350}
        fps={30}
        width={1080}
        height={1920}
      />
    </>
  );
};
