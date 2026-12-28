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
 * @package   theme_stablez   
 * @copyright 2025 stablez
 * @author    santoshtmp7
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_stablez\output;

use cm_info;
use context;
use context_module;
use core\output\html_writer;
use mod_quiz\access_manager;
use mod_quiz\form\preflight_check_form;
use mod_quiz\output\view_page;
use mod_quiz\quiz_attempt;
use moodle_url;
use popup_action;
use single_button;
use stdClass;

defined('MOODLE_INTERNAL') || die();

class mod_quiz_renderer extends \mod_quiz\output\renderer {
    // Override methods here.

    /**
     * Display the prev/next buttons that go at the bottom of each page of the attempt.
     *
     * @param int $page the page number. Starts at 0 for the first page.
     * @param bool $lastpage is this the last page in the quiz?
     * @param string $navmethod Optional quiz attribute, 'free' (default) or 'sequential'
     * @return string HTML fragment.
     */
    protected function attempt_navigation_buttons($page, $lastpage, $navmethod = 'free') {
        $output = '';

        $output .= html_writer::start_tag('div', ['class' => 'submitbtns']);
        if ($page > 0 && $navmethod == 'free') {
            $output .= html_writer::empty_tag('input', [
                'type' => 'submit',
                'name' => 'previous',
                'value' => get_string('prev_question', 'theme_stablez'),
                'class' => 'mod_quiz-prev-nav btn btn-secondary',
                'id' => 'mod_quiz-prev-nav'
            ]);
            $this->page->requires->js_call_amd('core_form/submit', 'init', ['mod_quiz-prev-nav']);
        }
        if ($lastpage) {
            $nextlabel = get_string('endtest', 'quiz');
        } else {
            $nextlabel = get_string('next_question', 'theme_stablez');
        }
        $output .= html_writer::empty_tag('input', [
            'type' => 'submit',
            'name' => 'next',
            'value' => $nextlabel,
            'class' => 'mod_quiz-next-nav btn btn-primary',
            'id' => 'mod_quiz-next-nav'
        ]);
        $output .= html_writer::end_tag('div');
        $this->page->requires->js_call_amd('core_form/submit', 'init', ['mod_quiz-next-nav']);

        return $output;
    }

    /**
     * Custom function
     * @param stdClass $quiz the quiz settings row from the database.
     * @param view_page $viewobj
     * 
     */
    protected function custom_check_quiz_result($quiz, $viewobj) {
        global $OUTPUT, $USER;
        $gradeitem = \grade_item::fetch([
            'itemtype' => 'mod',
            'itemmodule' => 'quiz',
            'iteminstance' => $quiz->id,
        ]);

        if ($gradeitem) {
            // $usergrade = $gradeitem->get_grade($USER->id);
            // $passgrade = quiz_format_grade($quiz, $gradeitem->gradepass);
            $passgrade = format_float($gradeitem->gradepass, 0);
            $mygrade = format_float($viewobj->mygrade, 0);
            $maxgrade = format_float($quiz->grade, 0);

            if (is_numeric($mygrade)) {
                $templatecontext = [
                    'passgrade' => $passgrade,
                    'mygrade' => $mygrade,
                    'maxgrade' => $maxgrade,
                    'percentage' => ((int)$mygrade / (int)$maxgrade) * 100,
                    'ispass' => ($mygrade >= $passgrade) ? true : false,
                    'result' => ($mygrade >= $passgrade) ? 'pass' : 'fail',
                ];

                return $OUTPUT->render_from_template('theme_stablez/mod_quiz/custom_check_quiz_result', $templatecontext);
            }
        }
    }

   /*
     * View Page
     */
    /**
     * Generates the view page
     *
     * @param stdClass $course the course settings row from the database.
     * @param stdClass $quiz the quiz settings row from the database.
     * @param stdClass $cm the course_module settings row from the database.
     * @param context_module $context the quiz context.
     * @param view_page $viewobj
     * @return string HTML to display
     */
    public function view_page($course, $quiz, $cm, $context, $viewobj) {
        $output = '';

        $output .= $this->custom_check_quiz_result($quiz, $viewobj);
        $output .= $this->view_page_tertiary_nav($viewobj);

        $output .= $this->view_information($quiz, $cm, $context, $viewobj->infomessages);
        $output .= $this->view_result_info($quiz, $context, $cm, $viewobj);
        $output .= $this->render($viewobj->attemptslist);
        $output .= $this->box($this->view_page_buttons($viewobj), 'quizattempt');
        return $output;
    }

    /**
     * Attempt Page
     *
     * @param quiz_attempt $attemptobj Instance of quiz_attempt
     * @param int $page Current page number
     * @param access_manager $accessmanager Instance of access_manager
     * @param array $messages An array of messages
     * @param array $slots Contains an array of integers that relate to questions
     * @param int $id The ID of an attempt
     * @param int $nextpage The number of the next page
     * @return string HTML to output.
     */
    public function attempt_page(
        $attemptobj,
        $page,
        $accessmanager,
        $messages,
        $slots,
        $id,
        $nextpage
    ) {
        $output = '';
        $output .= $this->header();
        $output .= $this->during_attempt_tertiary_nav($attemptobj->view_url());
        $output .= $this->quiz_notices($messages);
        $output .= $this->countdown_timer($attemptobj, time());
        $output .= $this->attempt_form($attemptobj, $page, $slots, $id, $nextpage);
        $output .= $this->get_current_quiz_attempt_navigation();
        $output .= $this->footer();
        return $output;
    }

    /**
     * Custom function
     */
    public function get_current_quiz_attempt_navigation() {
        global $PAGE;
        $quiznavigation = '';
        if ($PAGE->pagetype === 'mod-quiz-attempt') {
            $attemptid = optional_param('attempt', 0, PARAM_INT);
            $page = optional_param('page', 0, PARAM_INT);
            if ($attemptid) {
                try {
                    $attemptobj = \mod_quiz\quiz_attempt::create($attemptid);

                    $quizrenderer = $PAGE->get_renderer('mod_quiz');

                    $navbc = $attemptobj->get_navigation_panel(
                        $quizrenderer,
                        \mod_quiz\output\navigation_panel_attempt::class,
                        $page
                    );
                    $quiznavigation = html_writer::start_tag('div', ['class' => 'quiz-attempt-navigation-wrap']);
                    $quiznavigation .= $navbc->content;
                    $quiznavigation .= html_writer::end_tag('div');
                } catch (\Throwable $e) {
                    debugging(
                        'Unable to generate quiz navigation: ' . $e->getMessage(),
                        DEBUG_DEVELOPER
                    );
                }
            }
        }
        return $quiznavigation;
    }
}
