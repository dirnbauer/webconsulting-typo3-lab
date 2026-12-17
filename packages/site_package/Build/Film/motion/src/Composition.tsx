import { loadFont } from "@remotion/fonts";
import {
  AbsoluteFill,
  Easing,
  Img,
  interpolate,
  staticFile,
  useCurrentFrame,
} from "remotion";
import reel from "./reel.json";

void loadFont({
  family: "Hanken",
  weight: "100 900",
  url: staticFile("brand/hanken-grotesk-latin.woff2"),
});
void loadFont({ family: "Lucide", url: staticFile("brand/lucide.woff2") });

type Cue = (typeof reel)[number];
const enter = (frame: number, start: number, duration: number) =>
  interpolate(frame, [start, start + duration], [0, 1], {
    extrapolateLeft: "clamp",
    extrapolateRight: "clamp",
    easing: Easing.bezier(0.21, 0.72, 0.19, 1),
  });

const Ribbon = ({ progress }: { progress: number }) => (
  <svg
    width="1920"
    height="1080"
    style={{ position: "absolute", inset: 0 }}
    viewBox="0 0 1920 1080"
  >
    <defs>
      <linearGradient id="tide">
        <stop stopColor="#155d73" stopOpacity="0" />
        <stop offset=".58" stopColor="#66c4e1" stopOpacity=".37" />
        <stop offset="1" stopColor="#c3fbff" stopOpacity=".56" />
      </linearGradient>
    </defs>
    <g
      fill="none"
      stroke="url(#tide)"
      strokeWidth="1.7"
      transform={`translate(${(1 - progress) * 88},0)`}
    >
      {Array.from({ length: 38 }, (_, i) => (
        <path
          key={i}
          d={`M-250 ${1020 - i * 10} C600 ${850 + i * 16} 1080 ${590 + i * 11} 1360 ${685 - i * 5} S1780 ${70 + i * 11} 2100 ${80 + i * 6}`}
        />
      ))}
    </g>
  </svg>
);

const SymbolArt = ({ cue, frame }: { cue: Cue; frame: number }) => {
  const rise = enter(frame, 0, 29);
  return (
    <div
      style={{
        position: "absolute",
        left: 1280,
        top: 262,
        width: 416,
        height: 416,
        transform: `translateY(${52 * (1 - rise)}px) rotate(-8deg) skewY(4deg)`,
      }}
    >
      {[2, 1, 0].map((n) => {
        const depth = enter(frame, n * 3, 26);
        return (
          <div
            key={n}
            style={{
              position: "absolute",
              inset: 0,
              borderRadius: 96,
              display: "grid",
              placeItems: "center",
              transform: `translate(${-n * 26 * depth}px,${n * 38 * depth}px)`,
              border: "3px solid #aff6ff88",
              background: n
                ? "linear-gradient(140deg,#66c4e18a,#0f45559a 85%)"
                : "linear-gradient(142deg,#a4e7ef 0%,#4cafc5 28%,#1b7a95 64%,#0f4555)",
              boxShadow:
                "inset 4px 5px 10px #d4fcff9c, inset -5px -5px 10px #02364470, 0 32px 50px #00182175",
            }}
          >
            {n === 0 && (
              <div
                style={{
                  fontFamily: "Lucide",
                  fontSize: 218,
                  lineHeight: 1,
                  textShadow: "0 6px 12px #00324066",
                  transform: `scale(${0.91 + 0.09 * rise})`,
                }}
              >
                {cue.glyph}
              </div>
            )}
          </div>
        );
      })}
    </div>
  );
};

const Typography = ({ cue, frame }: { cue: Cue; frame: number }) => {
  const reveal = enter(frame, 0, 18);
  const note = enter(frame, 5, 21);
  const stat = enter(frame, 1, 24);
  const size =
    cue.title.length > 37
      ? 94
      : cue.title.length > 24
        ? 108
        : cue.title.length > 14
          ? 126
          : 154;
  const isLink = /github|typo3-lab|^ollama |^pip /.test(cue.detail);
  return (
    <>
      <div
        style={{
          position: "absolute",
          left: 132,
          top: 485,
          width: 1050,
          transform: "translateY(-50%)",
        }}
      >
        <div
          style={{
            display: "flex",
            gap: 24,
            alignItems: "center",
            color: "#94e3ef",
            fontWeight: 720,
            fontSize: 36,
            textTransform: "uppercase",
            letterSpacing: 4,
          }}
        >
          <div
            style={{
              width: 84,
              height: 5,
              background: "#66c4e1",
              transformOrigin: "left",
              transform: `scaleX(${0.2 + 0.8 * reveal})`,
            }}
          />
          {cue.kicker}
        </div>
        <div
          style={{
            fontSize: size,
            fontWeight: 770,
            lineHeight: 1.04,
            letterSpacing: "-0.045em",
            textWrap: "balance",
            marginTop: 28,
            transform: `translateY(${(1 - reveal) * 34}px)`,
            opacity: 0.45 + 0.55 * reveal,
          }}
        >
          {cue.title}
        </div>
        {cue.detail && (
          <div
            style={{
              fontSize: isLink ? Math.min(46, 1890 / cue.detail.length) : 50,
              maxWidth: isLink ? 1150 : 950,
              lineHeight: 1.18,
              color: "#d4f1f5",
              textWrap: "balance",
              letterSpacing: "-0.015em",
              fontWeight: 500,
              marginTop: 32,
              opacity: note,
              transform: `translateY(${18 * (1 - note)}px)`,
            }}
          >
            {cue.detail}
          </div>
        )}
      </div>
      {cue.figure ? (
        <div
          style={{
            position: "absolute",
            left: 1140,
            top: 476,
            width: 650,
            transform: `translateY(-50%) scale(${0.89 + 0.11 * stat})`,
            textAlign: "center",
            opacity: 0.45 + 0.55 * stat,
          }}
        >
          <div
            style={{
              fontSize: cue.figure.length > 4 ? 154 : 226,
              lineHeight: 1,
              fontWeight: 770,
              letterSpacing: "-.06em",
              color: "#a9eff6",
            }}
          >
            {cue.figure}
          </div>
          <div style={{ fontWeight: 550, fontSize: 45, marginTop: 18 }}>
            {cue.unit}
          </div>
        </div>
      ) : (
        <SymbolArt cue={cue} frame={frame} />
      )}
    </>
  );
};

export const Title = ({ cue }: { cue: Cue }) => {
  const frame = useCurrentFrame();
  const portrait = cue.id === "usability-slogans";
  return (
    <AbsoluteFill
      style={{
        background:
          "radial-gradient(ellipse at 83% 30%, #215d6c 0%, #102f3a 41%, #08191f 81%)",
        fontFamily: "Hanken",
        color: "white",
        overflow: "hidden",
      }}
    >
      <AbsoluteFill style={{ opacity: cue.figure ? 0.22 : 1 }}>
        <Ribbon progress={enter(frame, 0, 35)} />
      </AbsoluteFill>
      <Img
        src={staticFile("brand/webconsulting-logo-dark.svg")}
        style={{ position: "absolute", left: 132, top: 100, width: 356 }}
      />
      {portrait ? (
        <div
          style={{
            position: "absolute",
            left: 132,
            top: 289,
            transform: `translateY(${40 * (1 - enter(frame, 0, 24))}px)`,
          }}
        >
          <div
            style={{ fontWeight: 720, fontSize: 138, letterSpacing: "-.04em" }}
          >
            {cue.title}
          </div>
          <div style={{ fontSize: 82, color: "#a9eff6" }}>{cue.detail}</div>
        </div>
      ) : (
        <Typography cue={cue} frame={frame} />
      )}
    </AbsoluteFill>
  );
};
