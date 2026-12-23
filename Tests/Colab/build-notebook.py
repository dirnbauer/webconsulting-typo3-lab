"""Bundle the same public tests for a standalone Google Colab CPU session."""
import json
from pathlib import Path

root = Path(__file__).resolve().parent
files = {name: (root / name).read_text() for name in ('public.spec.cjs', 'playwright.config.cjs')}
code = '''import os, shutil, subprocess, tempfile
from pathlib import Path

work = Path(tempfile.mkdtemp(prefix="typo3-lab-"))
suite = work / "Tests/Colab"
suite.mkdir(parents=True)
files = FILES
for name, source in files.items():
    (suite / name).write_text(source)

env = dict(os.environ, PATH=str(work / "node_modules/.bin") + ":" + os.environ["PATH"])
def setup(*args):
    process = subprocess.run(args, cwd=work, env=env, capture_output=True, text=True)
    if process.returncode:
        print((process.stdout + process.stderr)[-2000:])
        process.check_returncode()

print("Installiere Playwright und Chromium …", flush=True)
setup("npm", "install", "--prefix", ".", "--no-audit", "--no-fund", "node@22", "@playwright/test@1.65.2")
setup("apt-get", "-qq", "update")
setup("apt-get", "-yqq", "install", "--no-install-recommends", "libatk-bridge2.0-0", "libxcomposite1", "libxdamage1")
setup("playwright", "install", "--only-shell", "chromium")
print("Prüfe Startseite und Solr in vier Sprachen …", flush=True)
result = subprocess.run(["playwright", "test", "-c", "Tests/Colab/playwright.config.cjs"], cwd=work, env=env, capture_output=True, text=True)
print(result.stdout[:3600], result.stderr[:1000])
report = work / "var/playwright/colab/report"
if (report / "index.html").exists():
    archive = shutil.make_archive(str(Path.cwd() / "TYPO3-Lab-Playwright"), "zip", report)
    print("Bericht und Screenshots im Dateibereich", archive)
result.check_returncode()
'''.replace("FILES", repr(files))
compile(code, "<colab>", "exec")
notebook = {
    "nbformat": 4, "nbformat_minor": 5,
    "metadata": {"kernelspec": {"display_name": "Python 3", "name": "python3"}},
    "cells": [
        {"cell_type": "markdown", "id": "intro", "metadata": {}, "source": [
            "# TYPO3 Lab · Playwright\n",
            "In einer CPU-Sitzung **Alle ausführen** wählen. Chromium prüft die öffentliche Startseite und die Suche auf Deutsch, Englisch, Ungarisch und Chinesisch bei 390 und 1440 Pixeln. Keine Anmeldung an TYPO3 und kein Zugriff auf Google Drive erforderlich.\n\n",
            "Vor dem Trennen der Sitzung bei Bedarf das ZIP herunterladen, entpacken und index.html öffnen."
        ]},
        {"cell_type": "code", "id": "smoke", "metadata": {}, "execution_count": None,
         "outputs": [], "source": code.splitlines(keepends=True)}
    ]
}
(root / "TYPO3-Lab-Playwright.ipynb").write_text(json.dumps(notebook, ensure_ascii=False, indent=1) + "\n")
