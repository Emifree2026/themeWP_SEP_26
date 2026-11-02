/**
 * Elementor 4 atomic element + style builders.
 *
 * An element node looks like this (ground truth from a live Elementor 4.3.5
 * document — post 72 of the Emifree landing site):
 *
 * {
 *   id: "49847864",
 *   elType: "e-flexbox",                 // or "widget" + widgetType
 *   settings: { classes: { $$type: "classes", value: ["e-…"] }, … },
 *   elements: [ …children… ],
 *   isInner: false,
 *   styles: {
 *     "e-225deb18-a850": {
 *       id: "e-225deb18-a850",
 *       label: "local",
 *       type: "class",
 *       variants: [
 *         { meta: { breakpoint: "desktop", state: null },
 *           props: { …typed props… },
 *           custom_css: { raw: "<base64>" } | null }
 *       ]
 *     }
 *   },
 *   editor_settings: { title: "hero-root" },
 *   version: "0.0"
 * }
 */

import { compileCss, encodeCustomCss } from './css.mjs';

/* ------------------------------------------------------------------ *
 * Identifiers
 * ------------------------------------------------------------------ */

const ID_ALPHABET = 'abcdefghijklmnopqrstuvwxyz0123456789';
const HEX = '0123456789abcdef';

const usedElementIds = new Set();
const usedStyleIds = new Set();

/**
 * 32-bit integer hash (murmur3 finaliser).
 *
 * A plain LCG is not good enough here: its low bits have a period of 16,
 * so taking `value % 16` for the hex digits produced a repeating pattern
 * and the id space collapsed. This mixer spreads a seed over all 32 bits.
 */
const mix = (x) => {
	let z = (x + 0x9e3779b9) >>> 0;
	z = Math.imul(z ^ (z >>> 16), 0x21f0aaad) >>> 0;
	z = Math.imul(z ^ (z >>> 15), 0x735a2d97) >>> 0;
	return (z ^ (z >>> 15)) >>> 0;
};

/** Derive `length` characters of `alphabet` from a 32-bit hash. */
const idFrom = (hash, length, alphabet) => {
	let out = '';
	let s = hash;
	for (let i = 0; i < length; i++) {
		s = mix(s);
		out += alphabet[s % alphabet.length];
	}
	return out;
};

/**
 * Deterministic 7-character alphanumeric element id (brief rule 1).
 * Seeded so a rebuild of the same source produces the same ids.
 */
export function elementId(seed = 1) {
	for (let attempt = 0; attempt < 10000; attempt++) {
		const hash = mix((seed * 2654435761 + attempt * 40503) >>> 0);
		const id = idFrom(hash, 7, ID_ALPHABET);
		if (!usedElementIds.has(id)) {
			usedElementIds.add(id);
			return id;
		}
	}
	throw new Error('elementId: exhausted the id space');
}

/**
 * Elementor style-object id, e.g. "e-225deb18-a850".
 *
 * The id doubles as the CSS class that carries the element's styles, so it
 * has to be unique across the whole document.
 */
export function styleId(seed = 1) {
	for (let attempt = 0; attempt < 10000; attempt++) {
		const hash = mix(((seed + attempt * 7919) * 2246822519) >>> 0);
		const hex = idFrom(hash, 12, HEX);
		const id = `e-${hex.slice(0, 8)}-${hex.slice(8, 12)}`;
		if (!usedStyleIds.has(id)) {
			usedStyleIds.add(id);
			return id;
		}
	}
	throw new Error('styleId: exhausted the id space');
}

/**
 * Reset the id registry and re-base the id seed.
 *
 * Each section gets its own seed window so that the element ids are stable
 * — the same section always produces the same ids, whether it is built on
 * its own (per-section template file) or as part of the full page.
 */
export function resetIds(seedBase = 0) {
	usedElementIds.clear();
	usedStyleIds.clear();
	seedCounter = seedBase;
}

/* ------------------------------------------------------------------ *
 * Typed setting helpers
 * ------------------------------------------------------------------ */

const str = (v) => ({ $$type: 'string', value: v });
const bool = (v) => ({ $$type: 'boolean', value: v });
const num = (v) => ({ $$type: 'number', value: v });
const html = (v) => ({ $$type: 'escaped-html', value: v });
const strArray = (arr) => ({ $$type: 'string-array', value: arr.map((v) => str(v)) });

/** A link, e.g. `link('/products')` or `link('#hero', { blank: true })`. */
export function link(destination, opts = {}) {
	return {
		$$type: 'link',
		value: {
			destination: { $$type: 'url', value: destination },
			isTargetBlank: bool(opts.blank ?? false),
			tag: str(opts.tag ?? 'a'),
		},
	};
}

/**
 * A media-library image.
 * `size` is an explicit WordPress size — never 'raw' (brief rule 4).
 */
export function image(attachmentId, size = 'large') {
	return {
		$$type: 'image',
		value: {
			src: { $$type: 'image-src', value: { id: { $$type: 'image-attachment-id', value: attachmentId } } },
			size: str(size),
		},
	};
}

/**
 * An image referenced by absolute URL (theme file or CDN).
 *
 * External images must carry their own `alt` — the Media Library alt text
 * only exists for `id`-based sources.
 */
export function imageUrl(url, alt = '') {
	return {
		$$type: 'image',
		value: {
			src: { $$type: 'image-src', value: { url, alt } },
			size: str('full'),
		},
	};
}

/** An uploaded SVG asset. */
export function svg(attachmentId) {
	return {
		$$type: 'svg-src',
		value: { id: { $$type: 'image-attachment-id', value: attachmentId } },
	};
}

/**
 * An SVG referenced by absolute URL.
 *
 * Elementor resolves a URL that starts with `site_url()` by reading the
 * file from disk and inlining it, so a theme-shipped icon keeps working
 * without being uploaded to the Media Library.
 */
export function svgUrl(url) {
	return {
		$$type: 'svg-src',
		value: { url },
	};
}

/** An uploaded background video. */
export function video(attachmentId) {
	return {
		$$type: 'video-src',
		value: { id: { $$type: 'video-attachment-id', value: attachmentId } },
	};
}

/** The `email` setting of an atomic form. */
export function emails(cfg) {
	const out = {};
	for (const [k, v] of Object.entries(cfg)) {
		if (k === 'to' || k === 'cc' || k === 'bcc') out[k] = strArray(v);
		else out[k] = str(v);
	}
	return { $$type: 'emails', value: out };
}

/* ------------------------------------------------------------------ *
 * Settings wrapping
 * ------------------------------------------------------------------ */

const SETTINGS_TYPES = {
	// strings
	tag: 'string',
	placeholder: 'string',
	type: 'string',
	'form-name': 'string',
	default_state: 'string',
	max_expanded: 'string',
	'input-id': 'string',
	_cssid: 'string',
	shortcode: 'string',
	// rich text
	title: 'escaped-html',
	text: 'escaped-html',
	paragraph: 'escaped-html',
	// booleans
	required: 'boolean',
	autocomplete: 'boolean',
	resizable: 'boolean',
	autoplay: 'boolean',
	mute: 'boolean',
	loop: 'boolean',
	show_controls: 'boolean',
	show_icon: 'boolean',
	faq_schema: 'boolean',
	// numbers
	rows: 'number',
	'default-active-tab': 'number',
	// arrays
	'actions-after-submit': 'string-array',
	submissions_metadata: 'string-array',
	// typed blobs
	classes: 'classes',
	link: 'link',
	image: 'image',
	svg: 'svg-src',
	source: 'video-src',
	email: 'emails',
};

const wrap = (key, value) => {
	if (value && typeof value === 'object' && '$$type' in value) return value;

	switch (SETTINGS_TYPES[key]) {
		case 'string':
			return str(value);
		case 'escaped-html':
			return html(value);
		case 'boolean':
			return bool(value);
		case 'number':
			return num(value);
		case 'string-array':
			return strArray(value);
		case 'classes':
			return { $$type: 'classes', value };
		case 'link':
			return link(value.destination ?? value, value);
		case 'image':
			if (typeof value === 'number') return image(value);
			if (typeof value === 'string') return imageUrl(value);
			return image(value.id ?? value.src, value.size ?? 'large');
		case 'svg-src':
			if (typeof value === 'number') return svg(value);
			if (typeof value === 'string') return svgUrl(value);
			return svg(value.id);
		case 'video-src':
			return video(typeof value === 'number' ? value : value.id);
		case 'emails':
			return emails(value);
		default:
			return value;
	}
};

const buildSettings = (settings = {}) => {
	const out = {};
	for (const [k, v] of Object.entries(settings)) {
		if (v === undefined || v === null) continue;
		out[k] = wrap(k, v);
	}
	return out;
};

/* ------------------------------------------------------------------ *
 * Element types
 * ------------------------------------------------------------------ */

/**
 * Atomic elements that behave as containers (they carry `isInner: false`).
 *
 * Elementor 4 splits its atomic widgets in two groups:
 *
 *  - *Elements* are registered with the elements manager, so their node
 *    carries `elType: "<type>"` — e-flexbox, e-grid, e-div-block, the whole
 *    tabs family, the accordion family, the background-video family and the
 *    form containers.
 *  - *Widgets* are registered with the widgets manager, so their node
 *    carries `elType: "widget"` + `widgetType: "<type>"` — e-heading,
 *    e-paragraph, e-button, e-image, e-svg and the form field widgets.
 *
 * Getting this wrong turns a container into a widget, which the editor
 * cannot render.
 */
export const CONTAINER_TYPES = new Set([
	'e-flexbox',
	'e-grid',
	'e-div-block',
	'e-accordion',
	'e-accordion-item',
	'e-accordion-item-header',
	'e-accordion-item-title',
	'e-accordion-item-icon',
	'e-accordion-item-content',
	'e-background-video',
	'e-background-video-content',
	'e-background-video-controls',
	'e-background-video-play',
	'e-background-video-pause',
	'e-tabs',
	'e-tabs-menu',
	'e-tab',
	'e-tabs-content-area',
	'e-tab-content',
	'e-form',
	'e-form-success-message',
	'e-form-error-message',
]);

/* ------------------------------------------------------------------ *
 * Style object
 * ------------------------------------------------------------------ */

/**
 * Build one atomic style object from raw CSS declarations.
 *
 * @param {object} spec
 * @param {string} [spec.css]      Desktop (default) declarations
 * @param {string} [spec.hover]    Desktop hover declarations
 * @param {string} [spec.focus]    Desktop focus declarations
 * @param {string} [spec.tablet]   Tablet declarations
 * @param {string} [spec.mobile]   Mobile declarations
 * @param {string} [spec.raw]      Extra element-scoped CSS appended to the
 *                                 desktop variant (keyframes, ::selection, …)
 * @returns {{ id: string, label: string, type: string, variants: Array }}
 */
export function style(spec = {}) {
	const variants = [];

	const make = (breakpoint, state, css, extra = '') => {
		if (!css && !extra) return null;
		const { props, customCss } = compileCss(css ?? '');
		const raw = [customCss, extra].filter(Boolean).join(' ');
		variants.push({
			meta: { breakpoint, state: state ?? null },
			props,
			custom_css: raw ? { raw: encodeCustomCss(raw) } : null,
		});
	};

	// Variant order mirrors what the Elementor editor itself writes:
	// tablet → mobile → desktop:hover → desktop:focus → desktop:selected → desktop.
	// `selected` is the class state Elementor uses for the active tab
	// (Style_States::SELECTED === 'e--selected'); it is emitted after the
	// hover variant so a selected tab keeps its active styling on hover.
	make('tablet', null, spec.tablet);
	make('mobile', null, spec.mobile);
	make('desktop', 'hover', spec.hover);
	make('desktop', 'focus', spec.focus);
	make('desktop', 'e--selected', spec.selected);
	make('desktop', null, spec.css, spec.raw);

	const id = styleId(variants.length + spec.__seed || 1);
	return { id, label: 'local', type: 'class', variants };
}

/* ------------------------------------------------------------------ *
 * Element builder
 * ------------------------------------------------------------------ */

let seedCounter = 0;

/**
 * Create an Elementor atomic element.
 *
 * The node shape mirrors what the Elementor 4.3.5 editor itself writes:
 *
 *   element : id, elType, settings, elements, isInner, styles, editor_settings, version
 *   widget  : id, elType, settings, elements, widgetType, styles, editor_settings, version
 *
 * @param {string} type  Atomic type, e.g. "e-flexbox" or "e-heading".
 *                       Container types become `elType: "<type>"`; everything
 *                       else becomes `elType: "widget"` + `widgetType`.
 * @param {object} spec
 * @param {string}  [spec.title]    Editor title (shown in the navigator)
 * @param {object}  [spec.editorSettings] Extra editor settings (merged into `editor_settings`)
 * @param {object}  [spec.settings] Widget settings
 * @param {string}  [spec.css]      Desktop declarations
 * @param {string}  [spec.hover]    Desktop hover declarations
 * @param {string}  [spec.focus]    Desktop focus declarations
 * @param {string}  [spec.selected] Desktop "selected" (e--selected) declarations
 * @param {string}  [spec.tablet]   Tablet declarations
 * @param {string}  [spec.mobile]   Mobile declarations
 * @param {string}  [spec.raw]      Extra element-scoped CSS (desktop variant)
 * @param {Array}   [spec.children] Child elements
 * @param {boolean} [spec.locked]
 */
export function el(type, spec = {}) {
	seedCounter += 1;
	const seed = spec.seed ?? seedCounter;

	const isContainer = CONTAINER_TYPES.has(type);
	const node = {
		id: elementId(seed),
		elType: isContainer ? type : 'widget',
	};

	if (!isContainer) node.widgetType = type;

	const hasStyle = Boolean(
		spec.css ||
			spec.hover ||
			spec.focus ||
			spec.selected ||
			spec.tablet ||
			spec.mobile ||
			spec.raw
	);

	const settings = buildSettings(spec.settings);
	let styles = null;

	if (hasStyle) {
		const st = style({
			css: spec.css,
			hover: spec.hover,
			focus: spec.focus,
			selected: spec.selected,
			tablet: spec.tablet,
			mobile: spec.mobile,
			raw: spec.raw,
			__seed: seed,
		});

		// The style object is referenced through the `classes` setting.
		const existing = spec.settings?.classes;
		settings.classes = {
			$$type: 'classes',
			value: [
				...((existing && typeof existing === 'object' && '$$type' in existing)
					? existing.value
					: (existing ?? [])),
				st.id,
			],
		};

		styles = { [st.id]: st };
	}

	// An element without settings has no `settings` key at all — that is
	// what the editor writes for the locked containers (e-background-video-
	// content, e-form-success-message, …).
	if (Object.keys(settings).length) node.settings = settings;

	node.elements = (spec.children ?? []).filter(Boolean);

	// Elementor 4 atomic has no inner/outer container distinction — that
	// was a v3 concept. Containers still carry `isInner: false` (the key
	// the editor writes), widgets carry no `isInner` key at all.
	if (isContainer) node.isInner = false;
	if (spec.locked) node.isLocked = true;
	if (styles) node.styles = styles;

	node.editor_settings = { title: spec.title ?? type, ...(spec.editorSettings ?? {}) };
	node.version = '0.0';

	return node;
}

/**
 * Shorthand for a plain text widget (`e-paragraph`).
 *
 * The `tag` setting is not optional in Elementor 4 — the editor always
 * writes it, and the paragraph prop only accepts `p` or `span`.
 */
export const text = (value, spec = {}) =>
	el('e-paragraph', {
		...spec,
		settings: { tag: 'p', ...(spec.settings ?? {}), paragraph: value },
	});

/** Shorthand for a heading widget (`e-heading`). */
export const heading = (value, spec = {}) =>
	el('e-heading', { ...spec, settings: { ...spec.settings, title: value } });

/** Shorthand for a button widget (`e-button`). */
export const button = (label, spec = {}) =>
	el('e-button', { ...spec, settings: { ...spec.settings, text: label } });
