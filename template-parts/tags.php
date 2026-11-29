<div class="chips tag-cloud<?php echo baiglass_setting( 'colorful_tags' ) ? ' tag-cloud-colorful' : ''; ?>">
	<?php
	$cloud = wp_tag_cloud( array( 'echo' => false, 'format' => 'flat', 'number' => 0, 'smallest' => 13, 'largest' => 23, 'unit' => 'px' ) );
	echo $cloud ?: esc_html__( 'No tags have been added yet.', 'baiglass' );
	?>
</div>
