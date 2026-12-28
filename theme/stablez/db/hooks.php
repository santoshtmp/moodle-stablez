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
 * Hook callbacks
 * https://moodledev.io/docs/4.5/apis/core/hooks
 *  
 * @package   theme_stablez
 * @copyright 2025 stablez
 * @author     santoshtmp7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * 
 */


defined('MOODLE_INTERNAL') || die();

$callbacks = [
    [
        'hook' => core\hook\output\before_standard_head_html_generation::class,
        'callback' => [theme_stablez\hooks\hook_callbacks::class, 'before_standard_head_html_generation'],
        'priority' => 0,
    ],
    [
        'hook' => core\hook\output\after_standard_main_region_html_generation::class,
        'callback' => [theme_stablez\hooks\hook_callbacks::class, 'after_standard_main_region_html_generation'],
        'priority' => 0,
    ],
    [
        'hook' => \core_course\hook\after_form_definition::class,
        'callback' => [theme_stablez\hooks\hook_callbacks::class, 'after_form_definition_core_course'],
        'priority' => 0,
    ],
    [
        'hook' => core\hook\after_config::class,
        'callback' => [theme_stablez\hooks\hook_callbacks::class, 'after_config'],
        'priority' => 0,
    ],
];
