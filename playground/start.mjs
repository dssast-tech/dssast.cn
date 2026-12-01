import { spawnSync } from 'node:child_process';
import { existsSync, mkdirSync, readdirSync } from 'node:fs';
import { basename } from 'node:path';
import { fileURLToPath } from 'node:url';
import { isMainThread } from 'node:worker_threads';

const projectRoot = new URL('../', import.meta.url);
const themeDir = 'themes/dssast';
const wpContent = '/wordpress/wp-content';
const localHost = '127.0.0.1';
const playgroundPort = 9400;
const browserSyncPort = 3000;

function runNpm(args, env = process.env) {
  const npmCli = process.env.npm_execpath;
  if (!npmCli) throw new Error('Run this script with npm run start.');

  const { error, status } = spawnSync(process.execPath, [npmCli, ...args], {
    cwd: projectRoot,
    env,
    stdio: 'inherit',
  });

  if (error) throw error;
  if (status !== 0) process.exit(status ?? 1);
}

function serve() {
  const pluginNames = readdirSync(new URL('plugins/', projectRoot), { withFileTypes: true })
    .filter((entry) => !entry.name.startsWith('.') && entry.name !== 'wordpress-importer')
    .filter((entry) => entry.isDirectory() || (entry.isFile() && entry.name.endsWith('.php')))
    .map((entry) => entry.name);

  const pluginMounts = pluginNames.flatMap((name) => [
    '--mount-dir', `plugins/${name}`, `${wpContent}/plugins/${name}`,
  ]);
  const pluginList = Buffer.from(JSON.stringify(pluginNames)).toString('base64');

  const env = { ...process.env };
  const forceColor = ['1', '2', '3', 'true'].includes(env.FORCE_COLOR);
  if (!process.stdout.isTTY && forceColor && !('NO_COLOR' in env)) {
    env.NODE_OPTIONS = [env.NODE_OPTIONS, `--import=${import.meta.url}`].filter(Boolean).join(' ');
  }

  const demoMode = process.env.DSSAST_PLAYGROUND_DEMO === '1';
  const siteDir = '.playground-data/wordpress';
  const storageArgs = [];
  if (!demoMode) {
    mkdirSync(new URL(siteDir, projectRoot), { recursive: true });
    storageArgs.push('--mount-dir-before-install', siteDir, '/wordpress');
    if (existsSync(new URL(siteDir + '/wp-load.php', projectRoot))) {
      storageArgs.push('--wordpress-install-mode=install-from-existing-files-if-needed');
    }
    console.log('Local WordPress database and uploads are retained in .playground-data/wordpress.');
  }

  runNpm([
    'exec', '--yes', '--', '@wp-playground/cli@3.1.65', 'server',
    '--php=8.5',
    `--port=${playgroundPort}`,
    demoMode ? '--blueprint=playground/blueprint.demo.json' : '--blueprint=playground/blueprint.json',
    '--blueprint-may-read-adjacent-files',
    '--define', 'DSSAST_PLAYGROUND_PLUGINS', pluginList,
    '--mount-dir', themeDir, `${wpContent}/${themeDir}`,
    ...storageArgs,
    ...pluginMounts,
  ], env);
}

function syncBrowser() {
  const watchedFiles = [
    `${themeDir}/dist/app.css`,
    `${themeDir}/dist/app.js`,
    `${themeDir}/style.css`,
    `${themeDir}/**/*.php`,
    'plugins/**/*.php',
    'plugins/**/*.css',
    'plugins/**/*.js',
  ];

  runNpm([
    'exec', '--yes', '--', 'browser-sync@3.0.4', 'start',
    `--proxy=http://${localHost}:${playgroundPort}`,
    `--port=${browserSyncPort}`,
    `--listen=${localHost}`,
    `--files=${watchedFiles.join(',')}`,
    '--ignore=**/vendor/**',
    '--no-open',
    '--no-ui',
    '--no-notify',
    '--no-ghost-mode',
  ]);
}

function start() {
  runNpm(['--prefix', themeDir, 'ci']);
  runNpm(['run', 'build:theme']);
  runNpm([
    'exec', '--yes', '--', 'concurrently@9.2.5',
    '--kill-others',
    '--names', 'sass,wp,sync',
    '--prefix-colors', 'cyan,green,magenta',
    `npm --prefix ${themeDir} run watch`,
    'npm run serve',
    'node playground/start.mjs sync',
  ]);
}

const entry = process.argv[1] ?? '';
if (isMainThread && entry === fileURLToPath(import.meta.url)) {
  switch (process.argv[2] ?? 'start') {
    case 'serve': serve(); break;
    case 'sync': syncBrowser(); break;
    case 'start': start(); break;
    case 'demo': process.env.DSSAST_PLAYGROUND_DEMO = '1'; start(); break;
    default: throw new Error('Expected start, serve, or sync.');
  }
} else if (isMainThread && basename(entry) === 'wp-playground.js') {
  // The CLI uses isTTY for color and TERM for its cursor-based progress display.
  process.env.TERM = 'dumb';
  process.stdout.isTTY = true;
  process.stderr.isTTY = true;
}
