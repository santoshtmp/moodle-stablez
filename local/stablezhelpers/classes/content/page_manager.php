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
 * Page content manager class for local_stablezhelpers plugin.
 *
 * @package    local_stablezhelpers
 * @copyright  2026 https://santoshmagar.com.np/
 * @author     santoshmagar.com.np
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_stablezhelpers\content;

use core\exception\moodle_exception;
use core\output\action_menu;
use core\output\pix_icon;
use html_writer;
use local_stablezhelpers\local\table\stablezhelpers_flexible_table;
use local_stablezhelpers\datarepository\content_datarepository;
use local_stablezhelpers\datarepository\usermeta_datarepository;

defined('MOODLE_INTERNAL') || die();

/**
 * Manager class for handling page content operations.
 *
 * Handles business logic for page content including CRUD operations,
 * validation, and coordination between repository and view layers.
 *
 * @package    local_stablezhelpers
 * @copyright  2026 https://santoshmagar.com.np/
 * @author     santoshmagar.com.np
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class page_manager {

    /** @var \context System context instance */
    protected $context;

    /**
     * Constructor.
     *
     * Initializes the system context for capability checks.
     */
    public function __construct() {
        $this->context = \context_system::instance();
    }

    /**
     * Get the action page path for content editing.
     *
     * @return string Path to the content edit page
     */
    public static function get_action_page_path() {
        return '/local/stablezhelpers/content/edit.php';
    }

    /**
     * Get the action page URL for content editing.
     *
     * @param int|null $id Content ID for edit operations (null for current id)
     * @param string $type
     * @param string $action
     *
     * @return \moodle_url URL to the content index page
     */
    public static function get_action_page_url($id = null, $type = 'page', $action = '') {
        $id = $id ?: optional_param('id', 0, PARAM_INT);
        $param = [
            'type' => $type,
            'id' => $id
        ];
        if ($action) {
            $param['action'] = $action;
            $param['sesskey'] = sesskey();
        }
        return new \moodle_url(self::get_action_page_path(), $param);
    }

    /**
     * Get the view page path for content viewing.
     *
     * @return string Path to the content view page
     */
    public static function get_view_page_path() {
        return '/local/stablezhelpers/content/view.php';
    }

    /**
     * Get the view page URL for content viewing.
     *
     * @param int|null $id Content ID for edit operations (null for current id)
     *
     * @return \moodle_url URL to the content index page
     */
    public static function get_view_page_url($id = null) {
        $id = $id ?: required_param('id', PARAM_INT);
        $param = [
            'id' => $id
        ];
        return new \moodle_url(self::get_view_page_path(), $param);
    }


    /**
     * Get the listing page path for content management.
     *
     * @return string Path to the content listing page
     */
    public static function get_listing_page_path() {
        return '/local/stablezhelpers/content/index.php';
    }

    /**
     * Get the listing page URL for content management.
     *
     * @param array $param Parameters to append to the URL.
     * @return \moodle_url URL to the content index page.
     */
    public static function get_listing_page_url(array $param = []) {
        return new \moodle_url(self::get_listing_page_path(), $param);
    }


    /**
     * Get image options for file manager/editor.
     * 
     * @return array
     */
    public static function get_image_filemanager_options(): array {
        global $CFG;

        return [
            'maxfiles' => 1,
            'maxbytes' => $CFG->maxbytes,
            'trusttext' => true,
            'noclean' => true,
            'context' => \context_system::instance(),
            'subdirs' => false,
            'accepted_types' => ['image'],
        ];
    }

    /**
     * Get image file URL from file ID.
     *
     * @param object $data.
     * @return \moodle_url|false
     */
    public static function get_image_file_url($data) {
        $output_files = [];
        $component = 'local_stablezhelpers';
        $filearea = 'content_page_image';
        $context = \context_system::instance();
        $fs = get_file_storage();

        $files = $fs->get_area_files(
            $context->id,
            $component,
            $filearea,
            $data->id,
            'sortorder, filename',
            false
        );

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

            $alt = format_string(
                $alt ?: get_string('image'),
                true,
                ['context' => $context]
            );

            $output_files[] = [
                'url' => $url,
                'alt' => $alt,
            ];
        }

        return $output_files;
    }

    /**
     * Process content form submission (add/edit).
     *
     * Handles creating new content or updating existing content based on form data.
     * Uses database transactions to ensure data integrity.
     *
     * @param object $formdata Submitted form data
     * @param int|null $id Content ID for edit operations (null for create)
     * @return int|false New/updated content ID on success, false on failure
     *
     * @throws moodle_exception On database errors
     */
    public static function process_form($formdata, $id = null) {
        global $DB, $CFG, $USER;

        $transaction = $DB->start_delegated_transaction();

        try {
            $context = \context_system::instance();
            $component = 'local_stablezhelpers';

            // Prepare content data.
            $contentrecord = new \stdClass();
            $contentrecord->title = $formdata->title ?? '';
            $contentrecord->subtitle = $formdata->subtitle ?? '';
            $contentrecord->shortname = $formdata->shortname ?? null;
            $contentrecord->contenttype = $formdata->type ?? content_datarepository::DEFAULT_CONTENT_TYPE;
            $contentrecord->status = $formdata->status ?? 0;
            $contentrecord->parentid = $formdata->parentid ?? 0;
            $contentrecord->image = !empty($formdata->image_filemanager) ? 1 : 0;

            /*
            * ---------------------------------------------------------
            * Handle content editor.
            * ---------------------------------------------------------
            *
            * For existing content, use the content ID as itemid.
            * For new content, we need the new database ID first.
            */
            if ($id) {
                // Validate content ID.
                if ((int)$formdata->id !== (int)$id) {
                    \core\notification::error(get_string('contentnotfound', 'local_stablezhelpers'));
                    return false;
                }

                $contentrecord->id = $id;

                /*
                * Save the record first so we have a stable content ID
                * for the editor filearea.
                */
                $result = content_datarepository::update($contentrecord);

                if (!$result) {
                    throw new moodle_exception('dberror', 'error');
                }

                $itemid = $id;
            } else {
                /*
                * Create the content record first.
                */
                $newid = content_datarepository::create($contentrecord);

                if (!$newid) {
                    throw new moodle_exception('dberror', 'error');
                }

                $itemid = $newid;
                $result = $newid;
            }

            /*
            * ---------------------------------------------------------
            * Save embedded editor files.
            * ---------------------------------------------------------
            */
            if (isset($formdata->content)) {
                $editor_options = [
                    'maxfiles' => EDITOR_UNLIMITED_FILES,
                    'maxbytes' => $CFG->maxbytes,
                    'trusttext' => true,
                    'noclean' => true,
                    'context' => $context,
                    'subdirs' => false,
                ];

                /*
                * The draft itemid comes from the editor.
                */
                $draftitemid = $formdata->content['itemid'];

                /*
                * Move draft files into:
                *
                * local_stablezhelpers/content/<contentid>/
                */
                $contentrecord->content = file_save_draft_area_files(
                    $draftitemid,
                    $context->id,
                    $component,
                    'content',
                    $itemid,
                    $editor_options,
                    $formdata->content['text']
                );

                $contentrecord->contentformat = $formdata->content['format'];
                $contentrecord->id = $itemid;

                /*
                * Update content with the processed HTML.
                */
                $updated = content_datarepository::update($contentrecord);

                if (!$updated) {
                    throw new moodle_exception('dberror', 'error');
                }
            }

            /*
            * ---------------------------------------------------------
            * Handle page image.
            * ---------------------------------------------------------
            */
            if (!empty($formdata->image_filemanager)) {
                $image_options = self::get_image_filemanager_options();

                $filearea = 'content_page_image';
                $draftitemid = $formdata->image_filemanager;

                file_save_draft_area_files(
                    $draftitemid,
                    $context->id,
                    $component,
                    $filearea,
                    $itemid,
                    $image_options
                );

                /*
                * Delete the draft files after saving them.
                */
                $fs = get_file_storage();

                $fs->delete_area_files(
                    \context_user::instance($USER->id)->id,
                    'user',
                    'draft',
                    $draftitemid
                );
            }

            if ($contentrecord->contenttype === 'block') {

                $ctabuttons = [];
                $cta_id = 0;
                if (!empty($formdata->cta_label)) {
                    foreach ($formdata->cta_label as $i => $label) {
                        $label = trim($label);
                        $url   = trim($formdata->cta_url[$i] ?? '');

                        // Skip fully blank rows (common when "add more" leaves an empty spare row).
                        if ($label === '' && $url === '') {
                            continue;
                        }

                        $ctabuttons[] = (object) [
                            'id'    => $cta_id++,
                            'label' => $label,
                            'url'   => $url,
                            'style' => $formdata->cta_style[$i] ?? 'primary',
                        ];
                    }
                }

                $block_cta_meta_key = 'block_content_cta';
                content_datarepository::set_meta($itemid, $block_cta_meta_key, json_encode($ctabuttons));

                if (property_exists($formdata, 'tag_lists')) {
                    content_datarepository::set_meta(
                        $itemid,
                        content_datarepository::BLOCK_TAG_LISTS_META_KEY,
                        trim($formdata->tag_lists)
                    );
                }

                // -------------------------------------------------------------------------
                // Repeated content items (title, sub title, desc, image).
                // -------------------------------------------------------------------------
                $contentitems = [];
                $item_id = 0;
                if (!empty($formdata->item['title'])) {
                    foreach ($formdata->item['title'] as $i => $title) {
                        $title    = trim($title);
                        $subtitle = trim($formdata->item['subtitle'][$i] ?? '');
                        $desc     = trim($formdata->item['desc'][$i] ?? '');
                        $draftitemid = $formdata->item['image'][$i] ?? 0;

                        $rowid = !empty($formdata->item['id'][$i]) ? (int) $formdata->item['id'][$i] : $item_id;
                        $fileareaitemid = $itemid * 1000 + $rowid;

                        if (!empty($draftitemid)) {
                            file_save_draft_area_files(
                                $draftitemid,
                                $context->id,
                                'local_stablezhelpers',
                                'contentitemimage',
                                $fileareaitemid,
                                ['subdirs' => 0, 'maxfiles' => 1]
                            );
                        }

                        $contentitems[] = (object) [
                            'id'          => $rowid,
                            'title'       => $title,
                            'subtitle'    => $subtitle,
                            'desc'        => $desc,
                            'imageitemid' => $fileareaitemid,
                        ];

                        $item_id++;
                    }
                }

                $block_items_meta_key = 'block_content_items';
                content_datarepository::set_meta($itemid, $block_items_meta_key, json_encode($contentitems));
            }


            $transaction->allow_commit();

            /*
            * ---------------------------------------------------------
            * Success notification.
            * ---------------------------------------------------------
            */
            if ($id) {
                \core\notification::success(
                    get_string('changessaved', 'local_stablezhelpers')
                );
            } else {
                \core\notification::success(
                    get_string('contentcreated', 'local_stablezhelpers')
                );
            }

            return $result;
        } catch (\Exception $e) {
            $transaction->rollback($e);
            \core\notification::error($e->getMessage());
            return false;
        }
    }

    /**
     * Handle delete action for content.
     *
     * Validates sesskey and capability, then deletes the content,
     * associated files, and metadata.
     *
     * @param int $id Content ID to delete.
     * @return void
     *
     * @throws \moodle_exception If content is not found or access is denied.
     */
    public static function delete(int $id): void {
        // Security checks.
        require_sesskey();
        $context = \context_system::instance();
        require_capability('local/stablezhelpers:managecontent', $context);

        //   Validate content exists.
        $content = content_datarepository::get_by_id($id);
        if (!$content) {
            throw new moodle_exception('contentnotfound', 'local_stablezhelpers');
        }

        //    Delete content, files, and metadata.
        content_datarepository::delete_with_meta($id);

        // -------------------------------------------------------------------------
        // Success notification.
        // -------------------------------------------------------------------------

        \core\notification::success(get_string('contentdeleted', 'local_stablezhelpers'));
        redirect(new \moodle_url('/local/stablezhelpers/content/index.php'));
    }

    /**
     * Generate and render content table for listing page.
     *
     * Displays a paginated table of content items with filtering, sorting,
     * and action menu (edit, delete, view) support.
     *
     * @param moodle_url $currentpageurl Current page URL for pagination and sorting
     * @return string Rendered HTML table output
     *
     * @global \moodle_page $PAGE
     * @global \moodle_database $DB
     */
    public static function get_content_table($currentpageurl): string {
        global $PAGE;

        $corerenderer = $PAGE->get_renderer('core');
        $PAGE->requires->js_call_amd('local_stablezhelpers/conformdelete', 'init');

        // Get URL parameters.
        $pagenumber = optional_param('spage', 0, PARAM_INT);
        $status = optional_param('status', 'all', PARAM_ALPHA);
        $search = optional_param('search', '', PARAM_TEXT);
        $contenttype = optional_param('type', 'page', PARAM_TEXT);
        $sortby = optional_param('sortby', 'timemodified', PARAM_TEXT);
        $sortdir = optional_param('sortdir', SORT_DESC, PARAM_TEXT);
        $sortdir = ($sortdir == SORT_ASC) ? 'ASC' : 'DESC';

        // Build filter conditions.
        $filterconditions = [
            'status' => $status,
            'search' => $search,
            'contenttype' => $contenttype,
        ];
        $sort = $sortby . ' ' . $sortdir;
        $perpage = 5;

        // Get contents with pagination.
        $result = content_datarepository::get_all($filterconditions, $sort, $pagenumber, $perpage);
        $contents = $result['data'];
        $total = $result['meta']['totalrecords'];
        $datafrom = $result['meta']['datafrom'];

        // Table information setup.
        $tableid = 'stablezhelpers-content-table';
        $tableattributes = [
            'id' => $tableid,
            'class' => 'generaltable generalbox',
        ];
        $columnsheaders = [
            'sn' => get_string('sn', 'local_stablezhelpers'),
            'title' => get_string('title', 'local_stablezhelpers'),
            'status' => get_string('status'),
            'userid' => get_string('author', 'local_stablezhelpers'),
            'timemodified' => get_string('modified'),
            'action' => get_string('action'),
        ];
        $colsorting = ['title', 'timemodified'];

        // Initialize table.
        $table = new stablezhelpers_flexible_table(
            $tableid,
            $currentpageurl,
            $pagenumber,
            $perpage,
            $total
        );
        $table->define_tableattributes($tableattributes);
        $table->define_columnsheaders($columnsheaders, $colsorting);
        $table->define_reseturl($currentpageurl);

        // Setup table and start output buffering.
        $table->setup();
        ob_start();

        foreach ($contents as $content) {
            // Get author name.
            $authorname = fullname(usermeta_datarepository::get_user_by_id($content->userid));

            // Action menu setup.
            $actionmenu = new action_menu();
            $actionmenu->set_kebab_trigger('Action', $corerenderer);
            $actionmenu->set_additional_classes('fields-actions');

            // Edit action.
            $actionmenu->add(new \action_menu_link(
                self::get_action_page_url($content->id, $contenttype, 'edit'),
                new pix_icon('t/edit', get_string('edit')),
                get_string('edit'),
                false,
                ['data-id' => $content->id]
            ));

            // Delete action.
            $actionmenu->add(new \action_menu_link(
                self::get_action_page_url($content->id, $contenttype, 'delete'),
                new pix_icon('t/delete', get_string('delete')),
                get_string('delete'),
                false,
                [
                    'class' => 'text-danger stablezhelpers-delete-action',
                    'data-id' => $content->id,
                    'data-title' => format_string($content->title),
                    'data-heading' => get_string('confirm'),
                    'apply-confirm' => true,
                ]
            ));

            // View action.
            $actionmenu->add(new \action_menu_link(
                self::get_view_page_url($content->id),
                new pix_icon('t/hide', get_string('view')),
                get_string('view'),
                false,
                ['data-id' => $content->id]
            ));

            // Render action menu.
            $actions = $corerenderer->render($actionmenu);

            // Build table row.
            $row = [
                $datafrom++,
                html_writer::link(
                    self::get_view_page_url($content->id),
                    format_string($content->shortname) . " | " . format_string($content->title)
                ),
                ($content->status == 1) ? get_string('published', 'local_stablezhelpers') : get_string('draft', 'local_stablezhelpers'),
                $authorname,
                userdate($content->timemodified),
                $actions,
            ];

            $table->add_data($row);
        }

        $table->finish_output();
        $output = ob_get_contents();
        ob_end_clean();

        return $output;
    }
}
