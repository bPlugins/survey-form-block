<?php
/**
 * [survey-form-block id="123"]
 *
 * Prints the survey held by that entry of the Surveys post type, wherever the
 * shortcode is used: a page, a post, a widget, or a theme template via
 * do_shortcode(). Same arrangement as the sibling offcanvas-block plugin.
 *
 * The id is a post id, so copy the ready-made shortcode from the ShortCode
 * column on Survey Forms -> Surveys rather than typing one.
 */

if (!defined('ABSPATH')) {exit;}

if (!class_exists('BPSVB_Shortcode')) {
    class BPSVB_Shortcode
    {
        const TAG = 'survey-form-block';

        /**
         * Entries currently being printed, keyed by post id.
         *
         * Only the entry's survey block is printed, so it cannot hold a
         * shortcode pointing back at itself - but a filter on its output could
         * add one, and unguarded that recurses until PHP dies.
         *
         * @var array
         */
        private static $rendering = [];

        public function __construct()
        {
            add_shortcode(self::TAG, [$this, 'render']);
        }

        /**
         * @param array|string $atts
         * @return string
         */
        public function render($atts)
        {
            $atts = shortcode_atts(['id' => 0], $atts, self::TAG);
            $postId = absint($atts['id']);

            if (!$postId) {
                return '';
            }

            $post = get_post($postId);

            // Deliberately stricter than offcanvas-block, which will print any
            // post id it is handed. Without this check the shortcode doubles as
            // a way to print the content of any post on the site.
            if (!$post || BPSVB_Post_Type::NAME !== $post->post_type) {
                return '';
            }

            if (post_password_required($post)) {
                return wp_kses(get_the_password_form($post), self::allowedHtml());
            }

            switch ($post->post_status) {
                case 'publish':
                    return $this->displayContent($post);

                case 'private':
                    if (current_user_can('read_post', $post->ID)) {
                        return $this->displayContent($post);
                    }

                    return '';

                case 'draft':
                case 'pending':
                case 'future':
                    if (current_user_can('edit_post', $post->ID)) {
                        return $this->displayContent($post);
                    }

                    return '';

                default:
                    return '';
            }
        }

        /**
         * Prints the entry's survey: its first Survey Form Block, rendered as a
         * block so its own script and stylesheet are enqueued. Anything else in
         * the entry is not printed - the shortcode shows a survey, not a post.
         *
         * @param WP_Post $post
         * @return string
         */
        private function displayContent($post)
        {
            if (isset(self::$rendering[$post->ID])) {
                return '';
            }

            $block = self::firstSurvey(parse_blocks((string) $post->post_content));

            if (!$block) {
                return '';
            }

            self::$rendering[$post->ID] = true;

            $content = render_block($block);

            unset(self::$rendering[$post->ID]);

            // What a shortcode returns is printed by WordPress as-is, so it is
            // escaped here. The survey block renders one <div> whose data-*
            // attribute carries the survey; the post allowlist keeps that, and
            // the form tags are added for the password form.
            return wp_kses($content, self::allowedHtml());
        }

        /**
         * The first Survey Form Block in a block tree, nested blocks included.
         *
         * @param array $blocks Parsed blocks.
         * @return array|null
         */
        private static function firstSurvey($blocks)
        {
            foreach ((array) $blocks as $block) {
                if ('svb/survey-block' === ($block['blockName'] ?? null)) {
                    return $block;
                }

                $inner = self::firstSurvey($block['innerBlocks'] ?? []);

                if ($inner) {
                    return $inner;
                }
            }

            return null;
        }

        /**
         * The markup a survey entry may print: everything allowed in post
         * content, plus the form controls a password form or a form block uses.
         *
         * @return array
         */
        private static function allowedHtml()
        {
            $allowed = wp_kses_allowed_html('post');

            $common = ['id' => true, 'class' => true, 'name' => true, 'style' => true, 'aria-label' => true, 'aria-describedby' => true];

            $controls = [
                'form' => $common + ['action' => true, 'method' => true, 'novalidate' => true],
                'input' => $common + ['type' => true, 'value' => true, 'placeholder' => true, 'required' => true, 'checked' => true, 'disabled' => true, 'size' => true, 'min' => true, 'max' => true, 'step' => true, 'autocomplete' => true, 'spellcheck' => true],
                'select' => $common + ['required' => true, 'disabled' => true, 'multiple' => true],
                'option' => ['value' => true, 'selected' => true, 'disabled' => true],
                'textarea' => $common + ['rows' => true, 'cols' => true, 'placeholder' => true, 'required' => true],
                'label' => ['for' => true, 'id' => true, 'class' => true],
                'button' => $common + ['type' => true, 'value' => true, 'disabled' => true],
            ];

            foreach ($controls as $tag => $attributes) {
                $allowed[$tag] = array_merge(isset($allowed[$tag]) ? $allowed[$tag] : [], $attributes);
            }

            return $allowed;
        }
    }

    new BPSVB_Shortcode();
}
