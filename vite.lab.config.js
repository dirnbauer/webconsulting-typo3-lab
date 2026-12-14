import base from "./vite.config.js";
import { diagramThemes } from "./Build/Scripts/diagram-themes.mjs";

// The public starter ships the shared Vite config without Lab content.
export default { ...base, plugins: [...base.plugins, diagramThemes()] };
