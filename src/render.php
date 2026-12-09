<?php
    if ( ! defined( 'ABSPATH' ) ) exit;

    // phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- WordPress includes this template inside WP_Block::render(), so these are local variables, and $attributes is WordPress's own.

    /**
     * Title, description and field labels are authored with RichText, so they
     * legitimately carry inline formatting, and view.js prints them with
     * dangerouslySetInnerHTML rather than as text.
     *
     * The esc_attr() below protects the data-attributes attribute itself, but
     * not that later innerHTML: the value is decoded again by JSON.parse before
     * it reaches the DOM. So the markup is reduced to what wp_kses_post allows
     * before it is encoded - that keeps <strong>, <em>, <a> and the rest of the
     * RichText formatting while dropping event handlers and <script>.
     *
     * Only these three are treated this way because only these three reach an
     * innerHTML sink; every other field, help text included, is rendered by
     * React as text and is escaped by React itself.
     */
    $svb_rich = static function ( $value ) {
        return is_string( $value ) ? wp_kses_post( $value ) : $value;
    };

    if ( isset( $attributes['form'] ) && is_array( $attributes['form'] ) ) {
        foreach ( [ 'title', 'description' ] as $svb_key ) {
            if ( isset( $attributes['form'][ $svb_key ] ) ) {
                $attributes['form'][ $svb_key ] = $svb_rich( $attributes['form'][ $svb_key ] );
            }
        }
    }

    if ( isset( $attributes['fields'] ) && is_array( $attributes['fields'] ) ) {
        foreach ( $attributes['fields'] as $svb_i => $svb_field ) {
            if ( is_array( $svb_field ) && isset( $svb_field['label'] ) ) {
                $attributes['fields'][ $svb_i ]['label'] = $svb_rich( $svb_field['label'] );
            }
        }
    }

    $id = wp_unique_id( 'svbMainArea-' );
?>
    <div
        <?php
            echo wp_kses_post( get_block_wrapper_attributes() ); ?>
            id="<?php echo esc_attr( $id ); ?>"
            data-attributes='<?php echo esc_attr(wp_json_encode($attributes)); ?>'>
        </div>
