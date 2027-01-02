import type {SidebarsConfig} from '@docusaurus/plugin-content-docs';

const sidebars: SidebarsConfig = {
  docs: [
    'introduction',
    'getting-started',
    'forge-setup',
    {
      type: 'category',
      label: 'Guides',
      collapsed: false,
      items: ['guides/environment-variables', 'guides/deploy-script', 'guides/private-packages', 'guides/cleanup'],
    },
    {
      type: 'category',
      label: 'Continuous integration',
      collapsed: false,
      items: ['ci/gitlab', 'ci/github-actions'],
    },
    {
      type: 'category',
      label: 'Reference',
      collapsed: false,
      items: ['reference/commands', 'reference/configuration', 'reference/php-api', 'reference/how-it-works'],
    },
    'troubleshooting',
    'upgrading',
  ],
};

export default sidebars;
