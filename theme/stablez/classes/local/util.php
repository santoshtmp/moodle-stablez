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
 * Custom util functions
 *
 */

namespace theme_stablez\local;

use local_stablezhelpers\datarepository\usermeta_datarepository;
use local_stablezhelpers\local\service\course_service;
use local_stablezhelpers\local\service\enrol_services;
use local_stablezhelpers\local\stablezhelpers;

defined('MOODLE_INTERNAL') || die();

/**
 * Class to get some util info in Moodle.
 *
 * @package    theme_stablez
 * @copyright  2025 https://santoshmagar.com.np/
 * @author     santoshtmp7
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class util {
    /**
     * 
     */
    public static function get_continue_last_courses() {
        global $OUTPUT, $SITE, $USER, $DB;

        $courses = enrol_get_users_courses($USER->id);

        if (empty($courses)) {
            // User has no enrolled courses.
            $templatename = "theme_stablez/parts/homepage/first-user-landing";

            $stringparams = (object) [
                'sitename' => $SITE->fullname,
                'username' => fullname($USER),
            ];

            $templatecontext = [
                'user' => $USER,
                'welcome_to_site_user' => get_string('welcome_to_site_user', 'theme_stablez', $stringparams),
                'courses_url' => stablezhelpers::get_moodle_url('/course/index.php', [], true),
            ];
            return $OUTPUT->render_from_template($templatename, $templatecontext);
        } else {
            // User has enrolled courses, get the last accessed courses.

            $templatename = "theme_stablez/parts/continue-last-courses";
            $sql = "SELECT ula.*
                    FROM {user_lastaccess} ula
                    JOIN {enrol} e ON e.courseid = ula.courseid
                    JOIN {user_enrolments} ue ON ue.enrolid = e.id
                    WHERE ula.userid = :userid
                    AND ue.userid = :userid2
                    AND ue.status = :userstatus
                    AND e.status = :enrolstatus
                ORDER BY ula.timeaccess DESC";

            $params = [
                'userid' => $USER->id,
                'userid2' => $USER->id,
                'userstatus' => ENROL_USER_ACTIVE,
                'enrolstatus' => ENROL_INSTANCE_ENABLED,
            ];
            $user_lastaccess = $DB->get_records_sql($sql, $params, 0, 2);
            $lastaccess_courses = [];
            foreach ($user_lastaccess as $lastaccess) {
                $courseid = $lastaccess->courseid;

                if ($DB->record_exists('course', ['id' => $courseid])) {
                    $course = get_course($courseid);

                    $coursecategories = $DB->get_record('course_categories', ['id' => $course->category]);

                    $is_enrolled = enrol_services::is_enrolled($USER->id, $course->id) ?? false;
                    $resume_course_url = '';
                    $current_cm_name = '';
                    $current_cm_section_name = '';
                    if ($is_enrolled) {
                        $resume_course = course_service::get_resume_course($course, $USER);
                        if ($resume_course && isset($resume_course['resume_course_url'])) {
                            $resume_course_url = $resume_course['resume_course_url'];
                            $current_cm_name = $resume_course['cmname'];
                            $current_cm_section_name = get_section_name(
                                $course,
                                $resume_course['cmsectionnum']
                            );
                        } else {
                            $resume_course_url = stablezhelpers::get_moodle_url('/course/view.php', ['id' => $course->id], true);
                        }
                    }

                    $courseInfo = [
                        'id' => $course->id,
                        'shortname' => $course->shortname,
                        'fullname' => format_string($course->fullname),
                        'category' => $course->category,
                        'categoryname' => $coursecategories ? format_string($coursecategories->name) : '',
                        'course_url' => stablezhelpers::get_moodle_url('/course/view.php', ['id' => $course->id], true),
                        'course_image_url' => course_service::get_course_image($course, true),
                        'category_url' => stablezhelpers::get_moodle_url('/course/index.php', ['categoryid' => $course->category], true),
                        'is_enrolled' => $is_enrolled,
                        'progress' => course_service::get_course_completion_progress($course, $USER->id),
                        'resume_course_url' => $resume_course_url,
                        'current_cm_name' => $current_cm_name,
                        'current_cm_section_name' => $current_cm_section_name,
                    ];

                    $lastaccess_courses[] = $courseInfo;
                }

                if (count($lastaccess_courses) >= 1) {
                    break;
                }
            }

            $templatecontext = [
                'user' => $USER,
                'lastaccess_courses' => $lastaccess_courses,
                'is_lastaccess_courses' => !empty($lastaccess_courses),
            ];

            return $OUTPUT->render_from_template($templatename, $templatecontext);
        }
    }
}
