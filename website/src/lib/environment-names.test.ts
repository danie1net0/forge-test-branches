import assert from 'node:assert/strict';
import {test} from 'node:test';
import {branchSlug, databaseName, isDeployable} from './environment-names.ts';

const slugs = [
  ['feat/login', 'feat-login'],
  ['Feat/HU_123', 'feat-hu-123'],
  ['--feat//login--', 'feat-login'],
  ['correção', 'corre-o'],
  ['///', ''],
  ['a'.repeat(70), 'a'.repeat(63)],
  [`${'a'.repeat(62)}/b`, `${'a'.repeat(62)}-`],
];

for (const [branch, slug] of slugs) {
  test(`turns the branch "${branch}" into the slug "${slug}"`, () => {
    assert.equal(branchSlug(branch), slug);
  });
}

// The same cases, with the same results, as DatabaseNamerTest in the PHP package.
const databases = [
  ['review_', 'feat-login', 'review_feat_login'],
  ['review_', 'feat-abcdefghijklmnopqrst', 'review_feat_abcdefghijklmnopqrst'],
  ['review_', 'feat-abcdefghijklmnopqrstu', 'review_feat_abcdefghijklm_779e39'],
  ['review_', 'feat-abcdefghijkl-mnopqrstu', 'review_feat_abcdefghijkl_8d8f63'],
  ['', 'feat-abcdefghijklmnopqrstuvwxyz-0', 'feat_abcdefghijklmnopqrst_00a47b'],
];

for (const [prefix, slug, name] of databases) {
  test(`names the database of "${slug}" with the prefix "${prefix}" as "${name}"`, () => {
    assert.equal(databaseName(prefix, slug), name);
  });
}

const deployable: [string, boolean][] = [
  ['feat/login_2.0-rc', true],
  ['feat/login page', false],
  ['feat/login;rm', false],
  ['---', false],
  ['', false],
];

for (const [branch, expected] of deployable) {
  test(`${expected ? 'accepts' : 'rejects'} the branch "${branch}"`, () => {
    assert.equal(isDeployable(branch), expected);
  });
}
