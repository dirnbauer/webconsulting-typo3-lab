"""typo3-upgrade-effort-model, phases 5 and 6, for film-upgrade-demo (13.4.40 -> 14.3).
Inputs are the observed facts of evidence/01-03; hours and multipliers are the skill's own
tables (SKILL.md baselines v13 -> v14.3, references/extension-classification.md,
references/risk-multipliers.md, references/rector-coverage.md). No calibration (factor 1.0):
the model is calibration-free and this team has no historical data in it."""
rows = [
    # name, installed, target, category, (low, high) hours, multipliers {trigger: factor}, rector applies
    ("27 TYPO3 system extensions", "13.4.40", "14.3.12", "TYPO3 Core", (0, 0), {}, False),
    ("bk2k/bootstrap-package", "15.0.4", "16.0.1 (^13.4 || ^14.3)", "Public third-party (active)", (0, 4), {}, False),
    ("typo3/cms-introduction", "4.7.0", "none stable; 5.0.x-dev (^13.4 || ^14.3)", "Public third-party (stale)", (2, 4), {}, False),
    ("Project (site config, 3 sys_template records)", "-", "-", "Project ops", (0.5, 1), {}, False),
]
CALIBRATION = 1.0
total = [0.0, 0.0]
print(f"{'Extension':48} {'Installed':10} {'Target':38} {'Category':28} {'Risk':6} {'Hours':>9}")
for name, inst, target, cat, (lo, hi), mult, rector in rows:
    factor = 1.0
    for f in mult.values():
        factor *= f
    if rector:
        factor *= 0.85
    lo_h, hi_h = lo * factor * CALIBRATION, hi * factor * CALIBRATION
    risk = {"TYPO3 Core": "low", "Public third-party (active)": "low", "Public third-party (stale)": "medium", "Project ops": "low"}[cat]
    total[0] += lo_h; total[1] += hi_h
    print(f"{name:48} {inst:10} {target:38} {cat:28} {risk:6} {lo_h:>4g}–{hi_h:g} h")
print(f"{'Total (calibration 1.0; Phase 4 found no trigger, so no multiplier applies)':133} {total[0]:>4g}–{total[1]:g} h")
