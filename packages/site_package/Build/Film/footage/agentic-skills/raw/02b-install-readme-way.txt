$ cd typo3-skills && ./install.sh --project-only   # the README way, in the clone itself
╔══════════════════════════════════════════════════════════════╗
║     TYPO3 Agent Skills Installer                     ║
║     Core — Cursor · Claude · Gemini · Codex · Windsurf      ║
╚══════════════════════════════════════════════════════════════╝

→ Detected: Running on local machine
⚠ Warning: Could not detect project root. Using script directory.
→ Using pinned vendor sources. Refresh explicitly with scripts/sync_netresearch.py --cache PATH --write.
Refreshed README/AGENTS/VENDORED inventories: 61 skills, 16 pinned Netresearch skills.
Upstream attribution guardrails passed for 55 upstream-derived skills.

→ Generating catalog and cross-client files...
Wrote ~/projects/film-runs/agentic-skills/readme-way/catalog/skill-sources.json
Wrote ~/projects/film-runs/agentic-skills/readme-way/catalog/skill-audit.md
  ✓ catalog/skill-sources.json + catalog/skill-audit.md (61 skills)
  ✓ CLAUDE.md (61 skills)
  ✓ GEMINI.md (61 skills)
  ✓ .windsurfrules (61 skills)
  ✓ .github/copilot-instructions.md (61 skills)
Gemini extension manifest: generated

→ Skipping user-level installation (--project-only)

→ Installing project-level skills...
  ✓ Generic agents (.agents/skills): 61 skills available
  ✓ Claude Code (.claude/skills): 61 skills available
  ✓ Cursor (.cursor/skills): 61 skills available
  ✓ Gemini CLI (.gemini/skills): 61 skills available
  ✓ Codex (.codex/skills): 61 skills available
  ✓ Windsurf (.windsurf/skills): 61 skills available

→ Installing Cursor rules (.mdc) for backwards compatibility...
  ✓ Cursor rules: 61 .mdc files created

→ Cross-client files already in place (standalone install)
  catalog/skill-sources.json, catalog/skill-audit.md,
  AGENTS.md, CLAUDE.md, GEMINI.md, .windsurfrules,
  .github/copilot-instructions.md, gemini-extension.json

═══════════════════════════════════════════════════════════════
Installation Complete!

Project-level skills installed to:
  .agents/skills/
  .claude/skills/
  .cursor/skills/    .cursor/rules/*.mdc
  .gemini/skills/
  .codex/skills/
  .windsurf/skills/

Generated catalog and cross-client files:
  catalog/skill-sources.json       → Skill source/provenance catalog
  catalog/skill-audit.md           → Skill structure/source audit
  AGENTS.md                        → Copilot, Codex, Windsurf, Cline, Aider
  CLAUDE.md                        → Claude Code
  GEMINI.md                        → Gemini CLI, Antigravity
  .windsurfrules                   → Windsurf
  .github/copilot-instructions.md  → GitHub Copilot
  gemini-extension.json            → Gemini CLI native extension package
  Selected client: all

Next steps:
  1. Restart your IDE / CLI to discover skills
  2. Cursor: type / in Agent chat
  3. Gemini CLI: run 'gemini skills list'
  4. Codex: skills appear automatically
  5. Windsurf: @skill-name or auto-activation
  6. Project rules point to full skill directories; keep symlinks intact
═══════════════════════════════════════════════════════════════
exit=0
