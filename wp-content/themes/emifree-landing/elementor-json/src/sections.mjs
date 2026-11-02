/**
 * Section builders for the Emifree landing page.
 *
 * Each builder returns one root `e-flexbox` element. The sections mirror
 * `template-parts/section-*.php` from the legacy PHP theme, which is the
 * design source of truth named in `specs/design-tokens.md`.
 *
 * Conventions used throughout:
 *
 *  - **Native first.** Colours, fonts, spacing, radii, shadows and
 *    transitions are emitted as Elementor style props so an editor can
 *    change them in the UI (brief rule 3).
 *  - **Custom CSS only for what native cannot express.** Gradients that
 *    need `background-clip: text`, `text-shadow`, `filter: grayscale()`,
 *    `min-height: 100dvh` and cross-element hover (a card revealing its
 *    own description) go into the element's `custom_css` block.
 *  - **Explicit image sizes.** Every `e-image` names a WordPress size —
 *    never the raw upload (brief rule 4).
 */

import { el, text, heading, button, link, image, imageUrl, svg, svgUrl, resetIds } from './element.mjs';
import { color, gradient, shadow, space, radius, motion } from './tokens.mjs';
import { media, themeIcons, themeImages, catalog, links } from './assets.mjs';
import * as copy from './content.mjs';

/* ------------------------------------------------------------------ *
 * Small helpers
 * ------------------------------------------------------------------ */

/**
 * Typography shorthand → CSS declarations.
 *
 * Sizes come straight from `specs/design-tokens.md` §1.3; line heights
 * and weights are the per-element values from the same table.
 */
const type = (size, { weight = 400, lh = 1.5, ls = 0, color: col = null, transform = null } = {}) =>
	[
		`font-size:${size}px`,
		`font-weight:${weight}`,
		`line-height:${lh}`,
		`letter-spacing:${ls}em`,
		col ? `color:${col}` : null,
		transform ? `text-transform:${transform}` : null,
	]
		.filter(Boolean)
		.join('; ') + ';';

/** Section padding — `specs/design-tokens.md` §3.2 (96px desktop / 48px mobile). */
const PAD = { desktop: '96px 32px', tablet: '96px 24px', mobile: '48px 16px' };

/** Hover easing used for every card micro-interaction (brief rule 3). */
const HOVER_EASE = motion.hoverEase;

/**
 * A full-bleed section with a max-width inner column.
 *
 * @param {object} cfg
 * @param {string} cfg.id      Anchor id — also the Elementor CSS id.
 * @param {string} cfg.title   Editor title.
 * @param {string} cfg.bg      Background colour.
 * @param {string} [cfg.bgImage] Background gradient.
 * @param {Array}  cfg.children Inner-column children.
 */
function section({ id, title, bg, bgImage, children }) {
	return el('e-flexbox', {
		title,
		// `tag` mirrors the `<section>` wrapper of the PHP templates.
		settings: { _cssid: id, tag: 'section' },
		css: [
			'flex-direction:column;',
			'align-items:center;',
			'width:100%;',
			`background-color:${bg};`,
			bgImage ? `background-image:${bgImage};` : '',
			`padding:${PAD.desktop};`,
		]
			.filter(Boolean)
			.join(' '),
		tablet: `padding:${PAD.tablet};`,
		mobile: `padding:${PAD.mobile};`,
		children: [
			el('e-div-block', {
				title: `${id}-inner`,
				css: 'display:flex; flex-direction:column; align-items:stretch; width:100%; max-width:1280px; margin:0 auto;',
				children,
			}),
		],
	});
}

/**
 * The heading block every section opens with.
 *
 * `titleAccent` wraps a phrase in a `<span>`; `wp_kses` strips inline
 * styles from heading text, so the accent colour is applied with a
 * scoped `& span { … }` rule instead (see `raw`).
 */
function sectionHeader({ id, title, accent = null, accentColor = color.primary, lead, note, gradientTitle = false }) {
	const headingTitle = accent
		? `${title}<span>${accent}</span>`
		: title;

	const headingCss = gradientTitle
		? `background-image:${gradient.brand};`
		: '';

	return el('e-flexbox', {
		title: `${id}-header`,
		css: 'flex-direction:column; align-items:center; text-align:center; gap:24px; margin-bottom:80px;',
		tablet: 'margin-bottom:64px;',
		mobile: 'margin-bottom:48px;',
		children: [
			heading(headingTitle, {
				title: `${id}-title`,
				settings: { tag: 'h2' },
				css:
					type(48, { weight: 700, lh: 1.2 }) +
					'max-width:900px; margin:0 auto;' +
					headingCss,
				tablet: 'font-size:36px;',
				mobile: 'font-size:30px;',
				raw: accent
					? `& span { color: ${accentColor}; }`
					: gradientTitle
						? '-webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;'
						: '',
			}),
			lead
				? text(lead, {
						title: `${id}-lead`,
						css: type(20, { lh: 1.4, color: color['text-body-alt'] }) + 'max-width:768px; margin:0 auto;',
					})
				: null,
			note
				? text(note, {
						title: `${id}-note`,
						css: type(14, { lh: 1.43, color: color['text-muted'] }) + 'margin:0 auto;',
					})
				: null,
		],
	});
}

/**
 * A pill button — the shape every CTA on the page uses.
 *
 * @param {string} label
 * @param {object} cfg
 * @param {string} [cfg.href]      Link target.
 * @param {string} [cfg.variant]   'primary' | 'outline' | 'ghost'
 * @param {string} [cfg.title]     Editor title.
 */
function ctaButton(label, { href = null, variant = 'primary', title = 'cta', size = 20 } = {}) {
	const primary =
		variant === 'primary'
			? `background-image:${gradient.brand}; background-color:${color['primary-action']}; color:${color['text-on-dark']}; border-width:0px;`
			: variant === 'outline'
				? `background-color:${color['bg-light']}; color:${color.primary}; border-width:2px; border-style:solid; border-color:${color.primary};`
				: `background-color:transparent; color:${color.primary}; border-width:0px;`;

	return button(label, {
		title,
		settings: href ? { link: link(href) } : {},
		css:
			`display:inline-flex; align-items:center; justify-content:center; gap:8px;` +
			`padding:${size === 20 ? '20px 40px' : '16px 32px'};` +
			`border-radius:${radius.full};` +
			type(size === 20 ? 20 : 18, { weight: 600, lh: 1.5 }) +
			'text-decoration:none;' +
			primary +
			(variant === 'primary'
				? `box-shadow:${shadow.lg};`
				: ''),
		hover:
			variant === 'primary'
				? `box-shadow:${shadow.xl};`
				: variant === 'outline'
					? `background-color:${color['bg-tint']}; color:${color['accent-link-hover']};`
					: `color:${color['accent-link-hover']};`,
		tablet: size === 20 ? 'padding:18px 32px; font-size:18px;' : '',
		mobile: size === 20 ? 'padding:16px 28px; font-size:16px;' : '',
	});
}

/** A small round icon tile (gradient background + white glyph). */
function iconTile(attachmentId, { title, size = 64, padding = 16, radius_ = 16 } = {}) {
	return el('e-svg', {
		title,
		settings: { svg: svg(attachmentId) },
		css:
			`width:${size}px; height:${size}px; padding:${padding}px;` +
			`border-radius:${radius_}px;` +
			`background-image:${gradient.tile};` +
			`color:${color['text-on-dark']};` +
			`box-shadow:${shadow['tile-glow']};` +
			'display:inline-block; flex:0 0 auto;',
	});
}

/* ------------------------------------------------------------------ *
 * 1 — Hero
 * ------------------------------------------------------------------ */

export function hero() {
	const chipIcons = {
		cycle: themeIcons.chipCycle,
		energy: themeIcons.chipEnergy,
		hepa: themeIcons.chipHepa,
	};

	const chips = copy.hero.chips.map((chip) =>
		el('e-flexbox', {
			title: `hero-chip-${chip.id}`,
			settings: { _cssid: `hero-chip-${chip.id}` },
			css:
				`display:inline-flex; align-items:center; gap:8px; padding:8px 16px;` +
				`border-radius:${radius.full};` +
				`border-width:1px; border-style:solid; border-color:${color['white-25']};` +
				`background-color:${color['white-10']};` +
				'backdrop-filter:blur(4px); white-space:nowrap;',
			hover: `background-color:${color['white-20']}; border-color:${color['white-45']};`,
			children: [
				el('e-svg', {
					title: `hero-chip-${chip.id}-icon`,
					settings: { svg: svgUrl(chipIcons[chip.icon]) },
					css: 'width:16px; height:16px; color:#93C5FD; flex:0 0 auto;',
				}),
				el('e-paragraph', {
					title: `hero-chip-${chip.id}-label`,
					settings: {
						paragraph: chip.label,
						link: chip.href ? link(chip.href) : undefined,
					},
					css: type(16, { weight: 500, lh: 1.5, color: color['text-on-dark'] }) + 'padding:0; margin:0;',
					mobile: 'font-size:14px;',
				}),
			],
		})
	);

	const logos = copy.hero.logos.map((logo) => {
		const key = {
			'Mercedes-Benz': 'mercedes',
			BMW: 'bmw',
			GM: 'gm',
			NSK: 'nsk',
			'Knorr-Bremse': 'knorr',
			Siemens: 'siemens',
		}[logo.name];

		return el('e-image', {
			title: `hero-logo-${key}`,
			settings: { image: image(media.svg.logos[key].id, 'full') },
			css:
				'height:32px; width:auto; max-width:' +
				logo.max +
				'; object-fit:contain; opacity:0.5; filter:brightness(0) invert(1);' +
				`transition:opacity ${motion.base} ease;`,
			hover: 'opacity:1;',
			tablet: 'height:28px;',
			mobile: 'height:24px;',
		});
	});

	return el('e-flexbox', {
		title: 'hero',
		settings: { _cssid: 'hero', tag: 'section' },
		css:
			'flex-direction:column; position:relative; width:100%; min-height:100dvh;' +
			`overflow:hidden; background-color:${color['bg-hero']}; padding:0;`,
		children: [
			// Background video (LCP-safe: it is not the LCP element).
			el('e-background-video', {
				title: 'hero-video',
				settings: {
					source: media.heroVideo.id,
					autoplay: true,
					mute: true,
					loop: true,
					show_controls: false,
				},
				css: 'position:absolute; inset:0; width:100%; height:100%; padding:0; z-index:0;',
				children: [
					el('e-background-video-content', {
						title: 'hero-video-content',
						locked: true,
					}),
				],
			}),

			// Readability scrim — a gradient Elementor cannot express natively
			// because it stacks three colour stops with alpha.
			el('e-flexbox', {
				title: 'hero-scrim',
				css: 'position:absolute; inset:0; width:100%; height:100%; z-index:20; padding:0;',
				raw: `background-image: ${gradient['hero-scrim']};`,
			}),
			el('e-flexbox', {
				title: 'hero-emerald-scrim',
				css: 'position:absolute; inset:0; width:100%; height:100%; z-index:20; padding:0;',
				raw: `background-image: ${gradient['hero-emerald']};`,
			}),

			// Foreground copy.
			el('e-flexbox', {
				title: 'hero-content',
				css:
					'position:relative; z-index:30; flex:1 1 auto; flex-direction:column;' +
					'align-items:center; justify-content:center; text-align:center;' +
					'padding:80px 20px 180px;',
				tablet: 'padding:80px 24px 160px;',
				mobile: 'padding:96px 16px 150px;',
				children: [
					heading(copy.hero.headline, {
						title: 'hero-title',
						settings: { tag: 'h1' },
						// The clamp mirrors the LCP inline override in
						// section-hero.php — the headline is the intended
						// LCP element and must be sized correctly at first paint.
						css:
							'font-size:clamp(2.25rem, 6vw, 3.75rem); font-weight:700; line-height:1.15;' +
							`letter-spacing:-0.02em; color:${color['text-on-dark']}; margin:0 0 24px;`,
					}),
					el('e-flexbox', {
						title: 'hero-chips',
						css: 'flex-direction:row; flex-wrap:wrap; align-items:center; justify-content:center; gap:12px; margin-bottom:40px;',
						tablet: 'gap:16px;',
						children: chips,
					}),
					text(copy.hero.secondaryLabel, {
						title: 'hero-secondary',
						settings: { link: link('#technology') },
						css:
							type(16, { weight: 500, lh: 1.5, color: color['text-on-dark'] }) +
							'text-decoration:underline; margin-bottom:32px;',
						mobile: 'font-size:14px;',
						raw: 'text-underline-offset: 4px; text-shadow: 0 1px 2px rgba(0,0,0,0.5), 0 2px 6px rgba(0,0,0,0.4);',
					}),
					ctaButton(copy.hero.primaryLabel, {
						href: '#contact',
						title: 'hero-primary',
					}),
				],
			}),

			// Client logo strip, pinned to the bottom of the hero.
			el('e-flexbox', {
				title: 'hero-logos',
				css:
					'position:absolute; z-index:20; width:100%;' +
					'inset-inline-start:0; inset-inline-end:0; inset-block-end:clamp(24px, 5vh, 48px);' +
					'flex-direction:column; align-items:center; gap:8px; padding:0 16px;',
				children: [
					text(copy.hero.logosLabel, {
						title: 'hero-logos-label',
						css:
							type(12, { lh: 1.33, ls: 0.05, color: color['white-60'] }) +
							'text-transform:uppercase; text-align:center;',
						mobile: 'font-size:10px;',
					}),
					el('e-flexbox', {
						title: 'hero-logos-row',
						css:
							'flex-direction:row; flex-wrap:wrap; align-items:center; justify-content:center;' +
							'gap:12px; max-width:1024px;',
						tablet: 'gap:24px;',
						mobile: 'gap:16px;',
						children: logos,
					}),
				],
			}),
		],
	});
}

/* ------------------------------------------------------------------ *
 * 2 — Products
 * ------------------------------------------------------------------ */

export function products() {
	const cards = copy.products.cards.map((card) => {
		const asset = media.products[card.id];
		const cardId = `product-card-${card.id}`;

		return el('e-flexbox', {
			title: cardId,
			// The PHP wraps the whole card in a single <a>. Elementor atomic
			// containers can carry a link, and the container then renders as
			// the link tag — so the card stays one big, crawlable link.
			settings: { _cssid: cardId, tag: 'a', link: link(card.href) },
			css:
				'display:flex; flex-direction:column; overflow:hidden; position:relative;' +
				`aspect-ratio:4/5; border-radius:${radius['2xl']};` +
				`background-color:${color['bg-light']};` +
				`box-shadow:${shadow.md};` +
				`transition:transform ${motion.base} ${HOVER_EASE}, box-shadow ${motion.base} ease;`,
			hover: `transform:translateY(-8px); box-shadow:${shadow['2xl']};`,
			focus: 'outline-width:2px; outline-style:solid; outline-color:#3B82F6; outline-offset:2px;',
			// The card's own hover state drives three descendants. Elementor
			// has no "parent hover" control, so the rules live in the card's
			// scoped custom CSS (brief rule 3) and target the children by
			// their CSS id.
			raw:
				`&:hover #${cardId}-image, &:focus-visible #${cardId}-image { transform: scale(1.05); }` +
				`&:hover #${cardId}-footer, &:focus-visible #${cardId}-footer { background-image: ${gradient['card-footer-hover']}; }` +
				`&:hover #${cardId}-cta, &:focus-visible #${cardId}-cta { opacity: 1; transform: translateY(0); }`,
			children: [
				el('e-div-block', {
					title: `${cardId}-media`,
					css: 'flex:1 1 auto; position:relative; overflow:hidden; min-height:0; padding:0;',
					children: [
						el('e-image', {
							title: `${cardId}-image`,
							settings: { image: image(asset.id, asset.size), _cssid: `${cardId}-image` },
							css:
								'position:absolute; inset:0; width:100%; height:100%;' +
								'object-fit:contain; padding:24px;' +
								`transition:transform ${motion.slow} ${HOVER_EASE};`,
						}),
					],
				}),
				el('e-div-block', {
					title: `${cardId}-footer`,
					settings: { _cssid: `${cardId}-footer` },
					css:
						`flex:0 0 auto; padding:24px; color:${color['text-on-dark']};` +
						`background-image:${gradient['card-footer']};` +
						`transition:background-image ${motion.base} ${HOVER_EASE};`,
					children: [
						heading(card.title, {
							title: `${cardId}-title`,
							settings: { tag: 'h3' },
							css: type(24, { weight: 700, lh: 1.33, color: color['text-on-dark'] }) + 'margin:0 0 8px;',
						}),
						el('e-flexbox', {
							title: `${cardId}-cta`,
							settings: { _cssid: `${cardId}-cta` },
							css:
								'display:inline-flex; align-items:center; gap:8px;' +
								`opacity:0; transform:translateY(8px);` +
								`transition:opacity ${motion.base} ${HOVER_EASE}, transform ${motion.base} ${HOVER_EASE};`,
							tablet: 'opacity:0; transform:translateY(8px);',
							mobile: 'opacity:1; transform:translateY(0);',
							children: [
								text(copy.products.ctaLabel, {
									title: `${cardId}-cta-label`,
									// The card itself is the link — a nested <a>
									// would be invalid HTML.
									settings: { tag: 'span' },
									css:
										type(14, { weight: 600, lh: 1.43, color: color['text-on-dark'] }) +
										'text-decoration:none;',
								}),
								el('e-svg', {
									title: `${cardId}-cta-arrow`,
									settings: { svg: svg(media.svg.arrowRight.id) },
									css: `width:16px; height:16px; color:${color['text-on-dark']};`,
								}),
							],
						}),
					],
				}),
			],
		});
	});

	return section({
		id: 'products',
		title: 'products-section',
		bg: color['bg-light-alt'],
		children: [
			sectionHeader({
				id: 'products',
				title: copy.products.title,
				lead: copy.products.lead,
			}),
			el('e-grid', {
				title: 'products-grid',
				css:
					'grid-template-columns:repeat(3, 1fr); grid-template-rows:auto; gap:24px; padding:0;',
				tablet: 'grid-template-columns:repeat(2, 1fr); gap:24px;',
				mobile: 'grid-template-columns:repeat(1, 1fr); gap:24px;',
				children: cards,
			}),
		],
	});
}

/* ------------------------------------------------------------------ *
 * 3 — Applications
 * ------------------------------------------------------------------ */

export function applications() {
	const cards = copy.applications.cards.map((card) => {
		const cardId = `app-card-${card.id}`;
		const bodyId = `app-body-${card.id}`;
		const iconId = `app-icon-${card.id}`;
		const titleId = `app-title-${card.id}`;

		return el('e-flexbox', {
			title: cardId,
			// The PHP uses <article> for every card.
			settings: { _cssid: cardId, tag: 'article' },
			css:
				'display:flex; flex-direction:column; overflow:hidden;' +
				`padding:24px; border-radius:${radius['2xl']};` +
				`background-color:${color['bg-light']};` +
				`border-width:1px; border-style:solid; border-color:${color['border-subtle']};` +
				`box-shadow:${shadow.lg};` +
				`transition:transform ${motion.base} ${HOVER_EASE}, box-shadow ${motion.base} ${HOVER_EASE}, padding ${motion.base} ${HOVER_EASE};`,
			hover: `transform:translateY(-6px); box-shadow:${shadow.xl}; padding:32px;`,
			// The description block is collapsed at rest and expanded on
			// hover / keyboard focus — the Tailwind `group-hover:` pattern of
			// the PHP template. Elementor has no "parent hover" control and
			// no `focus-within` state, so the reveal rules live in the card's
			// scoped custom CSS (brief rule 3) and target the children by
			// their CSS id.
			raw:
				`&:hover #${bodyId}, &:focus-within #${bodyId} { max-height: 384px; opacity: 1; }` +
				`&:hover #${iconId}, &:focus-within #${iconId} { transform: scale(1.1); }` +
				`&:hover #${titleId}, &:focus-within #${titleId} { color: ${color['accent-link-hover']}; }`,
			children: [
				el('e-svg', {
					title: `app-icon-${card.id}`,
					settings: { svg: svg(media.svg.apps[card.icon].id), _cssid: iconId },
					css:
						'width:64px; height:64px; padding:16px;' +
						`border-radius:${radius['2xl']};` +
						`background-image:${gradient.tile};` +
						`color:${color['text-on-dark']};` +
						`box-shadow:${shadow['tile-glow']};` +
						`transition:transform ${motion.base} ${HOVER_EASE};` +
						'display:inline-block; flex:0 0 auto; margin-bottom:24px;',
				}),
				heading(card.title, {
					title: `app-card-${card.id}-title`,
					settings: { tag: 'h3', _cssid: titleId },
					css:
						type(20, { weight: 700, lh: 1.4, color: color['text-heading-alt'] }) +
						'transition:color ' +
						motion.base +
						' ' +
						HOVER_EASE +
						'; margin:0 0 16px;',
				}),
				el('e-div-block', {
					title: `app-body-${card.id}`,
					settings: { _cssid: bodyId },
					css:
						'max-height:0px; opacity:0; overflow:hidden;' +
						`transition:max-height ${motion.base} ${HOVER_EASE}, opacity ${motion.base} ${HOVER_EASE};`,
					children: [
						text(card.description, {
							title: `app-card-${card.id}-description`,
							css:
								type(16, { lh: 1.625, color: color['text-body-alt'] }) +
								'margin:8px 0 16px;',
						}),
						text(`“${card.question}”`, {
							title: `app-card-${card.id}-question`,
							css:
								type(14, { lh: 1.43, color: color['text-body-alt'] }) +
								'font-style:italic; margin:0;',
						}),
						// A focusable element inside the collapsed body. The
						// PHP puts `tabindex="0"` on the <article>; Elementor
						// atomic containers cannot render a tabindex, so this
						// link takes that role — it makes the card expand on
						// keyboard focus and on touch, exactly like the PHP.
						text(copy.applications.cardCtaLabel, {
							title: `app-card-${card.id}-cta`,
							settings: { link: link(copy.applications.ctaHref) },
							css:
								type(14, { weight: 600, lh: 1.43, color: color['accent-link'] }) +
								'text-decoration:none; margin-top:16px; display:inline-block;',
						}),
					],
				}),
			],
		});
	});

	return section({
		id: 'applications',
		title: 'applications-section',
		bg: color['bg-light'],
		children: [
			sectionHeader({
				id: 'applications',
				title: copy.applications.title,
				lead: copy.applications.lead,
				gradientTitle: true,
			}),
			el('e-grid', {
				title: 'applications-grid',
				css:
					'grid-template-columns:repeat(3, 1fr); grid-template-rows:auto; gap:32px; padding:0;',
				tablet: 'grid-template-columns:repeat(2, 1fr); gap:24px;',
				mobile: 'grid-template-columns:repeat(1, 1fr); gap:24px;',
				children: cards,
			}),
			el('e-flexbox', {
				title: 'applications-cta',
				css: 'justify-content:center; margin-top:64px;',
				children: [
					ctaButton(copy.applications.ctaLabel, {
						href: copy.applications.ctaHref,
						title: 'applications-cta-button',
					}),
				],
			}),
		],
	});
}

/* ------------------------------------------------------------------ *
 * 4 — Technology
 * ------------------------------------------------------------------ */

export function technology() {
	const selectorCards = copy.technology.technologies.map((tech) =>
		el('e-flexbox', {
			title: `tech-card-${tech.id}`,
			css:
				'flex-direction:column; align-items:flex-start;' +
				`padding:32px; border-radius:${radius['3xl']};` +
				`background-color:${color['bg-light']};` +
				`border-width:1px; border-style:solid; border-color:${color['border-subtle']};` +
				`box-shadow:${shadow.xl};` +
				`transition:transform ${motion.base} ${HOVER_EASE}, box-shadow ${motion.base} ${HOVER_EASE};`,
			hover: `transform:translateY(-6px); box-shadow:${shadow['2xl']};`,
			children: [
				text(tech.badge, {
					title: `tech-card-${tech.id}-badge`,
					css:
						type(12, { weight: 600, lh: 1.33, color: tech.badgeFg }) +
						`display:inline-block; padding:4px 12px; border-radius:${radius.full};` +
						`background-color:${tech.badgeBg}; margin-bottom:16px;`,
				}),
				heading(tech.title, {
					title: `tech-card-${tech.id}-title`,
					settings: { tag: 'h3' },
					css: type(36, { weight: 700, lh: 1.2, color: color['text-heading'] }) + 'margin:0;',
					tablet: 'font-size:24px;',
				}),
				text(tech.subtitle, {
					title: `tech-card-${tech.id}-subtitle`,
					css: type(14, { lh: 1.43, color: color['text-muted'] }) + 'margin:4px 0 0;',
				}),
				text(tech.description, {
					title: `tech-card-${tech.id}-description`,
					css: type(16, { lh: 1.5, color: color['text-body'] }) + 'margin:16px 0 0;',
				}),
				el('e-flexbox', {
					title: `tech-card-${tech.id}-bullets`,
					css: 'flex-direction:column; align-items:flex-start; gap:8px; margin-top:20px;',
					children: tech.bullets.map((bullet, i) =>
						el('e-flexbox', {
							title: `tech-card-${tech.id}-bullet-${i}`,
							css: 'flex-direction:row; align-items:center; gap:8px;',
							children: [
								el('e-svg', {
									title: `tech-card-${tech.id}-bullet-${i}-icon`,
									settings: { svg: svg(media.svg.check.id) },
									css: 'width:18px; height:18px; color:#10B981; flex:0 0 auto;',
								}),
								text(bullet, {
									title: `tech-card-${tech.id}-bullet-${i}-text`,
									css: type(16, { lh: 1.5, color: '#334155' }) + 'margin:0;',
								}),
							],
						})
					),
				}),
				el('e-flexbox', {
					title: `tech-card-${tech.id}-cta`,
					css: 'flex-direction:row; align-items:center; gap:4px; margin-top:24px;',
					children: [
						text(tech.ctaLabel, {
							title: `tech-card-${tech.id}-cta-label`,
							settings: { link: link(`#${tech.anchor}`) },
							css:
								type(16, { weight: 500, lh: 1.5, color: color['accent-link'] }) +
								'text-decoration:none;',
							hover: `color:${color['accent-link-hover']};`,
						}),
						el('e-svg', {
							title: `tech-card-${tech.id}-cta-arrow`,
							settings: { svg: svg(media.svg.moveRight.id) },
							css: `width:16px; height:16px; color:${color['accent-link']};`,
						}),
					],
				}),
			],
		})
	);

	const processCards = copy.technology.technologies.map((tech) =>
		el('e-flexbox', {
			title: `tech-process-${tech.id}`,
			settings: { _cssid: tech.anchor },
			css:
				'flex-direction:column; align-items:stretch;' +
				`padding:32px; border-radius:${radius['3xl']};` +
				`background-color:${color['bg-light']};` +
				`border-width:1px; border-style:solid; border-color:${color['border-subtle']};` +
				`box-shadow:${shadow.xl};` +
				'scroll-margin-top:80px;',
			tablet: 'padding:24px;',
			children: [
				heading(tech.processTitle, {
					title: `tech-process-${tech.id}-title`,
					settings: { tag: 'h3' },
					css: type(24, { weight: 700, lh: 1.33, color: color['text-heading'] }) + 'margin:0;',
				}),
				text(tech.processSubtitle, {
					title: `tech-process-${tech.id}-subtitle`,
					css: type(14, { lh: 1.43, color: color['text-muted'] }) + 'margin:4px 0 24px;',
				}),
				el('e-image', {
					title: `tech-process-${tech.id}-image`,
					settings: { image: image(media.technology[tech.id].id, media.technology[tech.id].size) },
					css:
						'width:100%; height:auto; object-fit:contain;' +
						`border-radius:${radius['2xl']}; background-color:${color['bg-light-alt']};` +
						'margin-bottom:24px;',
				}),
				el('e-flexbox', {
					title: `tech-process-${tech.id}-steps`,
					css: 'flex-direction:column; align-items:stretch; gap:8px;',
					children: tech.steps.map((step, i) =>
						el('e-flexbox', {
							title: `tech-process-${tech.id}-step-${i}`,
							css:
								'flex-direction:row; align-items:flex-start; gap:12px;' +
								`padding:12px 16px; border-radius:${radius.xl};` +
								`background-color:${color['bg-light-alt']};`,
							children: [
								text(String(i + 1), {
									title: `tech-process-${tech.id}-step-${i}-num`,
									css:
										type(14, { weight: 700, lh: 1.43, color: color.primary }) +
										'display:inline-flex; align-items:center; justify-content:center;' +
										'width:24px; height:24px; flex:0 0 auto;' +
										`border-radius:${radius.full}; background-color:${color['bg-tint']};`,
								}),
								el('e-flexbox', {
									title: `tech-process-${tech.id}-step-${i}-body`,
									css: 'flex-direction:column; align-items:flex-start; gap:2px;',
									children: [
										heading(step.title, {
											title: `tech-process-${tech.id}-step-${i}-title`,
											settings: { tag: 'h4' },
											css:
												type(18, { weight: 600, lh: 1.55, color: color['text-heading'] }) +
												'margin:0;',
										}),
										text(step.desc, {
											title: `tech-process-${tech.id}-step-${i}-desc`,
											css: type(16, { lh: 1.5, color: color['text-body'] }) + 'margin:0;',
										}),
									],
								}),
							],
						})
					),
				}),
			],
		})
	);

	return section({
		id: 'technology',
		title: 'technology-section',
		bg: color['bg-light-alt'],
		bgImage: gradient.ambient,
		children: [
			sectionHeader({
				id: 'technology',
				title: copy.technology.titleLead,
				accent: copy.technology.titleAccent,
				accentColor: color.primary,
				lead: copy.technology.lead,
				note: copy.technology.note,
			}),
			el('e-grid', {
				title: 'technology-selector-grid',
				css:
					'grid-template-columns:repeat(2, 1fr); grid-template-rows:auto; gap:32px; padding:0; margin-bottom:80px;',
				tablet: 'grid-template-columns:repeat(2, 1fr); gap:24px; margin-bottom:64px;',
				mobile: 'grid-template-columns:repeat(1, 1fr); gap:24px; margin-bottom:48px;',
				children: selectorCards,
			}),
			el('e-grid', {
				title: 'technology-process-grid',
				css:
					'grid-template-columns:repeat(2, 1fr); grid-template-rows:auto; gap:48px; padding:0; margin-bottom:80px;',
				tablet: 'grid-template-columns:repeat(1, 1fr); gap:32px; margin-bottom:64px;',
				mobile: 'grid-template-columns:repeat(1, 1fr); gap:24px; margin-bottom:48px;',
				children: processCards,
			}),
			el('e-flexbox', {
				title: 'technology-cta',
				css: 'justify-content:center;',
				children: [
					el('e-div-block', {
						title: 'technology-cta-card',
						css:
							'max-width:896px; padding:48px 32px; text-align:center;' +
							`border-radius:${radius['3xl']}; background-color:${color['bg-tint']};` +
							`box-shadow:${shadow.xl};`,
						tablet: 'padding:32px 24px;',
						children: [
							heading(copy.technology.ctaTitle, {
								title: 'technology-cta-title',
								settings: { tag: 'h3' },
								css:
									type(48, { weight: 700, lh: 1.2, color: color['text-heading'] }) +
									'max-width:720px; margin:0 auto;',
								tablet: 'font-size:30px;',
							}),
							text(copy.technology.ctaBody, {
								title: 'technology-cta-body',
								css:
									type(18, { lh: 1.55, color: '#334155' }) +
									'max-width:672px; margin:16px auto 0;',
							}),
							el('e-flexbox', {
								title: 'technology-cta-actions',
								css:
									'flex-direction:row; flex-wrap:wrap; align-items:center; justify-content:center;' +
									'gap:16px; margin-top:32px;',
								mobile: 'flex-direction:column;',
								children: [
									ctaButton(copy.technology.ctaPrimaryLabel, {
										href: '#contact',
										variant: 'outline',
										title: 'technology-cta-primary',
										size: 18,
									}),
									el('e-flexbox', {
										title: 'technology-cta-secondary',
										css: 'flex-direction:row; align-items:center; gap:4px;',
										children: [
											text(copy.technology.ctaSecondaryLabel, {
												title: 'technology-cta-secondary-label',
												settings: { link: link('#knowledge') },
												css:
													type(16, { weight: 500, lh: 1.5, color: color.primary }) +
													'text-decoration:none;',
												hover: `color:${color['accent-link-hover']};`,
											}),
											el('e-svg', {
												title: 'technology-cta-secondary-arrow',
												settings: { svg: svg(media.svg.arrowRight.id) },
												css: `width:16px; height:16px; color:${color.primary};`,
											}),
										],
									}),
								],
							}),
						],
					}),
				],
			}),
		],
	});
}

/* ------------------------------------------------------------------ *
 * 5 — Knowledge
 * ------------------------------------------------------------------ */

export function knowledge() {
	/* -- Panel A: Industry Insights ---------------------------------- */
	const insightsPanel = el('e-tab-content', {
		title: 'knowledge-panel-insights',
		locked: true,
		css: 'padding:0;',
		children: [
			el('e-flexbox', {
				title: 'knowledge-feature',
				css:
					'flex-direction:row; align-items:stretch; overflow:hidden;' +
					`border-radius:${radius['3xl']}; background-color:${color['bg-light']};` +
					`box-shadow:${shadow.lg};` +
					`transition:transform ${motion.base} ${HOVER_EASE}, box-shadow ${motion.base} ${HOVER_EASE};`,
				hover: `transform:translateY(-6px); box-shadow:${shadow.xl};`,
				mobile: 'flex-direction:column;',
				children: [
					el('e-div-block', {
						title: 'knowledge-feature-media',
						css:
							'flex:0 0 40%; position:relative; overflow:hidden; min-height:260px;' +
							`background-image:${gradient.ambient};`,
						mobile: 'flex:0 0 auto; min-height:200px;',
						children: [
							el('e-image', {
								title: 'knowledge-feature-image',
								settings: { image: image(media.knowledge.feature.id, media.knowledge.feature.size) },
								css:
									'position:absolute; inset:0; width:100%; height:100%; object-fit:cover;' +
									`transition:transform ${motion.base} ${HOVER_EASE};`,
								hover: 'transform:scale(1.05);',
							}),
							text(copy.knowledge.feature.category, {
								title: 'knowledge-feature-category',
								css:
									type(14, { weight: 600, lh: 1.43, color: color['text-on-dark'] }) +
									`position:absolute; top:16px; left:16px; padding:4px 12px;` +
									`border-radius:${radius.full}; background-color:${color['status-error']};`,
							}),
						],
					}),
					el('e-div-block', {
						title: 'knowledge-feature-body',
						css: 'flex:1 1 auto; padding:32px;',
						tablet: 'padding:24px;',
						children: [
							el('e-flexbox', {
								title: 'knowledge-feature-meta',
								css: 'flex-direction:row; flex-wrap:wrap; align-items:center; gap:16px; margin-bottom:12px;',
								children: [
									el('e-flexbox', {
										title: 'knowledge-feature-date',
										css: 'flex-direction:row; align-items:center; gap:4px;',
										children: [
											el('e-svg', {
												title: 'knowledge-feature-date-icon',
												settings: { svg: svg(media.svg.knowledge.calendar.id) },
												css: `width:16px; height:16px; color:${color['text-muted']};`,
											}),
											text(copy.knowledge.feature.date, {
												title: 'knowledge-feature-date-text',
												css: type(14, { lh: 1.43, color: color['text-muted'] }) + 'margin:0;',
											}),
										],
									}),
									el('e-flexbox', {
										title: 'knowledge-feature-time',
										css: 'flex-direction:row; align-items:center; gap:4px;',
										children: [
											el('e-svg', {
												title: 'knowledge-feature-time-icon',
												settings: { svg: svg(media.svg.knowledge.clock.id) },
												css: `width:16px; height:16px; color:${color['text-muted']};`,
											}),
											text(copy.knowledge.feature.readTime, {
												title: 'knowledge-feature-time-text',
												css: type(14, { lh: 1.43, color: color['text-muted'] }) + 'margin:0;',
											}),
										],
									}),
								],
							}),
							heading(copy.knowledge.feature.title, {
								title: 'knowledge-feature-title',
								settings: { tag: 'h3', link: link(copy.knowledge.feature.url) },
								css:
									type(30, { weight: 700, lh: 1.2, color: color['text-heading-alt'] }) +
									'margin:0 0 12px;',
								tablet: 'font-size:24px;',
							}),
							text(copy.knowledge.feature.excerpt, {
								title: 'knowledge-feature-excerpt',
								css:
									type(18, { lh: 1.4, color: color['text-body'] }) +
									'max-width:640px; margin:0 0 16px;',
								tablet: 'font-size:16px;',
							}),
							el('e-flexbox', {
								title: 'knowledge-feature-cta',
								css: 'flex-direction:row; align-items:center; gap:4px;',
								children: [
									text(copy.knowledge.feature.readLabel, {
										title: 'knowledge-feature-cta-label',
										settings: { link: link(copy.knowledge.feature.url) },
										css:
											type(16, { weight: 500, lh: 1.5, color: color['accent-link'] }) +
											'text-decoration:none;',
									}),
									el('e-svg', {
										title: 'knowledge-feature-cta-arrow',
										settings: { svg: svg(media.svg.chevronRight.id) },
										css: `width:16px; height:16px; color:${color['accent-link']};`,
									}),
								],
							}),
						],
					}),
				],
			}),
			el('e-flexbox', {
				title: 'knowledge-view-all',
				css: 'justify-content:center; margin-top:32px;',
				children: [
					ctaButton(copy.knowledge.viewAllLabel, {
						href: copy.knowledge.viewAllHref,
						variant: 'outline',
						title: 'knowledge-view-all-button',
						size: 18,
					}),
				],
			}),
			// Crawlable landing page for this tab — the PHP version links the
			// tab itself; an Elementor tab is a <button>, so the equivalent
			// link lives inside the panel.
			el('e-flexbox', {
				title: 'knowledge-insights-archive-link',
				css: 'justify-content:center; margin-top:16px;',
				children: [
					text('Browse every industry insight →', {
						title: 'knowledge-insights-archive-label',
						settings: { link: link(copy.knowledge.tabs[0].href) },
						css:
							type(14, { weight: 500, lh: 1.43, color: color['accent-link'] }) +
							'text-decoration:none;',
					}),
				],
			}),
		],
	});

	/* -- Panel B: About Us -------------------------------------------- */
	const valueCards = copy.knowledge.mission.values.map((value) =>
		el('e-flexbox', {
			title: `knowledge-value-${value.icon}`,
			css:
				'flex-direction:column; align-items:flex-start;' +
				`padding:24px; border-radius:${radius['2xl']};` +
				`background-color:${color['bg-light']};` +
				`border-width:1px; border-style:solid; border-color:${color['border-subtle']};` +
				`box-shadow:0px 1px 2px rgba(0,0,0,0.05);` +
				`transition:box-shadow ${motion.base} ${HOVER_EASE};`,
			hover: `box-shadow:${shadow.lg};`,
			children: [
				el('e-svg', {
					title: `knowledge-value-${value.icon}-icon`,
					settings: { svg: svg(media.svg.knowledge[value.icon].id) },
					css:
						'width:48px; height:48px; padding:12px;' +
						`border-radius:${radius.xl}; background-color:${color['bg-tint']};` +
						`color:${color.primary}; margin-bottom:16px;`,
				}),
				heading(value.title, {
					title: `knowledge-value-${value.icon}-title`,
					settings: { tag: 'h4' },
					css:
						type(16, { weight: 600, lh: 1.5, color: color['text-heading-alt'] }) +
						'margin:0 0 8px;',
				}),
				text(value.desc, {
					title: `knowledge-value-${value.icon}-desc`,
					css: type(14, { lh: 1.43, color: color['text-body'] }) + 'margin:0;',
				}),
			],
		})
	);

	const aboutPanel = el('e-tab-content', {
		title: 'knowledge-panel-about',
		locked: true,
		css: 'padding:0;',
		children: [
			el('e-grid', {
				title: 'knowledge-story-grid',
				css:
					'grid-template-columns:repeat(2, 1fr); grid-template-rows:auto; gap:48px;' +
					'align-items:center; padding:0; margin-bottom:64px;',
				tablet: 'grid-template-columns:repeat(1, 1fr); gap:32px; margin-bottom:48px;',
				children: [
					el('e-div-block', {
						title: 'knowledge-story-text',
						css: 'display:flex; flex-direction:column; align-items:flex-start;',
						children: [
							heading(copy.knowledge.story.title, {
								title: 'knowledge-story-title',
								settings: { tag: 'h3' },
								css:
									type(30, { weight: 700, lh: 1.2, color: color['text-heading-alt'] }) +
									'margin:0 0 24px;',
								tablet: 'font-size:24px;',
							}),
							text(copy.knowledge.story.body, {
								title: 'knowledge-story-body',
								css:
									type(18, { lh: 1.55, color: color['text-body'] }) +
									'margin:0 0 24px;',
								tablet: 'font-size:16px;',
							}),
							el('e-flexbox', {
								title: 'knowledge-story-stats',
								css: 'flex-direction:row; align-items:flex-start; gap:24px;',
								children: copy.knowledge.story.stats.map((stat) =>
									el('e-flexbox', {
										title: `knowledge-stat-${stat.label}`,
										css: 'flex-direction:column; align-items:center; gap:4px;',
										children: [
											text(stat.value, {
												title: `knowledge-stat-${stat.label}-value`,
												css:
													type(30, { weight: 700, lh: 1.2, color: color.primary }) +
													'margin:0;',
											}),
											text(stat.label, {
												title: `knowledge-stat-${stat.label}-label`,
												css: type(14, { lh: 1.43, color: color['text-body'] }) + 'margin:0;',
											}),
										],
									})
								),
							}),
						],
					}),
					el('e-div-block', {
						title: 'knowledge-story-media',
						css:
							'display:flex; flex-direction:column; align-items:center; justify-content:center;' +
							`padding:32px; border-radius:${radius['3xl']};` +
							`background-image:linear-gradient(135deg, #DBEAFE 0%, #CFFAFE 100%);`,
						children: [
							el('e-image', {
								title: 'knowledge-story-image',
								settings: {
									image: imageUrl(themeImages.berlin.url, themeImages.berlin.alt),
								},
								css: 'width:80px; height:80px; object-fit:contain;',
							}),
							text(copy.knowledge.story.imageCaption, {
								title: 'knowledge-story-caption',
								css:
									type(18, { weight: 600, lh: 1.55, color: color['text-heading-alt'] }) +
									'margin:16px 0 0;',
							}),
							text(copy.knowledge.story.imageSub, {
								title: 'knowledge-story-sub',
								css: type(14, { lh: 1.43, color: color['text-body'] }) + 'margin:4px 0 0;',
							}),
						],
					}),
				],
			}),
			el('e-flexbox', {
				title: 'knowledge-mission',
				css: 'flex-direction:column; align-items:center; margin-bottom:64px;',
				children: [
					heading(copy.knowledge.mission.title, {
						title: 'knowledge-mission-title',
						settings: { tag: 'h3' },
						css:
							type(30, { weight: 700, lh: 1.2, color: color['text-heading-alt'] }) +
							'margin:0 0 16px;',
						tablet: 'font-size:24px;',
					}),
					text(copy.knowledge.mission.lead, {
						title: 'knowledge-mission-lead',
						css:
							type(18, { lh: 1.55, color: color['text-body'] }) +
							'max-width:768px; margin:0 0 48px; text-align:center;',
						tablet: 'font-size:16px;',
					}),
					el('e-grid', {
						title: 'knowledge-values-grid',
						css:
							'grid-template-columns:repeat(4, 1fr); grid-template-rows:auto; gap:24px; padding:0;',
						tablet: 'grid-template-columns:repeat(2, 1fr); gap:24px;',
						mobile: 'grid-template-columns:repeat(1, 1fr); gap:16px;',
						children: valueCards,
					}),
				],
			}),
			el('e-flexbox', {
				title: 'knowledge-clients',
				css:
					'flex-direction:column; align-items:center; gap:24px;' +
					`padding:32px; border-radius:${radius['3xl']}; background-color:${color['bg-light-alt']};`,
				children: [
					heading(copy.knowledge.clientsTitle, {
						title: 'knowledge-clients-title',
						settings: { tag: 'h3' },
						css:
							type(30, { weight: 700, lh: 1.2, color: color['text-heading-alt'] }) +
							'margin:0;',
						tablet: 'font-size:24px;',
					}),
					el('e-flexbox', {
						title: 'knowledge-clients-row',
						css: 'flex-direction:row; flex-wrap:wrap; align-items:center; justify-content:center; gap:12px 32px;',
						children: copy.knowledge.clients.map((client) =>
							text(client, {
								title: `knowledge-client-${client.toLowerCase().replace(/[^a-z]+/g, '-')}`,
								css:
									type(18, { weight: 600, lh: 1.55, color: color['text-muted'] }) +
									'margin:0;',
								hover: `color:${color['text-heading-alt']};`,
							})
						),
					}),
				],
			}),
			el('e-flexbox', {
				title: 'knowledge-about-archive-link',
				css: 'justify-content:center; margin-top:24px;',
				children: [
					text('More about Emifree →', {
						title: 'knowledge-about-archive-label',
						settings: { link: link(copy.knowledge.tabs[1].href) },
						css:
							type(14, { weight: 500, lh: 1.43, color: color['accent-link'] }) +
							'text-decoration:none;',
					}),
				],
			}),
		],
	});

	/* -- Panel C: Downloads -------------------------------------------- */
	const brochureCards = copy.knowledge.brochures.map((brochure) => {
		const href =
			brochure.available
				? brochure.lang === 'DE'
					? catalog.ecoAirDe
					: catalog.ecoAirEn
				: null;

		return el('e-flexbox', {
			title: `knowledge-brochure-${brochure.lang}-${brochure.file}`,
			css:
				'flex-direction:column; align-items:flex-start; gap:12px;' +
				`padding:24px; border-radius:${radius['2xl']};` +
				`background-color:${color['bg-light']};` +
				`border-width:1px; border-style:solid; border-color:${color['border-subtle']};` +
				`box-shadow:0px 1px 2px rgba(0,0,0,0.05);` +
				`transition:box-shadow ${motion.base} ${HOVER_EASE}, transform ${motion.base} ${HOVER_EASE};` +
				(brochure.available ? '' : 'opacity:0.6;'),
			hover: brochure.available ? `box-shadow:${shadow.lg}; transform:translateY(-4px);` : '',
			children: [
				el('e-svg', {
					title: `knowledge-brochure-${brochure.lang}-icon`,
					settings: { svg: svg(media.svg.knowledge.fileText.id) },
					css: `width:24px; height:24px; color:${color.primary};`,
				}),
				heading(brochure.title, {
					title: `knowledge-brochure-${brochure.lang}-title`,
					settings: { tag: 'h4', link: href ? link(href) : undefined },
					css:
						type(16, { weight: 600, lh: 1.5, color: color['text-heading-alt'] }) +
						'margin:0;',
				}),
				el('e-flexbox', {
					title: `knowledge-brochure-${brochure.lang}-meta`,
					css: 'flex-direction:row; align-items:center; gap:8px;',
					children: [
						text(brochure.lang, {
							title: `knowledge-brochure-${brochure.lang}-lang`,
							css:
								type(12, { weight: 600, lh: 1.33, color: color['text-body'] }) +
								`padding:2px 8px; border-radius:${radius.full};` +
								`background-color:${color['bg-light-alt']};`,
						}),
						text(brochure.size, {
							title: `knowledge-brochure-${brochure.lang}-size`,
							css: type(12, { lh: 1.33, color: color['text-muted'] }) + 'margin:0;',
						}),
					],
				}),
				el('e-flexbox', {
					title: `knowledge-brochure-${brochure.lang}-cta`,
					css: 'flex-direction:row; align-items:center; gap:4px;',
					children: [
						text(brochure.available ? 'Download PDF' : 'Coming soon', {
							title: `knowledge-brochure-${brochure.lang}-cta-label`,
							settings: { link: href ? link(href) : undefined },
							css:
								type(14, { weight: 500, lh: 1.43, color: brochure.available ? color['accent-link'] : color['text-muted'] }) +
								'text-decoration:none;',
						}),
						...(brochure.available
							? [
									el('e-svg', {
										title: `knowledge-brochure-${brochure.lang}-arrow`,
										settings: { svg: svg(media.svg.knowledge.download.id) },
										css: `width:16px; height:16px; color:${color['accent-link']};`,
									}),
								]
							: []),
					],
				}),
			],
		});
	});

	const downloadsPanel = el('e-tab-content', {
		title: 'knowledge-panel-downloads',
		locked: true,
		css: 'padding:0;',
		children: [
			el('e-flexbox', {
				title: 'knowledge-brochures-heading',
				css: 'align-items:center; margin-bottom:32px;',
				children: [
					heading(copy.knowledge.brochuresTitle, {
						title: 'knowledge-brochures-title',
						settings: { tag: 'h3' },
						css:
							type(30, { weight: 700, lh: 1.2, color: color['text-heading-alt'] }) +
							'margin:0;',
						tablet: 'font-size:24px;',
					}),
				],
			}),
			el('e-grid', {
				title: 'knowledge-brochures-grid',
				css:
					'grid-template-columns:repeat(4, 1fr); grid-template-rows:auto; gap:16px; padding:0;' +
					'margin-bottom:32px;',
				tablet: 'grid-template-columns:repeat(2, 1fr); gap:16px;',
				mobile: 'grid-template-columns:repeat(1, 1fr); gap:16px;',
				children: brochureCards,
			}),
			el('e-flexbox', {
				title: 'knowledge-custom-doc',
				css:
					'flex-direction:column; align-items:center; text-align:center;' +
					`padding:48px 32px; border-radius:${radius['3xl']};` +
					`background-image:${gradient.brand}; color:${color['text-on-dark']};`,
				tablet: 'padding:32px 24px;',
				children: [
					heading(copy.knowledge.customDocTitle, {
						title: 'knowledge-custom-doc-title',
						settings: { tag: 'h3' },
						css:
							type(30, { weight: 700, lh: 1.2, color: color['text-on-dark'] }) +
							'margin:0 0 16px;',
						tablet: 'font-size:24px;',
					}),
					text(copy.knowledge.customDocLead, {
						title: 'knowledge-custom-doc-lead',
						css:
							type(18, { lh: 1.55, color: '#BFDBFE' }) +
							'max-width:672px; margin:0 0 32px;',
						tablet: 'font-size:16px;',
					}),
					ctaButton(copy.knowledge.customDocCta, {
						href: copy.knowledge.customDocHref,
						variant: 'outline',
						title: 'knowledge-custom-doc-cta',
						size: 18,
					}),
				],
			}),
			el('e-flexbox', {
				title: 'knowledge-downloads-archive-link',
				css: 'justify-content:center; margin-top:24px;',
				children: [
					text('All downloads and datasheets →', {
						title: 'knowledge-downloads-archive-label',
						settings: { link: link(copy.knowledge.tabs[2].href) },
						css:
							type(14, { weight: 500, lh: 1.43, color: color['accent-link'] }) +
							'text-decoration:none;',
					}),
				],
			}),
		],
	});

	/* -- Tab bar + panels ---------------------------------------------- */
	//
	// Elementor's atomic tab is a <button> that holds the tab label. The
	// label lives twice: `editor_settings.title` is what the editor's
	// "Tab name" field writes, the inner paragraph is what the browser
	// renders. Both are set to the same string so the navigator and the
	// front end agree.
	const tabs = copy.knowledge.tabs.map((tab) =>
		el('e-tab', {
			title: tab.label,
			editorSettings: { title: tab.label },
			locked: true,
			css:
				'display:inline-flex; align-items:center; justify-content:center; gap:8px; width:auto;' +
				`padding:16px 32px; border-radius:${radius.full};` +
				`background-color:${color['bg-light']}; color:${color['text-body']};` +
				`border-width:1px; border-style:solid; border-color:${color['border-default']};` +
				type(16, { weight: 600, lh: 1.5 }) +
				'text-decoration:none;',
			hover: `background-color:${color['bg-light-alt']}; color:${color.primary};`,
			selected:
				`background-color:${color.primary}; color:${color['text-on-dark']};` +
				`border-color:${color.primary}; box-shadow:${shadow.lg};`,
			children: [
				el('e-svg', {
					title: `knowledge-tab-${tab.id}-icon`,
					settings: { svg: svg(media.svg.knowledge[tab.icon].id) },
					css: 'width:20px; height:20px; flex:0 0 auto;',
				}),
				el('e-paragraph', {
					title: `knowledge-tab-${tab.id}-label`,
					// The plugin's own default child is a <span> paragraph.
					settings: { tag: 'span', paragraph: tab.label },
					css: type(16, { weight: 600, lh: 1.5 }) + 'padding:0; margin:0;',
				}),
			],
		})
	);

	return section({
		id: 'knowledge',
		title: 'knowledge-section',
		bg: color['bg-light'],
		children: [
			sectionHeader({
				id: 'knowledge',
				title: copy.knowledge.titleLead,
				accent: copy.knowledge.titleAccent,
				accentColor: color.primary,
				lead: copy.knowledge.lead,
			}),
			el('e-flexbox', {
				title: 'knowledge-tools-cta',
				css: 'justify-content:center; margin-bottom:48px;',
				children: [
					ctaButton(copy.knowledge.ctaLabel, {
						href: copy.knowledge.ctaHref,
						title: 'knowledge-tools-button',
					}),
				],
			}),
			el('e-tabs', {
				title: 'knowledge-tabs',
				settings: { _cssid: 'knowledge-tabs', 'default-active-tab': 0 },
				css: 'flex-direction:column; gap:32px;',
				children: [
					el('e-tabs-menu', {
						title: 'knowledge-tabs-menu',
						locked: true,
						css:
							'display:flex; flex-direction:row; flex-wrap:wrap; align-items:center;' +
							'justify-content:center; gap:16px; padding:0;',
						children: tabs,
					}),
					el('e-tabs-content-area', {
						title: 'knowledge-tabs-content',
						locked: true,
						css: 'padding:0;',
						children: [insightsPanel, aboutPanel, downloadsPanel],
					}),
				],
			}),
		],
	});
}

/* ------------------------------------------------------------------ *
 * 6 — Contact
 * ------------------------------------------------------------------ */

export function contact() {
	const formRows = copy.contact.fields.map((field) =>
		el('e-flexbox', {
			title: `contact-row-${field.id}`,
			css: 'flex-direction:column; align-items:stretch; gap:8px; width:100%;',
			children: [
				el('e-form-label', {
					title: `contact-label-${field.id}`,
					settings: { text: field.label, 'input-id': field.id },
					css: type(14, { weight: 600, lh: 1.43, color: color['text-heading-alt'] }) + 'padding:0;',
				}),
				field.type === 'textarea'
					? el('e-form-textarea', {
							title: `contact-field-${field.id}`,
							settings: {
								placeholder: field.placeholder,
								rows: 5,
								required: field.required,
								resizable: true,
								_cssid: field.id,
							},
							css:
								'width:100%; min-height:120px; padding:12px 16px;' +
								type(16, { lh: 1.5, color: color['text-body'] }) +
								`border-width:1px; border-style:solid; border-color:${color['border-default']};` +
								`border-radius:${radius.xl}; background-color:${color['bg-light']};`,
						})
					: el('e-form-input', {
							title: `contact-field-${field.id}`,
							settings: {
								placeholder: field.placeholder,
								type: field.type,
								required: field.required,
								autocomplete: true,
								_cssid: field.id,
							},
							css:
								'width:100%; height:48px; padding:0 16px;' +
								type(16, { lh: 1.5, color: color['text-body'] }) +
								`border-width:1px; border-style:solid; border-color:${color['border-default']};` +
								`border-radius:${radius.xl}; background-color:${color['bg-light']};`,
							hover: `border-color:${color['border-strong']};`,
						}),
			],
		})
	);

	const infoCards = copy.contact.info.map((info) =>
		el('e-flexbox', {
			title: `contact-info-${info.title.toLowerCase().replace(/\s+/g, '-')}`,
			css:
				'flex-direction:row; align-items:flex-start; gap:16px;' +
				`padding:24px; border-radius:${radius['2xl']};` +
				`background-color:${color['bg-light']}; box-shadow:${shadow.lg};` +
				`transition:transform ${motion.base} ${HOVER_EASE}, box-shadow ${motion.base} ${HOVER_EASE};`,
			hover: `transform:translateY(-4px); box-shadow:${shadow.xl};`,
			children: [
				el('e-svg', {
					title: `contact-info-${info.icon}-icon`,
					settings: { svg: svg(media.svg.contact[info.icon].id) },
					css:
						'width:48px; height:48px; padding:12px;' +
						`border-radius:${radius.xl};` +
						`background-image:${gradient.tile};` +
						`color:${color['text-on-dark']};` +
						`box-shadow:${shadow['contact-icon-glow']};` +
						'flex:0 0 auto;',
				}),
				el('e-flexbox', {
					title: `contact-info-${info.icon}-body`,
					css: 'flex-direction:column; align-items:flex-start; gap:4px;',
					children: [
						heading(info.title, {
							title: `contact-info-${info.icon}-title`,
							settings: { tag: 'h4' },
							css:
								type(16, { weight: 600, lh: 1.5, color: color['text-heading-alt'] }) +
								'margin:0;',
						}),
						info.href
							? text(info.content, {
									title: `contact-info-${info.icon}-content`,
									settings: { link: link(info.href) },
									css:
										type(16, { lh: 1.5, color: color['text-body'] }) +
										'text-decoration:none; margin:0;',
									hover: `color:${color['accent-link-hover']};`,
								})
							: text(info.content, {
									title: `contact-info-${info.icon}-content`,
									css: type(16, { lh: 1.5, color: color['text-body'] }) + 'margin:0;',
								}),
						text(info.description, {
							title: `contact-info-${info.icon}-description`,
							css: type(14, { lh: 1.43, color: color['text-muted'] }) + 'margin:0;',
						}),
					],
				}),
			],
		})
	);

	return section({
		id: 'contact',
		title: 'contact-section',
		bg: color['bg-light-alt'],
		bgImage: gradient.ambient,
		children: [
			sectionHeader({
				id: 'contact',
				title: copy.contact.titleLead,
				accent: copy.contact.titleAccent,
				accentColor: color.primary,
				lead: copy.contact.lead,
			}),
			el('e-grid', {
				title: 'contact-columns',
				css:
					'grid-template-columns:repeat(2, 1fr); grid-template-rows:auto; gap:48px;' +
					'align-items:start; padding:0;',
				tablet: 'grid-template-columns:repeat(1, 1fr); gap:32px;',
				children: [
					el('e-div-block', {
						title: 'contact-form-card',
						css:
							`padding:32px; border-radius:${radius['3xl']};` +
							`background-color:${color['bg-light']}; box-shadow:${shadow.xl};`,
						tablet: 'padding:24px;',
						children: [
							heading(copy.contact.formTitle, {
								title: 'contact-form-title',
								settings: { tag: 'h3' },
								css:
									type(24, { weight: 700, lh: 1.33, color: color['text-heading-alt'] }) +
									'margin:0 0 24px;',
							}),
							el('e-form', {
								title: 'contact-form',
								settings: {
									'form-name': 'Emifree Contact (EN)',
									'actions-after-submit': ['email', 'collect-submissions'],
									submissions_metadata: ['remote_ip', 'user_agent'],
									email: {
										to: ['contact.website@emifree.com'],
										from: 'info@emifree.com',
										'from-name': 'Emifree',
										'reply-to': '[email]',
										subject: 'New contact form submission from Emifree',
										message:
											'Name: [name]\nEmail: [email]\nCompany: [company]\n\nMessage:\n[message]',
										'send-as': 'plain',
									},
								},
								css:
									'flex-direction:column; align-items:stretch; gap:16px; padding:0; width:100%;',
								children: [
									...formRows,
									el('e-form-submit-button', {
										title: 'contact-submit',
										settings: { text: copy.contact.submitLabel },
										css:
											'width:100%; min-height:52px; padding:14px 32px;' +
											type(18, { weight: 600, lh: 1.55, color: color['text-on-dark'] }) +
											`border-radius:${radius.full}; border-width:0px;` +
											`background-image:${gradient.brand}; background-color:${color['primary-action']};` +
											`box-shadow:${shadow.lg};` +
											'display:inline-flex; align-items:center; justify-content:center;',
										hover: `box-shadow:${shadow.xl};`,
									}),
									el('e-form-success-message', {
										title: 'contact-success',
										css: 'padding:12px; border-radius:8px; font-size:14px;',
										children: [
											text('Thanks — your message is on its way. We will reply within one business day.', {
												title: 'contact-success-text',
												css: type(14, { lh: 1.43, color: '#2F532E' }) + 'margin:0;',
											}),
										],
									}),
									el('e-form-error-message', {
										title: 'contact-error',
										css: 'padding:12px; border-radius:8px; font-size:14px;',
										children: [
											text('Something went wrong — please try again or email info@emifree.com.', {
												title: 'contact-error-text',
												css: type(14, { lh: 1.43, color: '#870000' }) + 'margin:0;',
											}),
										],
									}),
								],
							}),
						],
					}),
					el('e-div-block', {
						title: 'contact-info-column',
						css: 'display:flex; flex-direction:column; align-items:stretch; gap:24px;',
						children: [
							heading(copy.contact.infoTitle, {
								title: 'contact-info-title',
								settings: { tag: 'h3' },
								css:
									type(24, { weight: 700, lh: 1.33, color: color['text-heading-alt'] }) +
									'margin:0 0 8px;',
							}),
							...infoCards,
						],
					}),
				],
			}),
		],
	});
}

/* ------------------------------------------------------------------ *
 * Page
 * ------------------------------------------------------------------ */

/** Section name → builder, for the per-section template files. */
export const sectionBuilders = {
	hero,
	products,
	applications,
	technology,
	knowledge,
	contact,
};

/** The sections of the landing page, in order. */
export const SECTION_NAMES = Object.keys(sectionBuilders);

/**
 * Ids are allocated per section from a seed window of 10 000.
 *
 * The window is what makes the per-section template files and the full
 * page agree: the hero always starts at seed 1 and the products section
 * always starts at seed 10 001, no matter whether the section is built on
 * its own or as part of the whole page. Because the windows do not
 * overlap, the ids of a full page are unique as well.
 */
export const SEED_WINDOW = 10000;

/**
 * Build one section on its own.
 *
 * @param {string} name  One of `SECTION_NAMES`.
 * @returns {object} The section root element.
 */
export function buildSection(name) {
	const builder = sectionBuilders[name];
	if (!builder) throw new Error(`buildSection: unknown section "${name}"`);
	resetIds(SECTION_NAMES.indexOf(name) * SEED_WINDOW);
	return builder();
}

/** Every section of the landing page, in order. */
export function buildSections() {
	return SECTION_NAMES.map((name) => buildSection(name));
}
