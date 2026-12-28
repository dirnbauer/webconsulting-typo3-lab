module.exports = {
  testDir: __dirname,
  testMatch: 'public.spec.cjs',
  workers: 1,
  use: { browserName: 'chromium', screenshot: 'only-on-failure' },
  outputDir: '../../var/playwright/colab/results',
  reporter: [['list'], ['html', { outputFolder: '../../var/playwright/colab/report', open: 'never' }]],
};
