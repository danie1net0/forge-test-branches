import type {ReactNode} from 'react';
import Translate from '@docusaurus/Translate';
import styles from './Lifecycle.module.css';

type Stage = {id: string; track: string; title: ReactNode; text: ReactNode};

/** Each track is one quarter of the branch line, drawn on a 100 x 60 box above the trunk. */
const STAGES: Stage[] = [
  {
    id: 'open',
    track: 'M10,54 C40,54 40,10 70,10 L100,10',
    title: <Translate id="lifecycle.open.title">You open a merge request</Translate>,
    text: (
      <Translate id="lifecycle.open.text">
        The pipeline offers the job that creates the environment, or you run the command yourself.
      </Translate>
    ),
  },
  {
    id: 'create',
    track: 'M0,10 L100,10',
    title: <Translate id="lifecycle.create.title">The environment goes up</Translate>,
    text: (
      <Translate id="lifecycle.create.text">
        Database, user, site, environment file, deploy script and certificate, in this order.
      </Translate>
    ),
  },
  {
    id: 'push',
    track: 'M0,10 L100,10',
    title: <Translate id="lifecycle.push.title">Each push deploys</Translate>,
    text: (
      <Translate id="lifecycle.push.text">
        Forge deploys the branch again, and whoever reviews it keeps using the same address.
      </Translate>
    ),
  },
  {
    id: 'delete',
    track: 'M0,10 L30,10 C60,10 60,54 90,54',
    title: <Translate id="lifecycle.delete.title">The branch is deleted</Translate>,
    text: (
      <Translate id="lifecycle.delete.text">
        A webhook removes the site, the database and the user. Nothing is left on the server.
      </Translate>
    ),
  },
];

export default function Lifecycle() {
  return (
    <ol className={styles.lifecycle}>
      {STAGES.map((stage) => (
        <li key={stage.id} className={styles[stage.id]}>
          <div className={styles.track} aria-hidden="true">
            <svg viewBox="0 0 100 60" preserveAspectRatio="none">
              <path className={styles.trunk} d="M0,54 L100,54" />
              <path className={styles.branch} d={stage.track} />
            </svg>
            <span className={styles.station} />
          </div>
          <h3>{stage.title}</h3>
          <p>{stage.text}</p>
        </li>
      ))}
    </ol>
  );
}
