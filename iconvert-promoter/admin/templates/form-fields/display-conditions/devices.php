<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}
?><div class="cs-form-options">
	<h4><?php echo esc_html( $label ); ?></h4>

	<?php foreach ( $devices as $iconvertpr_key => $iconvertpr_value ) : ?>
		<div class="cs-switch-wrapper">
			<label class="cs-switch">
				<input type="checkbox" value="<?php echo esc_attr( $iconvertpr_key ); ?>" id="cs-checkbox-<?php echo esc_attr( $iconvertpr_key ); ?>" 
					<?php echo in_array( $iconvertpr_key, $savedValues, true ) ? 'checked' : ''; ?> name="devices[]">
				<span class="cs-active-slider"></span>
			</label>
			<label class="cs-switch-label" for="cs-checkbox-<?php echo esc_attr( $iconvertpr_key ); ?>"><span><?php echo esc_html( $iconvertpr_value ); ?></label>
		</div>
	<?php endforeach; ?>
</div>
