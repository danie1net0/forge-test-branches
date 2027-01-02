import Link from '@docusaurus/Link';
import Translate, {translate} from '@docusaurus/Translate';
import Heading from '@theme/Heading';
import CodeBlock from '@theme/CodeBlock';
import Layout from '@theme/Layout';
import BranchPlayground from '../components/BranchPlayground';
import Lifecycle from '../components/Lifecycle';
import styles from './index.module.css';

const INSTALL = `composer require ddr/forge-test-branches
php artisan forge-test-branches:install
php artisan forge-test-branches:create --branch=feat/new-checkout`;

function Hero() {
  return (
    <header className={styles.hero}>
      <Heading as="h1">
        <Translate id="home.title">Every branch gets its own site</Translate>
      </Heading>
      <p className={styles.lead}>
        <Translate id="home.lead">
          Forge Test Branches creates a Laravel Forge site for a git branch, with database, SSL and deploy, and removes
          everything when the branch is gone.
        </Translate>
      </p>
      <div className={styles.actions}>
        <Link className="button button--primary button--lg" to="/docs/getting-started">
          <Translate id="home.start">Get started</Translate>
        </Link>
        <Link className={styles.secondary} to="/docs/introduction">
          <Translate id="home.introduction">See what it does</Translate>
        </Link>
      </div>
    </header>
  );
}

function Install() {
  return (
    <section className={styles.install}>
      <div>
        <Heading as="h2">
          <Translate id="home.install.title">Three commands to the first environment</Translate>
        </Heading>
        <p>
          <Translate id="home.install.text">
            The installer asks for the Forge token, the organization, the server and the domain, and can add the jobs to
            your GitLab pipeline.
          </Translate>
        </p>
        <p>
          <Translate id="home.install.requirements">
            It needs PHP 8.4, Laravel 12.21 or later and a server on Laravel Forge.
          </Translate>
        </p>
      </div>
      <CodeBlock language="bash">{INSTALL}</CodeBlock>
    </section>
  );
}

function NextSteps() {
  return (
    <section>
      <Heading as="h2">
        <Translate id="home.next.title">Where to go from here</Translate>
      </Heading>
      <ul className={styles.next}>
        <li>
          <Link to="/docs/ci/gitlab">
            <Translate id="home.next.gitlab">Run it on GitLab CI</Translate>
          </Link>
          <Translate id="home.next.gitlab.text">A manual job on each merge request, and another that cleans up.</Translate>
        </li>
        <li>
          <Link to="/docs/ci/github-actions">
            <Translate id="home.next.github">Run it on GitHub Actions</Translate>
          </Link>
          <Translate id="home.next.github.text">A workflow that follows the life of the pull request.</Translate>
        </li>
        <li>
          <Link to="/docs/guides/environment-variables">
            <Translate id="home.next.variables">Set the variables of each environment</Translate>
          </Link>
          <Translate id="home.next.variables.text">Sandbox credentials, URLs and prefixes built from the branch.</Translate>
        </li>
        <li>
          <Link to="/docs/guides/cleanup">
            <Translate id="home.next.cleanup">Remove what is no longer used</Translate>
          </Link>
          <Translate id="home.next.cleanup.text">Webhook, pipeline or a scheduled sweep of orphans.</Translate>
        </li>
      </ul>
    </section>
  );
}

export default function Home() {
  return (
    <Layout
      description={translate({
        id: 'home.description',
        message: 'Review environments on Laravel Forge for each git branch, with database, SSL and automatic cleanup.',
      })}>
      <main className={styles.home}>
        <div className={styles.opening}>
          <Hero />
          <BranchPlayground />
        </div>
        <section>
          <Heading as="h2">
            <Translate id="home.lifecycle.title">It lives as long as the branch</Translate>
          </Heading>
          <Lifecycle />
        </section>
        <Install />
        <NextSteps />
      </main>
    </Layout>
  );
}
