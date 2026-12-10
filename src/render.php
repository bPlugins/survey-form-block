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

    /*
     * The survey's CSS is built in the browser from these attributes, so a
     * saved style value such as `1px} body{display:none}` or
     * `red;background:url(https://…)` would restyle the whole page, or make
     * every visitor load a file from another site. Such a value is dropped
     * (the default then applies). What the survey says - its title, labels,
     * button label and messages - is text, not CSS, and is kept. The browser
     * applies the same rule (src/utils/cssSafe.js).
     */
    $svb_css = static function ( $value ) use ( &$svb_css ) {
        if ( is_string( $value ) ) {
            return ( strlen( $value ) <= 300 && ! preg_match( '/[;{}<>\\\\"\'`]|\/\*|\*\/|url\s*\(|expression\s*\(|@import|javascript:/i', $value ) ) ? $value : '';
        }

        return is_array( $value ) ? array_map( $svb_css, $value ) : $value;
    };

    foreach ( [ 'labelS', 'input', 'radioCheckLabelTypo', 'radioCheckLabelColor', 'button' ] as $svb_key ) {
        if ( isset( $attributes[ $svb_key ] ) ) {
            $attributes[ $svb_key ] = $svb_css( $attributes[ $svb_key ] );
        }
    }

    if ( isset( $attributes['form'] ) && is_array( $attributes['form'] ) ) {
        foreach ( [ 'bgColor', 'padding', 'border', 'descriptionTypo', 'descriptionColor', 'descriptionAlign', 'descriptionMargin', 'titleTypo', 'titleColor', 'titleAlign', 'titleMargin', 'successMsgColor' ] as $svb_key ) {
            if ( isset( $attributes['form'][ $svb_key ] ) ) {
                $attributes['form'][ $svb_key ] = $svb_css( $attributes['form'][ $svb_key ] );
            }
        }
    }

    if ( isset( $attributes['fields'] ) && is_array( $attributes['fields'] ) ) {
        foreach ( $attributes['fields'] as $svb_i => $svb_field ) {
            foreach ( [ 'column', 'labelPosition' ] as $svb_key ) {
                if ( is_array( $svb_field ) && isset( $svb_field[ $svb_key ] ) ) {
                    $attributes['fields'][ $svb_i ][ $svb_key ] = $svb_css( $svb_field[ $svb_key ] );
                }
            }
        }
    }

    if ( isset( $attributes['design'] ) && is_array( $attributes['design'] ) ) {
        $svb_text = [
            'button'  => isset( $attributes['design']['button']['label'] ) ? $attributes['design']['button']['label'] : null,
            'success' => isset( $attributes['design']['success']['title'] ) ? $attributes['design']['success']['title'] : null,
        ];

        $attributes['design'] = $svb_css( $attributes['design'] );

        if ( null !== $svb_text['button'] ) {
            $attributes['design']['button']['label'] = $svb_text['button'];
        }
        if ( null !== $svb_text['success'] ) {
            $attributes['design']['success']['title'] = $svb_text['success'];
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
