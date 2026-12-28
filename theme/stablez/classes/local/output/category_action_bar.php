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

use action_menu;
use action_menu_link_secondary;
use context_coursecat;
use core_course_category;
use core_course\course_request;
use moodle_page;
use moodle_url;

/**
 * Overridden category_action_bar for theme stablez.
 *
 * @package    theme_stablez
 * @copyright 2025 stablez
 * @author    santoshtmp7 <https://santoshmagar.com.np/>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class category_action_bar extends \core_course\output\category_action_bar {

    /**
     * Export the content to be displayed on the category page.
     *
     * @param \renderer_base $output
     * @return array Consists of the following:
     *              - categoryselect A list of available categories to be fed into a urlselect
     *              - search The course search form
     *              - additionaloptions Additional actions that can be performed in a category
     */
    public function export_for_template_filter_actionbar(\renderer_base $output): array {
        $additionaloptions = $this->get_additional_category_options();
        // Generate the action menu if there are additional options.
        if (!empty($additionaloptions)) {
            $actionmenu = new action_menu();
            $actionmenu->set_kebab_trigger(get_string('moreactions'));
            $actionmenu->set_additional_classes('ms-auto');
            foreach ($additionaloptions['options'] as $option) {
                $actionmenu->add(new action_menu_link_secondary(
                    $option['url'],
                    null,
                    $option['string']
                ));
            }
            $actionmenucontent = $output->render($actionmenu);
        }

        // 
        $filtervalue_exist = false;
        if ($this->searchvalue) {
            $filtervalue_exist = true;
        }
        $categoryselectoptions = [];
        $categorylistexist = false;
        $categories = core_course_category::make_categories_list();
        if (count($categories) > 1) {
            $categoryid = optional_param('coursecategory', 0, PARAM_INT);
            if (!$categoryid) {
                $categoryid = optional_param('categoryid', 0, PARAM_INT);
            }
            if ($categoryid) {
                $filtervalue_exist = true;
            }
            $categoryselectoptions[] = [
                'id' => '',
                'name' =>  get_string('allcoursecategory', 'theme_stablez'),
            ];
            $categorylistexist = true;
            foreach ($categories as $id => $cat) {
                $categoryselectoptions[] = [
                    'id' => $id,
                    'name' => $cat,
                    'iscurrent' => ($categoryid == $id) ? true : false
                ];
            }
        }

        return [
            'categorylistexist' => $categorylistexist,
            'categoryselectoptions' => $categoryselectoptions,
            'searchvalue' => $this->searchvalue,
            'filtervalue_exist' => $filtervalue_exist,
            'additionaloptions' => $actionmenucontent ?? '',
        ];
    }

    /**
     * Gets the url_select to be displayed in the participants page if available.
     *
     * @param \renderer_base $output
     * @return object|null The content required to render the url_select
     */
    protected function get_category_select(\renderer_base $output): ?object {

        if (!$this->searchvalue && !core_course_category::is_simple_site()) {
            $categories = core_course_category::make_categories_list();
            if (count($categories) > 1) {

                $url = new moodle_url('/course/index.php');
                $options[$url->out()] = get_string('allcoursecategory', 'theme_stablez');

                foreach ($categories as $id => $cat) {
                    $url = new moodle_url($this->page->url, ['categoryid' => $id]);
                    $options[$url->out()] = $cat;
                }
                $currenturl = new moodle_url($this->page->url, ['categoryid' => $this->category->id]);
                $select = new \url_select($options, $currenturl, null);
                $select->set_label(get_string('categories'), ['class' => 'sr-only visually-hidden']);
                $select->class .= ' text-truncate w-100';

                return $select->export_for_template($output);
            }
        }

        return null;
    }
}
