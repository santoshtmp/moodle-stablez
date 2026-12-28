<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Assets functions for the stablez theme
 *
 * @package    theme_stablez
 * @copyright  2025 https://santoshmagar.com.np/
 * @author     santoshtmp7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */


namespace theme_stablez\local;

use moodle_url;

defined('MOODLE_INTERNAL') || die;

/**
 * class assets
 * 
 * @package    theme_stablez
 * @copyright  2025 https://santoshmagar.com.np/
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class assets {
    /**
     * set_extra_css_js
     * @param string $path path to your theme example '/theme/yourtheme'
     */
    public static function set_extra_css_js($path = '/theme/stablez') {
        global $PAGE, $CFG;
        // $theme = isset($PAGE->theme->name) ? $PAGE->theme->name : '';
        $style_path = $path . "/style";
        $js_path = $path . "/javascript";
        /**
         * css files
         */
        $page_css = [];
        // By page type
        $pagetype = $PAGE->pagetype;
        $filepath = $CFG->dirroot . $style_path . '/' . $pagetype . '.css';
        if (file_exists($filepath)) {
            $page_css[] =  $pagetype;
        }
        // By page layout
        $pagelayout = $PAGE->pagelayout;
        $filepath = $CFG->dirroot . $style_path . '/' . $pagelayout . '.css';
        if (file_exists($filepath)) {
            $page_css[] =  $pagelayout;
        }
        foreach ($page_css as $key => $value) {
            $PAGE->requires->css(new moodle_url($CFG->wwwroot . $style_path . '/' . $value . '.css'));
        }

        /**
         * js files
         */
        $page_js = [];
        // By page type
        $pagetype = $PAGE->pagetype;
        $filepath = $CFG->dirroot . $js_path . '/' . $pagetype . '.js';
        if (file_exists($filepath)) {
            $page_js[] =  $pagetype;
        }
        // By page layout
        $pagelayout = $PAGE->pagelayout;
        $filepath = $CFG->dirroot . $js_path . '/' . $pagelayout . '.js';
        if (file_exists($filepath)) {
            $page_js[] =  $pagelayout;
        }
        foreach ($page_js as $key => $value) {
            $PAGE->requires->js(new moodle_url($CFG->wwwroot .  $js_path . '/' . $value . '.js'));
        }
    }

    /**
     * Gets the content of an SVG icon file
     * @param string $filename The name of the SVG icon file
     * @return string The content of the SVG icon file
     */
    public static function get_svg_pix_icon_content($filename) {
        global $CFG;
        $icon = $CFG->dirroot . '/theme/stablez/pix/icons/' . $filename . '.svg';
        $svg_icon_content = @file_get_contents($icon);
        return $svg_icon_content;
    }

    /**
     * Generate preload link tags for fonts defined in preload-fonts.json.
     *
     * The JSON file should be located at:
     * /theme/stablez/fonts/preload-fonts.json
     *
     * Example:
     * [
     *     "LibreBaskerville-VariableFont_wght.ttf",
     *     "AlbertSans-VariableFont_wght.ttf",
     *     "Bogart-Regular-trial.ttf"
     * ]
     *
     * @return string HTML preload link tags.
     */
    public static function get_font_preloads() {
        global $CFG, $PAGE;

        $fontdir = $CFG->dirroot . '/theme/stablez/fonts';
        $configfile = $fontdir . '/preload-fonts.json';

        // Make sure the configuration file exists.
        if (!file_exists($configfile) || !is_readable($configfile)) {
            return '';
        }

        // Read the JSON configuration.
        $json = file_get_contents($configfile);

        if ($json === false) {
            return '';
        }

        $fonts = json_decode($json, true);

        // Make sure the JSON contains an array.
        if (!is_array($fonts)) {
            return '';
        }

        // Supported font MIME types.
        $mimetypes = [
            'woff2' => 'font/woff2',
            'woff' => 'font/woff',
            'ttf' => 'font/ttf',
            'otf' => 'font/otf',
        ];

        $output = '';

        foreach ($fonts as $fontname) {
            // Make sure the value is a string.
            if (!is_string($fontname) || trim($fontname) === '') {
                continue;
            }

            $fontname = trim($fontname);

            // Prevent directory traversal.
            $fontname = basename($fontname);

            // Get the file extension.
            $extension = strtolower(pathinfo($fontname, PATHINFO_EXTENSION));

            // Ignore unsupported font formats.
            if (!isset($mimetypes[$extension])) {
                continue;
            }

            // Full filesystem path.
            $fontfile = $fontdir . '/' . $fontname;

            // Only preload fonts that actually exist.
            if (!is_file($fontfile) || !is_readable($fontfile)) {
                continue;
            }

            // Generate the Moodle theme font URL.
            $fonturl = $PAGE->theme->font_url($fontname, 'theme')->out(false);

            $output .= \html_writer::empty_tag('link', [
                'rel' => 'preload',
                'href' => $fonturl,
                'as' => 'font',
                'type' => $mimetypes[$extension],
                'crossorigin' => 'anonymous',
            ]);

            $output .= PHP_EOL;
        }

        return $output;
    }
}
