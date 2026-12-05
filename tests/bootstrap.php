<?php
/**
 * PHPUnit bootstrap: unit tests run without WordPress, using Brain Monkey for WP functions.
 *
 * @package Advercio\MediaGallery\Tests
 */

define( 'ABSPATH', __DIR__ . '/' );
define( 'ADVERCIO_MEDIA_GALLERY_VERSION', '1.0.0-test' );
define( 'ADVERCIO_MEDIA_GALLERY_DIR', dirname( __DIR__ ) . '/' );
define( 'ADVERCIO_MEDIA_GALLERY_FILE', dirname( __DIR__ ) . '/advercio-media-gallery.php' );
define( 'DAY_IN_SECONDS', 86400 );
define( 'HOUR_IN_SECONDS', 3600 );
define( 'MINUTE_IN_SECONDS', 60 );

require_once dirname( __DIR__ ) . '/vendor/autoload.php';
require_once dirname( __DIR__ ) . '/includes/autoload.php';
require_once __DIR__ . '/Unit/TestCase.php';
