# Public TYPO3 Lab smoke tests

Open `TYPO3-Lab-Playwright.ipynb` in Google Colab, choose a standard CPU runtime and run all cells. No TYPO3 credentials, repository access or mounted Drive are needed. The notebook installs temporary browser dependencies and runs Chromium with one worker. Download `TYPO3-Lab-Playwright.zip` from the Files sidebar before deleting the runtime. Extract it and open `index.html`. The output in the notebook retains the test summary.

The checks visit the homepage and search for Desiderio in English, German, Hungarian and Chinese at 390 and 1440 CSS pixels. They check language, main content, ten search results, horizontal overflow, uncaught script errors and same-origin HTTP 5xx responses during the visit. The HTML report contains viewport captures. These tests use desktop Chromium at two widths and do not emulate mobile hardware or test the backend.

Run the same suite from the repository root with the project's Playwright and Chromium installed.

```sh
node_modules/.bin/playwright test -c Tests/Colab/playwright.config.cjs
```

Open `var/playwright/colab/report/index.html`. After changing the spec or config, regenerate the portable notebook with `python3 Tests/Colab/build-notebook.py` and upload the new notebook to Colab. The Drive copy is independent of Git. Keep private route checks, API tokens and cookies out of these files.
