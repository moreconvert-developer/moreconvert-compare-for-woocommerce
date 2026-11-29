/**
 * MoreConvert Compare for WooCommerce gulp
 *
 * @author MoreConvert
 * @package
 */

import gulp from 'gulp';
import { src, series, parallel } from 'gulp';
import * as sassCompiler from 'sass';
import gulpSass from 'gulp-sass';
import cleanCss from 'gulp-clean-css';
import gulpif from 'gulp-if';
import rename from 'gulp-rename';
import gcmq from 'gulp-group-css-media-queries';
import babel from 'gulp-babel';
import postcss from 'gulp-postcss';

import sourcemaps from 'gulp-sourcemaps';
import autoprefixer from 'autoprefixer';
import del from 'del';
import uglify from 'gulp-uglify';
import zip from 'gulp-zip';
import info from './package.json';
import exec from 'gulp-exec';
import yargs from 'yargs';
import { execSync } from 'child_process';
import { Transform } from 'node:stream';

const PRODUCTION = !!yargs.argv.prod;
const sass = gulpSass(sassCompiler);

/* ------------------------------------------------------------------
 * Style isolation: raise every storefront selector above theme /
 * Elementor kit specificity. Doubled scope class = (0,3,0), which
 * beats `.elementor-kit-X button` (0,1,1) and `.entry-content a`-style
 * theme rules without a single !important.
 * ------------------------------------------------------------------ */
const MC_SCOPE = '.mc-compare-scope.mc-compare-scope';

// Roots that carry the scope class themselves (inline, outside the JS mount).
const MC_SELF_ROOTS = new Set([
	'.moreconvert-compare-button-wrapper',
	'.moreconvert-compare-link',
	'.moreconvert-compare-menu-item',
	'.moreconvert-compare-list-surface',
	'.mc-compare-quick',
	'.mc-compare-sidebar-fallback',
]);

// Global rules that must never be scoped.
const MC_SKIP = /^(:root|html|body|#mc-compare-print|#mc-compare-tip|#mc-compare-toast|\.no-scroll(?![\w-]))/;

const mcScopePlugin = () => {
	const skipRule = (rule) => {
		for (let p = rule.parent; p; p = p.parent) {
			if (p.type !== 'atrule') {
				continue;
			}
			if (/keyframes$/i.test(p.name)) {
				return true;
			}
			if (p.name === 'media' && /\bprint\b/.test(p.params)) {
				return true;
			}
		}
		return false;
	};

	return {
		postcssPlugin: 'mc-compare-scope',
		Rule(rule) {
			if (skipRule(rule)) {
				return;
			}
			const out = [];
			rule.selectors.forEach((sel) => {
				const s = sel.trim();
				if (!s || MC_SKIP.test(s) || s.includes('.mc-compare-scope')) {
					out.push(sel);
					return;
				}
				// Body-level lead classes: keep them outside the scope.
				const lead = s.match(/^(\.admin-bar|\[dir="rtl"\])\s+([\s\S]+)$/);
				if (lead) {
					out.push(`${lead[1]} ${MC_SCOPE} ${lead[2]}`);
					return;
				}
				// Inline roots: match the root itself AND any nested instance.
				const head = s.match(/^(\.[A-Za-z0-9_-]+)([\s\S]*)$/);
				if (head && MC_SELF_ROOTS.has(head[1])) {
					out.push(`${MC_SCOPE}${head[1]}${head[2]}`);
					out.push(`${MC_SCOPE} ${s}`);
					return;
				}
				out.push(`${MC_SCOPE} ${s}`);
			});
			rule.selectors = out;
		},
	};
};
mcScopePlugin.postcss = true;

/* The expanded bundle already carries a sourceMappingURL comment; the renamed
 * .min copy must not inherit it (it would point at the wrong map). */
const stripSourceMapComment = () =>
	new Transform({
		objectMode: true,
		transform(file, encoding, callback) {
			if (file.isBuffer()) {
				file.contents = Buffer.from(String(file.contents).replace(/\/\*# sourceMappingURL=.*?\*\//g, ''));
			}
			callback(null, file);
		},
	});
const paths = {
	styles: {
		src: ['src/**/*.scss'],
		dest: 'assets/',
	},
	images: {
		src: ['src/**/*.{jpg,jpeg,png,svg,gif,webp}'],
		dest: 'assets/',
	},
	scripts: {
		src: ['src/**/*.js'],
		dest: 'assets/',
	},
	other: {
		src: ['src/**/*', '!src/{img,css,js}', '!src/{img,css,js}/**/*'],
		dest: 'assets/',
	},
	package: {
		src: [
			'**/*',
			'options/vendor/**/*',
			'options/vendor/**/.*',
			'!.vscode',
			'!.idea',
			'!.github',
			'!.snapshots',
			'!.wordpress-org',
			'!node_modules{,/**}',
			'!packaged{,/**}',
			'!src{,/**}',
			'!.babelrc',
			'!.gitignore',
			'!.distignore',
			'!eslint.config.mjs',
			'!phpcs.xml.dist',
			'!gulpfile.babel.js',
			'!package.json',
			'!package-lock.json',
			'!options/.vscode',
			'!options/node_modules{,/**}',
			'!options/packaged{,/**}',
			'!options/src{,/**}',
			'!options/.babelrc',
			'!options/.gitignore',
			'!options/gulpfile.babel.js',
			'!options/package.json',
			'!options/package-lock.json',
		],
		dest: 'packaged',
	},
};

export const clean = () => del(['assets']);

export const styles = () => {
	return (
		gulp
			.src(paths.styles.src)
			.pipe(gulpif(!PRODUCTION, sourcemaps.init()))
			.pipe(sass({ outputStyle: 'expanded' }).on('error', sass.logError))
			.pipe(postcss([mcScopePlugin(), autoprefixer('last 30 versions', 'ie >= 10')]))
			.pipe(gcmq())
			.pipe(gulpif(!PRODUCTION, sourcemaps.write()))
			.pipe(gulp.dest(paths.styles.dest))
			.pipe(rename({ suffix: '.min' }))
			.pipe(stripSourceMapComment())
			.pipe(gulpif(PRODUCTION, cleanCss({ compatibility: 'ie8' })))
			.pipe(gulp.dest(paths.styles.dest))
	);
};

export const images = () => {
	return gulp.src(paths.images.src,{ encoding: false }).pipe(gulp.dest(paths.images.dest));
};

export const copy = () => {
	return gulp.src(paths.other.src).pipe(gulp.dest(paths.other.dest));
};

export const scripts = () => {
	return gulp
		.src(paths.scripts.src)
		.pipe(babel())
		.pipe(gulp.dest(paths.scripts.dest))
		.pipe(rename({ suffix: '.min' }))
		.pipe(gulpif(PRODUCTION, uglify()))
		.pipe(gulp.dest(paths.scripts.dest));
};

export const compress = () => {
	return gulp
		.src(paths.package.src,{ encoding: false, nodir: true })
		.pipe(zip(`${info.name}.zip`))
		.pipe(gulp.dest(paths.package.dest));
};

export const pot = () => {
	const headers = JSON.stringify({
		'Report-Msgid-Bugs-To': 'https://moreconvert.com/support/#support-form',
		'Last-Translator': 'MoreConvert',
		'Language-Team': 'MoreConvert',
	}).replace(/"/g, '\\"');
	const command = `wp i18n make-pot . languages/${info.i18n}.pot --slug=${info.i18n} --include=**/*.php --exclude=lib/**,vendor/**,node_modules/**,options/node_modules/** --package-name="${info.name}" --headers="${headers}"`;

	return src('.').pipe(exec(command)).pipe(exec.reporter());
};

export const watchChanges = () => {
	gulp.watch('src/**/*.scss', styles);
	gulp.watch('src/**/*.js', gulp.series(scripts));
	gulp.watch(paths.images.src, gulp.series(images));
gulp.watch(paths.other.src, gulp.series(copy));
};

export const phpcs = (done) => {
	const command = `phpcs .`;
	try {
		execSync(command, { stdio: 'inherit' });
		done();
	} catch (error) {
		console.error('PHPCS found some issues (see above).');
		done(error);
	}
};

export const phpcbf = (done) => {
	const command = `phpcbf .`;
	try {
		execSync(command, { stdio: 'inherit' });
		done();
	} catch (error) {
		console.error('PHPCBF encountered an error (maybe nothing to fix?).');
		done(error);
	}
};

export const dev = series(
	clean,
	parallel(styles, images, copy, scripts, phpcs),
	watchChanges
);
export const build = series(clean, parallel(styles, images, copy, scripts));
export const bundle = series(build, pot, compress);

export default dev;
