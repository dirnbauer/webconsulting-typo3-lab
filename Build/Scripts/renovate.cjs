// The lab lists VCS repositories as an array. Map the exact locked package
// names to their Git tags, so the bot doesn't look them up on Packagist.
const { readFileSync } = require('node:fs');
const { repositories } = require('../../composer.json');
const { packages } = JSON.parse(readFileSync('composer.lock', 'utf8'));
const canonical = url => url.replace(/\.git$/, '');
const sources = new Set(repositories.filter(repo => repo.type === 'vcs').map(repo => canonical(repo.url)));
const packageRules = packages
  .filter(pkg => pkg.source?.type === 'git' && sources.has(canonical(pkg.source.url)))
  .map(pkg => ({
    matchManagers: ['composer'],
    matchDepNames: [pkg.name],
    overrideDatasource: 'git-tags',
    overridePackageName: pkg.source.url,
    registryUrls: [],
  }));

const password = process.env.IN2CODE_PACKAGIST_TOKEN?.trim();
module.exports = {
  packageRules,
  hostRules: password ? [{
    hostType: 'packagist',
    matchHost: 'in2code.repo.packagist.com',
    username: 'token',
    password,
  }] : [],
};
