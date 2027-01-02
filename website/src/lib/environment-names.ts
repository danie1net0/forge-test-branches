import {md5} from 'js-md5';

/** Same limits as BranchSanitizer and DatabaseNamer, in the PHP package. */
const MAX_SLUG_LENGTH = 63;
const MAX_DATABASE_NAME_LENGTH = 32;
const HASH_LENGTH = 6;

/** The names DeploymentScriptBuilder accepts. */
const DEPLOYABLE_BRANCH = /^[a-zA-Z0-9/_\-.]+$/;

export function branchSlug(branch: string): string {
  return branch
    .replace(/[^a-zA-Z0-9]+/g, '-')
    .replace(/^-|-$/g, '')
    .slice(0, MAX_SLUG_LENGTH)
    .toLowerCase();
}

export function databaseName(prefix: string, slug: string): string {
  const name = prefix + slug.replaceAll('-', '_');

  if (name.length <= MAX_DATABASE_NAME_LENGTH) {
    return name;
  }

  const shortened = name.slice(0, MAX_DATABASE_NAME_LENGTH - HASH_LENGTH - 1).replace(/_+$/, '');

  return `${shortened}_${md5(slug).slice(0, HASH_LENGTH)}`;
}

export function isDeployable(branch: string): boolean {
  return DEPLOYABLE_BRANCH.test(branch) && branchSlug(branch) !== '';
}
