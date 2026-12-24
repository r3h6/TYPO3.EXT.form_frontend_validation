const { defineConfig } = require('@playwright/test');

module.exports = defineConfig({
  testDir: 'Tests/JavaScript',
  outputDir: 'var/playwright',
  forbidOnly: Boolean(process.env.CI),
});
