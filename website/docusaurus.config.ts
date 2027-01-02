import {themes as prismThemes} from 'prism-react-renderer';
import type {Config} from '@docusaurus/types';
import type * as Preset from '@docusaurus/preset-classic';

const repository = 'https://github.com/danie1net0/forge-test-branches';
const packagist = 'https://packagist.org/packages/ddr/forge-test-branches';

const config: Config = {
  title: 'Forge Test Branches',
  tagline: 'A Laravel Forge site, with its own database and SSL, for each git branch.',
  favicon: 'img/favicon.svg',

  future: {
    v4: true,
    faster: true,
  },

  url: 'https://danie1net0.github.io',
  baseUrl: '/forge-test-branches/',
  organizationName: 'danie1net0',
  projectName: 'forge-test-branches',
  trailingSlash: false,

  onBrokenLinks: 'throw',
  onBrokenAnchors: 'throw',

  i18n: {
    defaultLocale: 'en',
    locales: ['en', 'pt-BR'],
    localeConfigs: {
      en: {label: 'English'},
      'pt-BR': {label: 'Português (Brasil)'},
    },
  },

  presets: [
    [
      'classic',
      {
        docs: {
          sidebarPath: './sidebars.ts',
          editUrl: `${repository}/tree/master/website/`,
          editLocalizedFiles: true,
        },
        blog: false,
        theme: {
          customCss: './src/css/custom.css',
        },
      } satisfies Preset.Options,
    ],
  ],

  themes: [
    [
      '@easyops-cn/docusaurus-search-local',
      {
        hashed: true,
        language: ['en', 'pt'],
        indexBlog: false,
        highlightSearchTermsOnTargetPage: true,
        explicitSearchResultPath: true,
      },
    ],
  ],

  themeConfig: {
    image: 'img/social-card.png',
    colorMode: {
      respectPrefersColorScheme: true,
    },
    navbar: {
      title: 'Forge Test Branches',
      logo: {alt: '', src: 'img/logo.svg', srcDark: 'img/logo-dark.svg'},
      items: [
        {type: 'docSidebar', sidebarId: 'docs', position: 'left', label: 'Docs'},
        {to: '/docs/reference/configuration', label: 'Configuration', position: 'left'},
        {to: '/docs/troubleshooting', label: 'Troubleshooting', position: 'left'},
        {type: 'localeDropdown', position: 'right'},
        {href: repository, label: 'GitHub', position: 'right'},
      ],
    },
    footer: {
      links: [
        {
          title: 'Learn',
          items: [
            {label: 'Getting started', to: '/docs/getting-started'},
            {label: 'GitLab CI', to: '/docs/ci/gitlab'},
            {label: 'GitHub Actions', to: '/docs/ci/github-actions'},
          ],
        },
        {
          title: 'Look up',
          items: [
            {label: 'Commands', to: '/docs/reference/commands'},
            {label: 'Configuration', to: '/docs/reference/configuration'},
            {label: 'Troubleshooting', to: '/docs/troubleshooting'},
          ],
        },
        {
          title: 'Project',
          items: [
            {label: 'GitHub', href: repository},
            {label: 'Packagist', href: packagist},
            {label: 'Releases', href: `${repository}/releases`},
          ],
        },
      ],
      copyright: 'MIT License. Not affiliated with Laravel Forge.',
    },
    prism: {
      theme: prismThemes.github,
      darkTheme: prismThemes.nightOwl,
      additionalLanguages: ['php', 'bash', 'yaml', 'json', 'ini'],
    },
    tableOfContents: {minHeadingLevel: 2, maxHeadingLevel: 3},
  } satisfies Preset.ThemeConfig,
};

export default config;
