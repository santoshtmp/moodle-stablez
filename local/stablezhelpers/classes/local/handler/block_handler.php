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
 * block handler for local_stablezhelpers plugin.
 *
 * @package    local_stablezhelpers
 * @copyright  2026 https://santoshmagar.com.np/
 * @author     santoshmagar.com.np
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_stablezhelpers\local\handler;

defined('MOODLE_INTERNAL') || die();


use core\output\html_writer;
use core\output\theme_config;
use local_stablezhelpers\content\contactus_manager;
use local_stablezhelpers\content\page_manager;
use local_stablezhelpers\datarepository\content_datarepository;
use local_stablezhelpers\datarepository\usermeta_datarepository;
use local_stablezhelpers\local\service\course_service;
use local_stablezhelpers\local\service\enrol_services;
use local_stablezhelpers\local\stablezhelpers;
use mod_customcert\my_certificates_table;
use mod_customcert\service\certificate_repository;
use theme_stablez\local\service\theme_settings_service;

defined('MOODLE_INTERNAL') || die();


/**
 * 
 */
class block_handler {
    /**
     * @var string $block_type Type of the stablez block
     */
    public $block_type;

    /**
     * @var \stdClass $block_settings
     */
    protected $block_settings;

    /**
     * @var \context $context
     */
    protected $context;

    /**
     * block component block_stablezblocks.
     */
    public const COMPONENT = 'block_stablezblocks';

    /**
     * File area name.
     */
    public const FILEAREA_FIELD_GALLERY = 'field_gallery';


    /**
     * init
     */
    public function __construct($block_type, $block_settings) {
        global $COURSE;
        $this->block_type = $block_type;
        $this->block_settings = $block_settings;
        $this->context = \core\context\course::instance($COURSE->id); // \context_course::instance($COURSE->id);
    }

    /**
     * define blocks type
     * @return array
     */
    public static function get_stablez_blocks_types() {
        $block_types = [
            'progress_bar' => 'Progress Bar Block',
            'enrol_btn' => 'Enroll Button Block',
            'resume_course_btn' => 'Resume Course Button',
            'course_info' => 'Course Information Block',
            'course_list' => "Available Courses Block",
            'my_course_list' => "My Enrolled Courses Block",
            'unenrol_course_list' => "Other Unenrolled Courses Block",
            'my_learning_dashboard' => "My Learning Dashboard",
            'contact_us' => "Contact Us Block",
            'start_guideline' => "Start Guideline Block",
            'title_only' => "Title Only",
            'gallery' => 'Gallery Block',
            'static_template_path' => 'Custom Static Template Path',
            'content_type_block' => 'Content Type Block',
        ];
        // array_multisort(array_column($block_types, 'name'), SORT_ASC, $block_types);;
        // ksort($block_types);
        return $block_types;
    }
    /**
     * 
     */
    public static function course_fields_list() {
        $course_meta_var = [];
        global $OUTPUT, $COURSE, $DB;
        $course_metad_fields = course_service::get_course_customfields($COURSE->id, "key_array");
        foreach ($course_metad_fields as $key => $field) {
            $course_meta_var[$field['shortname']] = $field['name'];
        }
        $course_meta_var['description_summary'] = 'Course description summary';
        $course_meta_var[''] = '- Select -';
        ksort($course_meta_var);

        return $course_meta_var;
    }

    /**
     * Get image options for file manager/editor.
     *
     * @param context $context      The context the filemanager applies to.
     * @param int     $maxfiles     Max number of files allowed.
     * @param int|string $maxsize   Max size per file. Either bytes (int) or
     *                              a human string like '3MB', '512KB', '1GB'.
     * @param array|null $accepted_types
     * @return array
     */
    public static function get_filemanager_options(
        $context = null,
        $maxfiles = 1,
        $maxsize = null,
        $accepted_types = null
    ): array {
        global $CFG;

        if ($context === null) {
            $context = \context_system::instance();
        }

        if ($accepted_types === null) {
            $accepted_types = ['image'];
        }

        // Resolve maxbytes: convert human-readable size string to bytes if needed.
        if ($maxsize === null) {
            $maxbytes = $CFG->maxbytes;
        } else if (is_numeric($maxsize)) {
            $maxbytes = (int) $maxsize;
        } else {
            $maxbytes = self::size_string_to_bytes($maxsize);
        }

        // Ensure webp is registered — safe no-op if it already exists.
        stablezhelpers::ensure_webp_registered();

        // Never allow more than the site-wide upload limit.
        $maxbytes = get_max_upload_file_size($CFG->maxbytes, $maxbytes);

        return [
            'maxfiles'       => $maxfiles,
            'maxbytes'       => $maxbytes,
            'trusttext'      => true,
            'noclean'        => true,
            'context'        => $context,
            'subdirs'        => false,
            'accepted_types' => $accepted_types,
        ];
    }

    /**
     * Convert a human-readable size string ('3MB', '512KB', '1GB') to bytes.
     *
     * @param string $size
     * @return int
     */
    protected static function size_string_to_bytes(string $size): int {
        $size = trim($size);
        if (!preg_match('/^([\d.]+)\s*(B|KB|MB|GB)?$/i', $size, $m)) {
            // Fallback if the format is unrecognised.
            return 0;
        }

        $value = (float) $m[1];
        $unit  = strtoupper($m[2] ?? 'B');

        $multipliers = [
            'B'  => 1,
            'KB' => 1024,
            'MB' => 1024 * 1024,
            'GB' => 1024 * 1024 * 1024,
        ];

        return (int) round($value * $multipliers[$unit]);
    }

    /**
     * get_block_stablez_content
     */
    public function get_block_stablez_content() {
        $method_name = "block_content_" . $this->block_type;
        if (method_exists($this, $method_name)) {
            return $this->$method_name();
        }
        return $this->default_block_content();
    }

    /**
     * default_block_content
     */
    protected function default_block_content() {
        if ($this->block_type) {
            return "Stablez Block Type (" . $this->block_type . ") is in development. Contact developer or site admin. ";
        }
        return "Stablez Block Type is not defined. Edit the block and set stablez Block Type";
    }

    /**
     * title_only
     */
    protected function block_content_title_only() {
        return ' ';
    }

    /**
     * gallery block 
     */
    protected function block_content_gallery() {
        global $OUTPUT;
        $template_content = [];
        $template_content['block_stablez_id'] = $this->block_settings->block_stablez_id;

        $fs = get_file_storage();
        $files = $fs->get_area_files(
            $this->block_settings->context->id,
            block_handler::COMPONENT,
            block_handler::FILEAREA_FIELD_GALLERY,
            $this->block_settings->instance->id,
            'sortorder, filename',
            false
        );

        if ($files) {
            $template_content['is_field_gallery'] = true;
            foreach ($files as $file) {
                $url = \moodle_url::make_pluginfile_url(
                    $file->get_contextid(),
                    $file->get_component(),
                    $file->get_filearea(),
                    $file->get_itemid(),
                    $file->get_filepath(),
                    $file->get_filename(),
                    false
                );

                $alt = pathinfo($file->get_filename(), PATHINFO_FILENAME);
                $alt = format_string($alt ?: get_string('image'));
                $template_content['field_gallery'][] = ['url' => $url, 'alt' => $alt];
            }
        }


        return $OUTPUT->render_from_template("block_stablezblocks/gallery", $template_content);
    }

    /**
     * enrol_btn
     */
    protected function block_content_enrol_btn() {
        global $OUTPUT, $USER, $COURSE;
        $template_content = [];
        $template_content['block_stablez_id'] = $this->block_settings->block_stablez_id;
        $template_content['is_enrolled'] = is_enrolled($this->context, $USER);
        if (!$template_content['is_enrolled']) {
            $template_content['enrol_url'] = \local_stablezhelpers\local\service\enrol_services::get_enrol_url($COURSE, $USER);
        }

        return $OUTPUT->render_from_template("block_stablezblocks/enrol_btn", $template_content);
    }

    /**
     * resume_course_btn
     */
    protected function block_content_resume_course_btn() {
        global $OUTPUT, $USER, $COURSE;
        $template_content = [];
        $template_content['block_stablez_id'] = $this->block_settings->block_stablez_id;
        $template_content['is_enrolled'] = is_enrolled($this->context, $USER);
        if (!$template_content['is_enrolled']) {
            $resume_course = course_service::get_resume_course($COURSE, $USER);
            if ($resume_course && isset($resume_course['resume_course_url'])) {
                $template_content['resume_course_url'] = $resume_course['resume_course_url'];
            }
        }

        return $OUTPUT->render_from_template("block_stablezblocks/resume_course_btn", $template_content);
    }

    /**
     * progress_bar
     */
    protected function block_content_progress_bar() {
        global $OUTPUT, $USER, $COURSE;
        $template_content = [];
        $template_content['block_stablez_id'] = $this->block_settings->block_stablez_id;
        $template_content['is_enrolled'] = is_enrolled($this->context, $USER);
        $template_content['course_percentage'] = course_service::get_course_completion_progress($COURSE, $USER->id);
        return $OUTPUT->render_from_template("block_stablezblocks/progress-bar", $template_content);
    }

    /**
     * contact_us
     */
    protected function block_content_contact_us() {
        global $OUTPUT;

        $manager = new \local_stablezhelpers\content\contactus_manager();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $manager->process_contact_form();
        }

        $template_content = $manager->export_for_form_template();
        $template_content['block_stablez_id'] = $this->block_settings->block_stablez_id;
        $template_content['title'] = format_string($this->block_settings->title);

        return $OUTPUT->render_from_template(
            'block_stablezblocks/contact-us',
            $template_content
        );
    }

    /**
     * course_list
     */
    protected function block_content_course_list() {
        global $OUTPUT;

        $course_list = '';
        $course_list_order = isset($this->block_settings->course_list_order) ? $this->block_settings->course_list_order : '';
        $course_list_order = !empty($course_list_order) ? explode(',', $this->block_settings->course_list_order) : '';
        if (!empty($course_list_order)) {
            $course_list = [];
            foreach ($course_list_order as $key => $course_id) {
                $course_list[] = course_service::course_card_info($course_id, true);
            }
        }
        $template_content = [];
        $template_content['block_stablez_id'] = $this->block_settings->block_stablez_id;
        $template_content['block_type'] = $this->block_type;
        $template_content['courses'] = $course_list;
        $template_content['title'] = '';
        return $OUTPUT->render_from_template("block_stablezblocks/course_list", $template_content);
    }

    /**
     * My Enrolled Courses List
     */
    protected function block_content_my_course_list() {
        global $OUTPUT, $USER;
        $perpage = 3;
        $filterparam = [
            'perpage' => $perpage,
            'addcustomfields' => true,
            'sortby' => 'enrolldate',
            'sortdir' => SORT_DESC,
            'addresumecourse' => true,
        ];
        $enrolled_courses = enrol_services::get_enrol_courses($USER->id, $filterparam);
        $totalrecords = $enrolled_courses['meta']['totalrecords'] ?? '';

        $template_content = [];
        $template_content['block_stablez_id'] = $this->block_settings->block_stablez_id;
        $template_content['block_type'] = $this->block_type;
        $template_content['courses'] = $enrolled_courses['data'] ?? [];
        $template_content['title'] = get_string('title_my_enrolled_courses', 'theme_stablez', (object)['totalrecords' => $totalrecords]);
        $template_content['totalrecords'] = $totalrecords;
        $template_content['is_next_page'] = ((int)$template_content['totalrecords'] > $perpage) ? true : false;
        if (empty($template_content['courses'])) {
            return '';
        }
        return $OUTPUT->render_from_template("block_stablezblocks/course_list", $template_content);
    }

    /**
     * Other Unenrolled Courses List
     */
    protected function block_content_unenrol_course_list() {
        global $OUTPUT, $USER;
        $perpage = 3;
        $filterparam = [
            'perpage' => $perpage,
            'addcustomfields' => true,
            'sortby' => 'timemodified',
            'sortdir' => SORT_DESC,
        ];
        $enrolled_courses = enrol_services::get_unenrol_courses($USER->id, $filterparam);
        $totalrecords = $enrolled_courses['meta']['totalrecords'] ?? '';

        $template_content = [];
        $template_content['block_stablez_id'] = $this->block_settings->block_stablez_id;
        $template_content['block_type'] = $this->block_type;
        $template_content['courses'] = $enrolled_courses['data'] ?? [];
        $template_content['title'] = get_string('title_other_unerolled_courses', 'theme_stablez', (object)['totalrecords' => $totalrecords]);
        $template_content['totalrecords'] = $totalrecords;
        $template_content['is_next_page'] = ((int)$template_content['totalrecords'] > $perpage) ? true : false;
        if (empty($template_content['courses'])) {
            return '';
        }
        return $OUTPUT->render_from_template("block_stablezblocks/course_list", $template_content);
    }

    /**
     * Other Unenrolled Courses List
     */
    protected function block_content_my_learning_dashboard() {
        global $OUTPUT, $USER, $PAGE;
        // courses data
        $enrolcourses = enrol_get_users_courses($USER->id, true);
        $completedcourses = enrol_services::get_enrol_courses(
            $USER->id,
            [
                'completionstatus' => 'completed',
                'addresumecourse' => true,
            ]
        );
        $notcompletedcourses = enrol_services::get_enrol_courses(
            $USER->id,
            [
                'completionstatus' => 'notcompleted',
                'adduserenrolments' => true,
                'addresumecourse' => true,
            ]
        );
        // Certificate data
        $pageurl = $PAGE->url;
        $pageurl->param('userid', $USER->id);
        $pageurl->param('tab', 'certificates');
        $download = optional_param('download', null, PARAM_ALPHA);
        $perpage = optional_param('perpage', 20, PARAM_INT);
        $table = new my_certificates_table($USER->id, $download);
        $table->define_baseurl($pageurl);
        if ($table->is_downloading()) {
            $table->download();
            exit();
        }
        ob_start();
        $table->out($perpage, false);
        $certificatesearned = ob_get_clean();
        $certrepo = new certificate_repository();
        $countcertificatesearned = $certrepo->get_number_of_certificates_for_user($USER->id);

        // Template content
        $template_content = [];
        $template_content['block_stablez_id'] = $this->block_settings->block_stablez_id;
        $template_content['block_type'] = $this->block_type;
        $template_content['user'] = $USER;
        $template_content['countenrollcourses'] = count($enrolcourses);
        $template_content['countcompletedcourses'] =  count($completedcourses['data'] ?? []);
        $template_content['countnotcompletedcourses'] =  count($notcompletedcourses['data'] ?? []);
        $template_content['countcertificatesearned'] = $countcertificatesearned;
        $template_content['certificatesearned'] = $certificatesearned;
        $template_content['completedcourses'] = $completedcourses['data'] ?? [];
        $template_content['notcompletedcourses'] = $notcompletedcourses['data'] ?? [];

        return $OUTPUT->render_from_template("block_stablezblocks/my_learning_dashboard", $template_content);
    }

    /**
     * course_info
     */
    protected function block_content_course_info() {
        global $OUTPUT, $COURSE, $DB;

        $course_id = empty($this->block_settings->course_list) ? $COURSE->id : end($this->block_settings->course_list);

        $course_fields = $this->block_settings->course_fields_order;
        $course_fields = is_string($course_fields) ? json_decode($course_fields, true) : $course_fields;
        $course_fields = is_array($course_fields) ? $course_fields : [];

        $course_fields_metadata = course_service::get_course_customfields($course_id, "key_array");
        $course_fields_value = [];
        $index = 0;
        foreach ($course_fields as $field_shortname => $display_option) {
            if ($field_shortname === 'description_summary') {
                $course = $DB->get_record('course', ['id' => $course_id]);
                $label = 'Summary';
                $value = course_service::get_course_formatted_summary($course);
            } else {
                $label = $course_fields_metadata[$field_shortname]['name'] ?? '';
                $value = $course_fields_metadata[$field_shortname]['value'] ?? '';
            }
            if ($field_shortname === 'intro_video' &&  $value) {
                $video_id = $thumbnail_url = '';
                $video_url = $value;
                if (str_contains($value, 'vimeo.com')) {
                    $video_type = 'vimeo';
                } elseif (str_contains($value, 'youtube.com') || str_contains($value, 'youtu')) {
                    $video_type = 'youtube';
                } else {
                    $video_type = '';
                }
                if ($video_type == 'youtube') {
                    $pattern = '/(?:https?:\/\/)?(?:www\.)?(?:youtube\.com\/(?:[^\/\n\s]+\/\S+\/|(?:v|e(?:mbed)?)\/|\S*\?v=)|youtu\.be\/)([a-zA-Z0-9_-]{11})/';
                    preg_match($pattern, $value, $matches);
                    // preg_match('%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?)/|.*[?&]v=)|youtu\.be/)([^"&?/ ]{11})%i', $value, $matches);
                    $video_id = isset($matches[1]) ? $matches[1] : $video_id;
                    $thumbnail_url = 'http://img.youtube.com/vi/' . $video_id . '/hqdefault.jpg';
                    $video_url = "https://www.youtube.com/embed/" . $video_id;
                    $value = $video_url;
                }
                if ($video_type == 'vimeo') {
                    // preg_match('/<iframe[^>]+src="([^"]+)"/i', $value, $matches);
                    // $value = isset($matches[1]) ? $matches[1] : $value;
                    // preg_match('/vimeo\.com\/video\/(\d+)/', $embed_video, $matches);
                    $pattern = '/vimeo\.com\/(?:channels\/[\w]+\/|groups\/[\w]+\/videos\/|album\/\d+\/video\/|video\/|)(\d+)(?:\?.*?h=([\w\d]+))?/';
                    // $pattern = '/(?:https?:\/\/)?(?:www\.)?vimeo\.com\/(?:channels\/[\w]+\/|groups\/[\w]+\/videos\/|album\/\d+\/video\/|video\/|)(\d+)/';
                    preg_match($pattern, $value, $matches);
                    $video_id = isset($matches[1]) ? $matches[1] : $video_id;
                    $video_id = isset($matches[2]) ? $video_id . '/' . $matches[2] : $video_id;
                    // $thumbnail = self::get_vimeo_data_from_id($video_id, 'thumbnail_url');
                    // if ($thumbnail) {
                    //     $thumbnail_url = $thumbnail;
                    // }
                }
                $course_fields_value[$field_shortname]['thumbnail_url'] = $thumbnail_url;
                // var_dump($value);
                // var_dump($video_type);
                // var_dump($video_id);
                // var_dump($thumbnail_url);
            }

            // 
            $course_fields_value[$index][$field_shortname]['classname'] = str_replace("_", "-", $field_shortname);
            if ($display_option == 'value') {
                $course_fields_value[$index][$field_shortname]['value'] = $value;
            } else {
                $course_fields_value[$index][$field_shortname]['label'] = $label;
                $course_fields_value[$index][$field_shortname]['value'] = $value;
            }
            $index++;
        }

        $course_informations = '';
        foreach ($course_fields_value as $key => $fields_value) {
            $course_info =  $OUTPUT->render_from_template("block_stablezblocks/course_info", $fields_value);
            if (!$course_info) {
                $otherField = [
                    'otherfield' => reset($fields_value)
                ];
                $course_info =  $OUTPUT->render_from_template("block_stablezblocks/course_info", $otherField);
            }
            $course_informations .= $course_info;
        }
        // 
        $template_content = [];
        $template_content['block_stablez_id'] = $this->block_settings->block_stablez_id;
        $template_content['course_id'] = $course_id;
        // $template_content['course_fields'] = $course_fields_value;
        $template_content['course_informations'] = $course_informations;

        return $OUTPUT->render_from_template("block_stablezblocks/course_informations", $template_content);
    }

    /**
     * static_template_path
     */
    protected function block_content_static_template_path() {
        global $OUTPUT;
        // Check if the template really exists
        $templatename = $this->block_settings->static_template_path;
        if (!stablezhelpers::template_exists($templatename)) {
            return "Unknown template path";
        }

        $template_content = [];
        return $OUTPUT->render_from_template($templatename, $template_content);
    }

    /**
     * content_type_block
     */
    protected function block_content_content_type_block() {
        global $OUTPUT, $PAGE;
        // Check if the template really exists
        $content_type_block_id = (int) $this->block_settings->content_type_block;
        $content = content_datarepository::get_by_id($content_type_block_id, false);
        if (empty($content)) {
            return "Cannot find the content block with id: " . $content_type_block_id;
        }

        $ctabuttons = content_datarepository::get_meta_value($content->id, content_datarepository::CTA_META_KEY);
        if (!empty($ctabuttons)) {
            $content->isctabuttons = true;
            $ctabuttons = json_decode($ctabuttons);
            foreach ($ctabuttons as $key => &$value) {
                if (!empty($value->label)) {
                    $value->label = format_string($value->label);
                }
            }

            $content->ctabuttons = $ctabuttons;
        }

        $repeateditems = content_datarepository::get_meta_value($content->id, content_datarepository::BLOCK_REPEATED_ITEM_META_KEY);
        if (!empty($repeateditems)) {
            $content->isrepeateditems = true;
            $repeateditems = json_decode($repeateditems);

            $context = \context_system::instance();
            $fs = get_file_storage();

            foreach ($repeateditems as $key => &$value) {
                if (!empty($value->title)) {
                    $value->title = format_string($value->title);
                }
                if (!empty($value->subtitle)) {
                    $value->subtitle = format_string($value->subtitle);
                }
                if (!empty($value->desc)) {
                    $value->desc = format_text($value->desc);
                }
                // imageitemid
                if ($value->imageitemid) {
                    $value->imageurl = '';

                    if (!empty($value->imageitemid)) {
                        $files = $fs->get_area_files(
                            $context->id,
                            'local_stablezhelpers',
                            'contentitemimage',
                            $value->imageitemid,
                            'filename',
                            false // Exclude directories.
                        );

                        if ($files) {
                            $file = reset($files);

                            $value->imageurl = \moodle_url::make_pluginfile_url(
                                $file->get_contextid(),
                                $file->get_component(),
                                $file->get_filearea(),
                                $file->get_itemid(),
                                $file->get_filepath(),
                                $file->get_filename()
                            )->out(false);
                        }
                    }
                }
            }
            $content->repeateditems = $repeateditems;
        }

        $tag_lists = content_datarepository::get_meta_value(
            $content->id,
            content_datarepository::BLOCK_TAG_LISTS_META_KEY
        );
        $content->is_tag_lists = !empty($tag_lists);
        if (!empty($tag_lists)) {
            $tags = stablezhelpers::get_tag_line_list($tag_lists);
            $content->tag_lists = $tags;
        }

        $templatename = 'local_stablezhelpers/block/view_id_' . $content->id;
        if (!stablezhelpers::template_exists($templatename)) {
            $templatename = 'local_stablezhelpers/block/view'; // fallback default
        }

        $editcontenturl = page_manager::get_action_page_url($content->id, $content->contenttype);
        $editcontenturl->param('returnurl', $PAGE->url->out(false));

        $template_content = [];
        $template_content['block_stablez_id'] = $this->block_settings->block_stablez_id;
        $template_content['content'] = $content;
        $template_content['edit_url'] = $editcontenturl->out(false);
        $template_content['is_edit_mode'] = $PAGE->user_is_editing();

        return $OUTPUT->render_from_template($templatename, $template_content);
    }

    /**
     * course_rating
     */
    protected function block_content_course_rating() {
        // global $OUTPUT, $PAGE;
        // $courserating = optional_param('courserating', 0, PARAM_INT);
        // if ($courserating == '1') {
        //     $rating = optional_param('rating', 0, PARAM_INT);
        //     $feedback = optional_param('feedback', 0, PARAM_TEXT);
        //     // var_dump($rating);
        //     // var_dump($feedback);
        //     $data = [
        //         'rating' => $rating,
        //         'feedback' => $feedback
        //     ];
        //     courserating_handler::save_data('', $data, $PAGE->url->out());
        // }
        // $get_path = $PAGE->url->get_path();
        // $params = $PAGE->url->params();
        // $params['courserating'] = 1;
        // $template_content = [];
        // $template_content['rating_action'] = (new \moodle_url($get_path, $params))->out(false);
        // $template_content['block_stablez_id'] = $this->block_settings->block_stablez_id;
        // return $OUTPUT->render_from_template("block_stablezblocks/course_rating", $template_content);
    }


    /**
     * faqs 
     */
    protected function block_content_faqs() {
        global $OUTPUT;
        $template_content = [];
        // $template_content['block_stablez_id'] = $this->block_settings->block_stablez_id;
        // $template_content['title'] = $this->block_settings->title;
        // $template_content['faq_datas'] = faqs_handler::get_faqs_question_data_in_array(-1);
        // return $OUTPUT->render_from_template("block_stablezblocks/faqs", $template_content);
    }


    /**
     * testimonial 
     */
    protected function block_content_testimonial() {
        global $OUTPUT;
        // $template_content = [];
        // $template_content['block_stablez_id'] = $this->block_settings->block_stablez_id;
        // $template_content['title'] = $this->block_settings->title;
        // $template_content['testimonial_datas'] = testimonial_handler::get_data_in_array(-1);
        // return $OUTPUT->render_from_template("block_stablezblocks/testimonial", $template_content);
    }

    /**
     * start_guideline
     */
    protected function block_content_start_guideline() {
        global $OUTPUT;
        $template_content = [];
        $template_content['block_stablez_id'] = $this->block_settings->block_stablez_id;
        $template_content['title'] = $this->block_settings->title;
        $template_content = array_merge($template_content, theme_settings_service::get_instance()->start_guideline_settings());
        return $OUTPUT->render_from_template("block_stablezblocks/start-guideline", $template_content);
    }

    /**
     * Grab the specified data like Thumbnail URL of a publicly embeddable video hosted on Vimeo.
     *
     * @param  str $video_id The ID of a Vimeo video.
     * @param  str $data 	  Video data to be fetched
     * @return str            The specified data
     */
    protected function get_vimeo_data_from_id($video_id, $data) {
        if (!$video_id) {
            return '';
        }
        // $request = wp_remote_get('https://vimeo.com/api/oembed.json?url=https://vimeo.com/' . $video_id);
        // $response = wp_remote_retrieve_body($request);
        // $video_array = json_decode($response, true);
        // if ($video_array) {
        //     return $video_array[$data];
        // } else {
        return '';
        // }
    }

    /**
     * ===== END =====
     */
}
