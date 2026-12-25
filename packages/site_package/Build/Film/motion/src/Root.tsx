import { Composition, Sequence } from "remotion";
import { Title } from "./Composition";
import reel from "./reel.json";

const Reel = () =>
  reel.map((cue, i) => (
    <Sequence
      key={i}
      from={i * cue.frames}
      durationInFrames={cue.frames}
      name={cue.id}
    >
      <Title cue={cue} />
    </Sequence>
  ));
export const RemotionRoot = () => (
  <Composition
    id="Webconsulting"
    component={Reel}
    durationInFrames={reel.length * reel[0].frames}
    fps={30}
    width={1920}
    height={1080}
  />
);
