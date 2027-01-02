import {useId, useState, type ReactNode} from 'react';
import Translate, {translate} from '@docusaurus/Translate';
import {branchSlug, databaseName, isDeployable} from '../lib/environment-names.ts';
import styles from './BranchPlayground.module.css';

const EXAMPLES = ['feat/new-checkout', 'fix/HU-482_payment-timeout', 'release/2027.01'];

type StopProps = {label: ReactNode; children: ReactNode};

function Stop({label, children}: StopProps) {
  return (
    <div className={styles.stop}>
      <dt>{label}</dt>
      <dd>{children}</dd>
    </div>
  );
}

function Environment({branch}: {branch: string}) {
  if (!isDeployable(branch)) {
    return (
      <p className={styles.problem}>
        <Translate id="playground.invalid">
          Use letters, numbers, slashes, dots, hyphens and underscores. The deploy script rejects any other character.
        </Translate>
      </p>
    );
  }

  const slug = branchSlug(branch);

  return (
    <dl className={styles.stops}>
      <Stop label={<Translate id="playground.site">Site</Translate>}>https://{slug}.review.example.com</Stop>
      <Stop label={<Translate id="playground.database">Database and user</Translate>}>
        {databaseName('review_', slug)}
      </Stop>
      <Stop label={<Translate id="playground.command">Command</Translate>}>
        php artisan forge-test-branches:create <span className={styles.option}>--branch={branch}</span>
      </Stop>
    </dl>
  );
}

/** Shows what the package would create for a branch, by the same naming rules. */
export default function BranchPlayground() {
  const [branch, setBranch] = useState(EXAMPLES[0]);
  const inputId = useId();

  return (
    <section
      className={styles.playground}
      aria-label={translate({id: 'playground.title', message: 'Try a branch name'})}>
      <div className={styles.origin}>
        <label htmlFor={inputId}>
          <Translate id="playground.label">Type a branch name</Translate>
        </label>
        <input
          id={inputId}
          value={branch}
          onChange={(event) => setBranch(event.target.value.trim())}
          autoComplete="off"
          autoCapitalize="off"
          spellCheck={false}
          maxLength={120}
        />
        <div className={styles.examples}>
          {EXAMPLES.map((example) => (
            <button key={example} type="button" aria-pressed={example === branch} onClick={() => setBranch(example)}>
              {example}
            </button>
          ))}
        </div>
      </div>
      <div aria-live="polite">
        <Environment branch={branch} />
      </div>
    </section>
  );
}
