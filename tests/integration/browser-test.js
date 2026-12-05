// Browser integration tests against a real WordPress site (run by tests/integration/run.sh).
// Usage: node browser-test.js <base-url> <ids-json> <screenshot-dir>
const { chromium } = require( 'playwright' );
const [ base, idsJson, shots ] = process.argv.slice( 2 );
const ids = JSON.parse( idsJson );
let pass = 0, fail = 0;
const check = ( label, ok, detail = '' ) => { ok ? pass++ : fail++; console.log( ( ok ? '  ok   ' : '  FAIL ' ) + label + ( ok || ! detail ? '' : ' -- ' + detail ) ); };
const section = ( s ) => console.log( '\n# ' + s );

( async () => {
	// AMG_CHROMIUM: optional path to a Chromium binary when the bundled Playwright browser isn't installed.
	const browser = await chromium.launch( process.env.AMG_CHROMIUM ? { executablePath: process.env.AMG_CHROMIUM, args: [ '--headless', '--no-sandbox' ] } : {} );
	const ctx = await browser.newContext( { viewport: { width: 1280, height: 900 } } );
	const page = await ctx.newPage();
	const errors = [];
	const external = [];
	page.on( 'pageerror', ( e ) => errors.push( page.url() + ' :: ' + e.message ) );
	page.on( 'console', ( m ) => { if ( m.type() === 'error' && ! /Failed to load resource|Permissions policy violation: unload/.test( m.text() ) ) errors.push( page.url() + ' :: ' + m.text() ); } );
	page.on( 'request', ( r ) => { if ( ! r.url().startsWith( base ) && ! r.url().startsWith( 'data:' ) && ! r.url().startsWith( 'blob:' ) ) external.push( r.url() ); } );

	section( 'Front end: gallery + lightbox (logged out)' );
	await page.goto( `${ base }/?page_id=${ ids.shortcodes }` );
	const gallery = page.locator( '[data-amg-gallery]' ).first();
	check( 'gallery shows first page of 4 images', ( await gallery.locator( '[data-amg-lightbox-item]' ).count() ) === 4 );
	check( 'no YouTube request before clicking play', ! external.some( ( u ) => /youtube|ytimg|google/.test( u ) && ! /ytimg/.test( u ) ), external.join( ', ' ) );
	await gallery.locator( '[data-amg-lightbox-item]' ).first().click();
	const lb = page.locator( '.amg-lightbox' );
	await lb.waitFor( { state: 'visible' } );
	check( 'lightbox opens on click', await lb.isVisible() );
	check( 'lightbox is a modal dialog', ( await lb.getAttribute( 'role' ) ) === 'dialog' && ( await lb.getAttribute( 'aria-modal' ) ) === 'true' );
	const counter = lb.locator( '.amg-lightbox__counter' );
	check( 'counter shows 1 of 10 (total includes unloaded pages)', /1\s*of\s*10/.test( await counter.innerText() ), await counter.innerText() );
	check( 'caption and credit shown', ( await lb.locator( '.amg-lightbox__caption-text' ).innerText() ).includes( 'Caption 1' ) && ( await lb.locator( '.amg-lightbox__credit' ).innerText() ).includes( 'Credit 1' ) );
	await page.screenshot( { path: `${ shots }/lightbox.png` } );
	await page.keyboard.press( 'ArrowRight' );
	check( 'ArrowRight -> 2 of 10', /2\s*of\s*10/.test( await counter.innerText() ), await counter.innerText() );
	await page.keyboard.press( 'ArrowLeft' );
	check( 'ArrowLeft -> 1 of 10', /1\s*of\s*10/.test( await counter.innerText() ) );
	await page.keyboard.press( 'ArrowLeft' );
	check( 'ArrowLeft on first item stays at 1 while pages remain', /^1\s*of\s*10/.test( await counter.innerText() ), await counter.innerText() );
	await page.keyboard.press( 'ArrowRight' );
	await page.keyboard.press( 'ArrowRight' ); await page.keyboard.press( 'ArrowRight' ); // 4 of 10, the last loaded item.
	// Three presses in a row: the first starts loading page 2, the others arrive while it loads.
	await page.keyboard.press( 'ArrowRight' ); await page.keyboard.press( 'ArrowRight' ); await page.keyboard.press( 'ArrowRight' );
	await page.waitForTimeout( 1500 );
	const landed = await counter.innerText();
	check( 'rapid ArrowRight across a page boundary moves forward, never wraps', /^(5|6|7)\s*of\s*10/.test( landed ) && ( await gallery.locator( '[data-amg-lightbox-item]' ).count() ) === 8, ( await counter.innerText() ) + ' / items ' + ( await gallery.locator( '[data-amg-lightbox-item]' ).count() ) );
	await page.keyboard.press( '+' );
	check( 'zoom with + key', ( await lb.getAttribute( 'class' ) ).includes( 'zoom' ) || ( await lb.locator( '.is-zoomed, [class*="zoomed"]' ).count() ) > 0, await lb.getAttribute( 'class' ) );
	await page.keyboard.press( 'Escape' );
	await page.keyboard.press( 'Escape' );
	await page.waitForTimeout( 200 );
	check( 'Escape closes lightbox', ! ( await lb.isVisible() ) );
	check( 'focus returns into the gallery', await page.evaluate( () => !! document.activeElement.closest( '[data-amg-gallery]' ) ) );
	// Focus trap.
	await gallery.locator( '[data-amg-lightbox-item]' ).first().focus();
	await page.keyboard.press( 'Enter' );
	await lb.waitFor( { state: 'visible' } );
	for ( let i = 0; i < 12; i++ ) { await page.keyboard.press( 'Tab' ); }
	check( 'Enter opens lightbox; Tab focus stays inside', await page.evaluate( () => !! document.activeElement.closest( '.amg-lightbox' ) ) );
	await page.keyboard.press( 'Escape' );

	section( 'Front end: load more, filters, video facade' );
	const more = gallery.locator( '[data-amg-load-more]' );
	const n = await gallery.locator( '[data-amg-lightbox-item]' ).count();
	check( 'load-more button usable again after lightbox auto-load', await more.isVisible() && await more.isEnabled() && ( await more.innerText() ) === 'Load more', await more.innerText() );
	if ( await more.isVisible() ) { await more.click(); await page.waitForTimeout( 1200 ); }
	const n2 = await gallery.locator( '[data-amg-lightbox-item]' ).count();
	const srcs = await gallery.locator( '[data-amg-lightbox-item] img' ).evaluateAll( ( a ) => a.map( ( i ) => i.getAttribute( 'src' ) ) );
	check( 'load more reaches all 10 images', n2 === 10, `${ n } then ${ n2 }` );
	check( 'no duplicate images after load more', new Set( srcs ).size === srcs.length );
	check( 'load-more button hidden at end', ! ( await more.isVisible() ) );
	const facade = page.locator( '.amg-player__facade' ).first();
	check( 'video facade present', ( await facade.count() ) > 0 );
	if ( await facade.count() ) {
		await facade.click();
		const iframe = page.locator( '[data-amg-player] iframe' ).first();
		await iframe.waitFor( { state: 'attached', timeout: 5000 } ).catch( () => {} );
		const src = ( await iframe.count() ) ? await iframe.getAttribute( 'src' ) : '';
		check( 'click loads youtube-nocookie embed with autoplay', /youtube-nocookie\.com\/embed\/dQw4w9WgXcQ.*autoplay=1/.test( src ), src );
	}
	await page.goto( `${ base }/?page_id=${ ids.shortcodes }&amg_ph=Ravi+Kumar` );
	const grid = page.locator( '[data-amg-album-grid]' );
	check( 'filter form pre-filled from URL', ( await grid.locator( 'select[name="amg_ph"], input[name="amg_ph"]' ).inputValue() ) === 'Ravi Kumar' );
	check( 'filtered grid excludes Big album', ! ( await grid.innerText() ).includes( 'Big album' ) );

	section( 'Visual layout' );
	await page.goto( `${ base }/?page_id=${ ids.shortcodes }` );
	await page.waitForLoadState( 'networkidle' );
	const gaps = await page.evaluate( () => Array.from( document.querySelectorAll( '.amg-ratio-fixed .amg-item__link, .amg-card__media, .amg-player__facade' ) ).map( ( frame ) => {
		const img = frame.querySelector( 'img' );
		if ( ! img ) return 0;
		const f = frame.getBoundingClientRect(), i = img.getBoundingClientRect();
		return Math.round( Math.abs( f.height - i.height ) + Math.abs( f.width - i.width ) );
	} ) );
	check( 'images fill their fixed-ratio frames (no gaps)', gaps.length > 0 && gaps.every( ( g ) => g <= 1 ), JSON.stringify( gaps ) );
	await page.screenshot( { path: `${ shots }/frontend.png`, fullPage: true } );
	await page.locator( '[data-amg-lightbox-item]' ).first().click();
	await page.locator( '.amg-lightbox' ).waitFor( { state: 'visible' } );
	const bg = await page.locator( '.amg-lightbox' ).evaluate( ( el ) => getComputedStyle( el ).backgroundColor );
	check( 'lightbox backdrop is opaque', /^rgb\(/.test( bg ), bg );
	await page.screenshot( { path: `${ shots }/lightbox.png` } );
	await page.keyboard.press( 'Escape' );

	section( 'Mobile viewport' );
	const m = await browser.newContext( { viewport: { width: 375, height: 740 }, hasTouch: true, isMobile: true } );
	const mp = await m.newPage();
	mp.on( 'pageerror', ( e ) => errors.push( 'mobile :: ' + e.message ) );
	await mp.goto( `${ base }/?page_id=${ ids.shortcodes }` );
	const overflow = await mp.evaluate( () => document.documentElement.scrollWidth - window.innerWidth );
	check( 'no horizontal page overflow at 375px', overflow <= 1, `${ overflow }px` );
	await mp.locator( '[data-amg-lightbox-item]' ).first().tap();
	const mlb = mp.locator( '.amg-lightbox' );
	await mlb.waitFor( { state: 'visible' } );
	const box = await mp.locator( '.amg-lightbox__stage' ).boundingBox();
	const swipe = async ( dx ) => mp.evaluate( ( [ x, y, d ] ) => {
		const el = document.querySelector( '.amg-lightbox__stage' );
		const ev = ( t, cx ) => el.dispatchEvent( new PointerEvent( t, { bubbles: true, pointerId: 1, pointerType: 'touch', isPrimary: true, clientX: cx, clientY: y } ) );
		ev( 'pointerdown', x ); ev( 'pointermove', x + d / 2 ); ev( 'pointermove', x + d ); ev( 'pointerup', x + d );
	}, [ box.x + box.width / 2, box.y + box.height / 2, dx ] );
	await swipe( -200 );
	await mp.waitForTimeout( 300 );
	check( 'swipe left -> next image', /2\s*of\s*10/.test( await mp.locator( '.amg-lightbox__counter' ).innerText() ), await mp.locator( '.amg-lightbox__counter' ).innerText() );
	await mp.screenshot( { path: `${ shots }/mobile-lightbox.png` } );
	await m.close();

	section( 'Plain page performance' );
	const reqs = [];
	const pp = await ctx.newPage();
	pp.on( 'request', ( r ) => reqs.push( r.url() ) );
	await pp.goto( `${ base }/?page_id=${ ids.plain }` );
	check( 'no plugin CSS/JS on pages without galleries', ! reqs.some( ( u ) => u.includes( 'advercio-media-gallery/' ) ), reqs.filter( ( u ) => u.includes( 'advercio' ) ).join( ', ' ) );
	await pp.close();

	section( 'Single album and video pages' );
	await page.goto( `${ base }/?p=${ ids.big }&post_type=advercio_album` );
	check( 'single album page shows gallery', ( await page.locator( '[data-amg-lightbox-item]' ).count() ) > 0 );
	await page.goto( `${ base }/?p=${ ids.video }&post_type=advercio_video` );
	check( 'single video page has player', ( await page.locator( '[data-amg-player]' ).count() ) > 0 );
	const ld = await page.locator( 'script[type="application/ld+json"]' ).allTextContents();
	check( 'single video outputs VideoObject JSON-LD', ld.some( ( t ) => { try { return JSON.parse( t )[ '@type' ] === 'VideoObject'; } catch ( e ) { return false; } } ) );

	section( 'Admin screens (administrator)' );
	await page.goto( `${ base }/wp-login.php` );
	await page.fill( '#user_login', 'admin' );
	await page.fill( '#user_pass', 'admin-test-pass' );
	await page.click( '#wp-submit' );
	await page.waitForURL( /wp-admin/ );
	const screens = {
		Dashboard: 'admin.php?page=advercio-media-gallery',
		'Photo Albums': 'edit.php?post_type=advercio_album',
		'Add New Album': 'post-new.php?post_type=advercio_album',
		'Edit album': `post.php?post=${ ids.big }&action=edit`,
		Videos: 'edit.php?post_type=advercio_video',
		'Edit video': `post.php?post=${ ids.video }&action=edit`,
		'Video Collections': 'edit-tags.php?taxonomy=advercio_video_collection&post_type=advercio_video',
		Categories: 'edit-tags.php?taxonomy=advercio_gallery_category&post_type=advercio_album',
		'Media Library': 'admin.php?page=amg-media',
		Settings: 'admin.php?page=amg-settings',
		Documentation: 'admin.php?page=amg-docs',
	};
	for ( const [ name, path ] of Object.entries( screens ) ) {
		const before = errors.length;
		const res = await page.goto( `${ base }/wp-admin/${ path }` );
		const body = await page.locator( 'body' ).innerText();
		const bad = /Fatal error|Warning:|Notice:|Deprecated:|critical error|not allowed to access/i.test( body );
		check( `${ name } loads cleanly`, res.status() === 200 && ! bad && errors.length === before, `${ res.status() } ${ bad ? 'PHP message on page' : '' } ${ errors.slice( before ).join( ' | ' ) }` );
		if ( name === 'Dashboard' ) { await page.screenshot( { path: `${ shots }/admin-dashboard.png`, fullPage: true } ); }
	}
	await page.goto( `${ base }/wp-admin/admin.php?page=advercio-media-gallery` );
	const dash = await page.locator( '#wpbody' ).innerText();
	check( 'dashboard shows real album count (4)', /\b4\b/.test( dash ) );
	await page.goto( `${ base }/wp-admin/post.php?post=${ ids.big }&action=edit` );
	check( 'album editor lists 10 tiles', ( await page.locator( '[data-amg-tile]' ).count() ) === 10 );
	// Keyboard reorder then save.
	const firstId = await page.locator( '[data-amg-tile]' ).first().getAttribute( 'data-id' );
	await page.locator( '[data-amg-tile]' ).first().locator( 'button' ).first().focus();
	await page.keyboard.press( 'Alt+ArrowRight' );
	check( 'Alt+ArrowRight moves tile', ( await page.locator( '[data-amg-tile]' ).nth( 1 ).getAttribute( 'data-id' ) ) === firstId );
	page.once( 'dialog', ( d ) => d.accept() );
	await page.locator( '[data-amg-tile]' ).last().locator( '[data-amg-remove]' ).click();
	check( 'remove tile (with confirm) leaves 9', ( await page.locator( '[data-amg-tile]' ).count() ) === 9 );
	await page.click( '#publish' );
	await page.waitForLoadState( 'load' );
	check( 'album saved: 9 tiles, new order persisted', ( await page.locator( '[data-amg-tile]' ).count() ) === 9 && ( await page.locator( '[data-amg-tile]' ).nth( 1 ).getAttribute( 'data-id' ) ) === firstId );
	await page.click( '[data-amg-add-images]' );
	const modal = page.locator( '.media-modal' ).last();
	await modal.waitFor( { state: 'visible' } );
	check( 'Add images opens the Media Library modal', await modal.isVisible() );
	await page.screenshot( { path: `${ shots }/album-editor-modal.png` } );
	await page.keyboard.press( 'Escape' );

	section( 'Settings save + sanitisation' );
	await page.goto( `${ base }/wp-admin/admin.php?page=amg-settings` );
	const cols = page.locator( '[name="advercio_media_gallery_settings[columns]"]' );
	await cols.evaluate( ( el ) => { el.removeAttribute( 'max' ); el.value = '99'; } );
	await page.click( '#submit' );
	await page.waitForLoadState( 'load' );
	check( 'columns 99 clamped to 8 on save', ( await page.locator( '[name="advercio_media_gallery_settings[columns]"]' ).inputValue() ) === '8' );

	section( 'Block editor' );
	await page.goto( `${ base }/wp-admin/post-new.php` );
	await page.waitForFunction( () => window.wp && wp.data && wp.blocks && wp.data.select( 'core/block-editor' ), null, { timeout: 30000 } );
	await page.evaluate( () => { const g = wp.data.select( 'core/edit-post' ); if ( g && g.isFeatureActive && g.isFeatureActive( 'welcomeGuide' ) ) wp.data.dispatch( 'core/edit-post' ).toggleFeature( 'welcomeGuide' ); } );
	const names = await page.evaluate( () => wp.blocks.getBlockTypes().map( ( b ) => b.name ).filter( ( n ) => n.startsWith( 'advercio/' ) ) );
	check( 'all 7 blocks available in editor', names.length === 7, names.join( ',' ) );
	const cat = await page.evaluate( () => wp.blocks.getCategories().some( ( c ) => c.slug === 'advercio-media' ) );
	check( 'Advercio Media block category registered', cat );
	await page.evaluate( ( big ) => {
		const attrs = { 'advercio/photo-gallery': { albumId: big }, 'advercio/featured-album': { albumId: big } };
		const blocks = wp.blocks.getBlockTypes().filter( ( b ) => b.name.startsWith( 'advercio/' ) ).map( ( b ) => wp.blocks.createBlock( b.name, attrs[ b.name ] || {} ) );
		wp.data.dispatch( 'core/block-editor' ).insertBlocks( blocks );
	}, ids.big );
	const canvas = page.frameLocator( 'iframe[name="editor-canvas"]' );
	const hasIframe = ( await page.locator( 'iframe[name="editor-canvas"]' ).count() ) > 0;
	const root = hasIframe ? canvas.locator( 'body' ) : page.locator( '.editor-styles-wrapper' );
	await page.waitForTimeout( 6000 );
	const crashed = await root.locator( '.block-editor-warning, .block-editor-block-list__block-crash-warning' ).count();
	check( 'blocks insert without crash/invalid warnings', crashed === 0, `${ crashed } warnings` );
	const previews = await root.locator( '.amg, [data-amg-gallery], [data-amg-album-grid]' ).count();
	check( 'server-side previews rendered', previews >= 5, `${ previews } preview roots` );
	await page.screenshot( { path: `${ shots }/block-editor.png` } );
	await page.evaluate( () => { wp.data.dispatch( 'core/editor' ).editPost( { title: 'Blocks page', status: 'publish' } ); return wp.data.dispatch( 'core/editor' ).savePost(); } );
	await page.waitForFunction( () => ! wp.data.select( 'core/editor' ).isSavingPost() && wp.data.select( 'core/editor' ).getCurrentPostId(), null, { timeout: 30000 } );
	const link = await page.evaluate( () => wp.data.select( 'core/editor' ).getPermalink() );
	await page.goto( link );
	check( 'published blocks page renders galleries on the front end', ( await page.locator( '[data-amg-lightbox-item]' ).count() ) > 0 && ( await page.locator( '[data-amg-album-grid]' ).count() ) > 0 );
	await page.reload();

	section( 'Console' );
	check( 'no JavaScript errors anywhere', errors.length === 0, errors.join( '\n        ' ) );
	console.log( `\n${ pass } passed, ${ fail } failed` );
	await browser.close();
	process.exit( fail ? 1 : 0 );
} )().catch( ( e ) => { console.error( e ); process.exit( 2 ); } );
