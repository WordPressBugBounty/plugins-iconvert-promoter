<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}
?><div class="cs-form-options">
	<h4><?php echo esc_html( $label ); ?></h4>
	
	<?php foreach ( $regions as $iconvertpr_key => $iconvertpr_value ) : ?>
		<div class="cs-switch-wrapper">
			<label class="cs-switch">
				<input type="checkbox" class="cs-regions-default" value="<?php echo esc_attr( $iconvertpr_key ); ?>" id="cs-checkbox-<?php echo esc_attr( $iconvertpr_key ); ?>" 
					<?php echo in_array( $iconvertpr_key, $savedValues, true ) ? 'checked' : ''; ?> name="regions[]">
				<span class="cs-active-slider"></span>
			</label>

			<label class="cs-switch-label" for="cs-checkbox-<?php echo esc_attr( $iconvertpr_key ); ?>"><span><?php echo esc_html( $iconvertpr_value ); ?></label>
		</div>
	<?php endforeach; ?>

	<div class="cs-list-regions-wrapper">
		<select class="cs-list-regions"></select>
		<div class="cs-list-regions-selected">
			<?php foreach ( $savedValues as $iconvertpr_region_id ) : ?>
				<?php if ( $iconvertpr_region_id != 'cs-all-regions' ) : ?>
					<div class="cs-selected-region">
						<a href="#" class="button button-delete">
							<?php echo esc_html( 'Remove', 'iconvert-promoter' ); ?>
						</a>
						<input type="checkbox" checked id="cs-selected-region-<?php echo esc_attr( $iconvertpr_region_id ); ?>" value="<?php echo esc_attr( $iconvertpr_region_id ); ?>" name="regions[]" />
						<span><?php echo esc_html( $iconvertpr_region_id ); ?></span>
					</div>
				<?php endif; ?>
			<?php endforeach; ?>
		</div>
	</div>
</div>
