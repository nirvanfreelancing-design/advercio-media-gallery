<?php
/**
 * Settings view.
 *
 * @package Advercio\MediaGallery
 *
 * @var array<string, mixed> $values
 * @var array<string, array{title: string, fields: array<string, array<string, mixed>>}> $fields
 */

use Advercio\MediaGallery\Settings;

defined( 'ABSPATH' ) || exit;
?>
<div class="wrap amg-wrap">
	<header class="amg-header">
		<div class="amg-header__brand">
			<span class="amg-logo" aria-hidden="true">A</span>
			<div>
				<h1 class="amg-header__title"><?php esc_html_e( 'Gallery Settings', 'advercio-media-gallery' ); ?></h1>
				<p class="amg-header__subtitle"><?php esc_html_e( 'Global defaults. Every block and shortcode can override them individually.', 'advercio-media-gallery' ); ?></p>
			</div>
		</div>
	</header>
	<hr class="wp-header-end" />
	<?php settings_errors(); ?>

	<form method="post" action="options.php" class="amg-settings">
		<?php settings_fields( 'amg_settings_group' ); ?>

		<?php foreach ( $fields as $amg_section_id => $amg_section ) : ?>
			<section class="amg-panel" id="amg-section-<?php echo esc_attr( $amg_section_id ); ?>">
				<header class="amg-panel__header"><h2><?php echo esc_html( $amg_section['title'] ); ?></h2></header>
				<table class="form-table" role="presentation">
					<tbody>
					<?php
					foreach ( $amg_section['fields'] as $amg_key => $amg_field ) :
						$amg_id    = 'amg-setting-' . $amg_key;
						$amg_name  = Settings::OPTION . '[' . $amg_key . ']';
						$amg_value = $values[ $amg_key ] ?? '';
						?>
						<tr>
							<?php if ( 'checkbox' === $amg_field['type'] ) : ?>
								<th scope="row" class="amg-th-empty"><span class="screen-reader-text"><?php echo esc_html( $amg_field['label'] ); ?></span></th>
								<td>
									<input type="hidden" name="<?php echo esc_attr( $amg_name ); ?>" value="0" />
									<label for="<?php echo esc_attr( $amg_id ); ?>">
										<input type="checkbox" id="<?php echo esc_attr( $amg_id ); ?>" name="<?php echo esc_attr( $amg_name ); ?>" value="1" <?php checked( (bool) $amg_value ); ?> />
										<?php echo esc_html( $amg_field['label'] ); ?>
									</label>
								</td>
							<?php else : ?>
								<th scope="row"><label for="<?php echo esc_attr( $amg_id ); ?>"><?php echo esc_html( $amg_field['label'] ); ?></label></th>
								<td>
									<?php if ( 'select' === $amg_field['type'] ) : ?>
										<select id="<?php echo esc_attr( $amg_id ); ?>" name="<?php echo esc_attr( $amg_name ); ?>">
											<?php foreach ( $amg_field['options'] as $amg_opt => $amg_label ) : ?>
												<option value="<?php echo esc_attr( (string) $amg_opt ); ?>" <?php selected( (string) $amg_value, (string) $amg_opt ); ?>><?php echo esc_html( (string) $amg_label ); ?></option>
											<?php endforeach; ?>
										</select>
									<?php else : ?>
										<input type="number" class="small-text" id="<?php echo esc_attr( $amg_id ); ?>" name="<?php echo esc_attr( $amg_name ); ?>" value="<?php echo esc_attr( (string) $amg_value ); ?>" min="<?php echo esc_attr( (string) $amg_field['min'] ); ?>" max="<?php echo esc_attr( (string) $amg_field['max'] ); ?>" step="1" />
									<?php endif; ?>
									<?php if ( ! empty( $amg_field['help'] ) ) : ?>
										<p class="description"><?php echo esc_html( $amg_field['help'] ); ?></p>
									<?php endif; ?>
								</td>
							<?php endif; ?>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</section>
		<?php endforeach; ?>

		<?php submit_button(); ?>
	</form>
</div>
