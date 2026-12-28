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

namespace theme_stablez\local\output;

defined('MOODLE_INTERNAL') || die();

class language_menu extends \core\output\language_menu {

    /**
     * Export the data.
     *
     * @param \renderer_base $output
     * @return array with the title for the menu and an array of items.
     */
    public function export_for_template(\renderer_base $output): array {
        // Early return if a lang menu does not exists.
        if (!$this->show_language_menu()) {
            return [];
        }

        $nodes = [];
        $activelanguage = '';
        $active_langtype = '';

        // Add the lang picker if needed.
        foreach ($this->langs as $langtype => $langname) {
            $isactive = $langtype == $this->currentlang;
            $attributes = [];
            if (!$isactive) {
                // Set the lang attribute for languages different from the page's current language.
                $attributes[] = [
                    'key' => 'lang',
                    'value' => get_html_lang_attribute_value($langtype),
                ];
            }
            $node = [
                'title' => $langname,
                'text' => $langname,
                'link' => true,
                'isactive' => $isactive,
                'url' => $isactive ? new \moodle_url('#') : new \moodle_url($this->page->url, ['lang' => $langtype]),
                'langtype' => $langtype,
                'symbol' => $this->get_lang_symbol($langtype),

            ];
            if (!empty($attributes)) {
                $node['attributes'] = $attributes;
            }

            $nodes[] = $node;

            if ($isactive) {
                $activelanguage = $langname;
                $active_langtype = $langtype;
            }
        }

        return [
            'title' => $activelanguage,
            'active_langtype' => $active_langtype,
            'items' => $nodes,
            'symbol' => $this->get_lang_symbol($active_langtype),
        ];
    }

    /**
     * Get the symbol for a given language type.
     *
     * @param string $langtype The language type.
     * @return string The symbol for the language.
     */
    public function get_lang_symbol($langtype) {
        if ($langtype === 'en') {
            return 'EN';
        } else if ($langtype === 'ne') {
            return 'ने';
        } else if ($langtype === 'fr') {
            return 'FR';
        } else if ($langtype === 'es') {
            return 'ES';
        } else if ($langtype === 'de') {
            return 'DE';
        } else if ($langtype === 'it') {
            return 'IT';
        } else if ($langtype === 'pt') {
            return 'PT';
        } else if ($langtype === 'zh_cn') {
            return 'ZH-CN';
        } else if ($langtype === 'ja') {
            return 'JA';
        } else if ($langtype === 'ko') {
            return 'KO';
        } else if ($langtype === 'ru') {
            return 'RU';
        } else if ($langtype === 'ar') {
            return 'AR';
        } else if ($langtype === 'hi') {
            return 'HI';
        }
        return '';
    }
}
