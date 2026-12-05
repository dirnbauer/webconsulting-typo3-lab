/**
 * ffmpeg arguments shared by every encode of render-films.mjs, kept here so
 * Tests/JavaScript/FilmEncoding.test.mjs can check them without a browser.
 *
 * Colour: Playwright's JPEG frames are full-range BT.601 YCbCr. Passed through
 * `-pix_fmt yuv420p` alone they stayed full range and were tagged `pc`/bt470bg
 * (ffprobe: yuvj420p), which players that ignore the flag show with crushed
 * blacks (WP7 audit 2026-12). The frames are now converted to limited range
 * and the BT.709 matrix, and tagged as such, in the intermediate and again in
 * the web encode.
 */

/** Convert (not merely re-flag) to limited-range BT.709, then tag the frames. */
export const LIMITED_RANGE_FILTER = [
    'scale=in_range=pc:out_range=tv:in_color_matrix=bt601:out_color_matrix=bt709',
    'format=yuv420p',
    'setparams=range=tv:colorspace=bt709:color_primaries=bt709:color_trc=bt709',
].join(',');

/** The stream tags x264 writes into the bitstream (VUI) and the MP4. */
export const BT709_TAGS = ['-color_range', 'tv', '-colorspace', 'bt709', '-color_primaries', 'bt709', '-color_trc', 'bt709'];

/** AAC bitrate of the soundtrack. 112k is what every committed film has; the owner decides on a lower one (audit: 80k). */
export const DEFAULT_AUDIO_BITRATE = '112k';

/** `--audio-bitrate=80k` or `=96000`, validated; undefined gives the default. */
export function audioBitrate(value) {
    if (value === undefined || value === '') return DEFAULT_AUDIO_BITRATE;
    const match = /^(\d+)(k?)$/.exec(String(value));
    const bits = match ? Number(match[1]) * (match[2] ? 1000 : 1) : NaN;
    if (!(bits >= 48000 && bits <= 320000)) throw new Error(`--audio-bitrate must be between 48k and 320k, got ${value}`);
    return match[2] ? `${match[1]}k` : match[1];
}

/** Frames from the browser (JPEG on stdin) into an x264 intermediate. */
export function intermediateArgs({ fps, crf, preset, output }) {
    return ['-f', 'image2pipe', '-framerate', String(fps), '-c:v', 'mjpeg', '-i', '-',
        '-vf', LIMITED_RANGE_FILTER, '-c:v', 'libx264', '-preset', preset, '-crf', String(crf), '-pix_fmt', 'yuv420p', ...BT709_TAGS, output];
}

/** The intermediate into the web MP4 (picture only; the soundtrack is muxed later). */
export function webArgs({ input, crf, output }) {
    return ['-i', input, '-c:v', 'libx264', '-preset', 'veryslow', '-crf', String(crf), '-profile:v', 'high', '-level', '4.1', '-refs', '4', '-bf', '5',
        '-pix_fmt', 'yuv420p', ...BT709_TAGS, '-movflags', '+faststart', '-an', output];
}

/** Soundtrack encode settings. */
export function audioArgs(bitrate = DEFAULT_AUDIO_BITRATE) {
    return ['-c:a', 'aac', '-b:a', bitrate, '-ar', '44100'];
}
