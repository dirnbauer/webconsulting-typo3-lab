// The lab lists VCS repositories as an array. Map the exact locked package
// names to their Git tags, so the bot doesn't look them up on Packagist.
const { readFileSync } = require('node:fs');
const { repositories } = require('../../composer.json');
const { packages, 'packages-dev': devPackages = [] } = JSON.parse(readFileSync('composer.lock', 'utf8'));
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

// The lockfile distinguishes packages maintained here from published packages
// in the same vendor namespace. Follow that distinction when a package moves.
const localPackages = [...packages, ...devPackages]
  .filter(pkg => pkg.dist?.type === 'path')
  .map(pkg => pkg.name);
if (localPackages.length) {
  packageRules.push({
    matchManagers: ['composer'],
    matchDepNames: localPackages,
    enabled: false,
  });
}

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
