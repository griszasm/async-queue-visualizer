import * as esbuild from 'esbuild';

const options = {
  entryPoints: ['assets/app.ts', 'assets/styles/app.css'],
  bundle: true,
  minify: false,
  sourcemap: true,
  outdir: 'public/build',
  entryNames: 'app',
  logLevel: 'info',
};

if (process.argv.includes('--watch')) {
  const context = await esbuild.context(options);
  await context.watch();
  console.log('Watching TypeScript assets');
} else {
  await esbuild.build(options);
}
