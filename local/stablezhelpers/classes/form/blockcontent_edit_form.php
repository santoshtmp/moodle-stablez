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
 * Form for editing content in stablezhelpers plugin.
 *
 * @package    local_stablezhelpers
 * @copyright  2026 https://santoshmagar.com.np/
 * @author     santoshmagar.com.np
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_stablezhelpers\form;

use local_stablezhelpers\content\page_manager;
use local_stablezhelpers\datarepository\content_datarepository;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/formslib.php');

/**
 * Form class for editing content.
 *
 * Handles the general content fields (title, shortname, editor, image,
 * status) plus a repeatable set of CTA (call-to-action) button fields
 * and a repeatable set of content item fields (title, subtitle, desc, image).
 */
class blockcontent_edit_form extends \moodleform {
    /**
     * Form definition.
     */
    protected function definition() {
        global $CFG;

        $mform = $this->_form;

        $contentdata = $this->_customdata['content'] ?? null;
        $returnurl = $this->_customdata['returnurl'] ?? '';

        $formheader = $contentdata ? 'editcontent' : 'addcontent';

        $context = \context_system::instance();
        $contentid = $contentdata->id ?? 0;
        if ($contentdata) {
            $contentdata->ctabuttons = $this->get_cta_buttons_data($contentid);
            $contentdata->items = $this->get_content_items_data($contentid);
        }

        $conditions = self::field_instance_condition();
        // -------------------------------------------------------------------------
        // General section.
        // -------------------------------------------------------------------------

        $mform->addElement('header', 'generalsettings', get_string($formheader, 'local_stablezhelpers') . ' : Block');

        // Short name.
        $mform->addElement('text', 'shortname', get_string('shortname', 'local_stablezhelpers'), ['size' => '60']);
        $mform->setType('shortname', PARAM_TEXT);
        $mform->addRule('shortname', null, 'required', null, 'client');
        $mform->addHelpButton('shortname', 'shortname', 'local_stablezhelpers');

        // Title.
        $mform->addElement('text', 'title', get_string('title', 'local_stablezhelpers'), ['size' => '60']);
        $mform->setType('title', PARAM_TEXT);
        $mform->addRule('title', null, 'required', null, 'client');
        $mform->addRule('title', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');
        $mform->addHelpButton('title', 'title', 'local_stablezhelpers');

        // Sub Title.
        $subtitle = $conditions[$contentid]['subtitle'] ?? true;
        if ($subtitle) {
            $mform->addElement('text', 'subtitle', 'Sub title', ['size' => '60']);
            $mform->setType('subtitle', PARAM_TEXT);
        }
        // // Content type selector.
        // $contenttypes = $this->get_content_types();
        // $mform->addElement('select', 'contenttype', get_string('contenttype', 'local_stablezhelpers'), $contenttypes);
        // $mform->setDefault('contenttype', 'page');

        $content = $conditions[$contentid]['content'] ?? true;
        if ($content) {
            // Content editor.
            $editoroptions = [
                'maxfiles' => EDITOR_UNLIMITED_FILES,
                'maxbytes' => $CFG->maxbytes,
                'trusttext' => true,
                'context' => $context,
                'subdirs' => false,
            ];

            $attr = 'cols="20" class="custom-pages-textarea" rows="15"';

            $mform->addElement('editor', 'content', get_string('content', 'local_stablezhelpers'), $attr, $editoroptions);
            $mform->setType('content', PARAM_RAW);
            // $mform->addRule('content', null, 'required', null, 'client');
            $mform->addHelpButton('content', 'content', 'local_stablezhelpers');
        }

        // -------------------------------------------------------------------------
        // Feature image.
        // -------------------------------------------------------------------------
        $imagecondition = $conditions[$contentid]['image_filemanager'] ?? true;
        if ($imagecondition) {
            $imageoptions = page_manager::get_image_filemanager_options();

            $mform->addElement(
                'filemanager',
                'image_filemanager',
                get_string('image', 'local_stablezhelpers'),
                null,
                $imageoptions
            );

            $mform->addHelpButton(
                'image_filemanager',
                'image_filemanager',
                'local_stablezhelpers'
            );
        }

        // Add tag list fields.
        $tag_lists = $conditions[$contentid]['tag_lists'] ?? false;
        if ($tag_lists) {
            $contentdata->tag_lists = content_datarepository::get_meta_value(
                $contentid,
                content_datarepository::BLOCK_TAG_LISTS_META_KEY
            );
            $mform->addElement(
                'textarea',
                'tag_lists',
                get_string('tag_lists', 'local_stablezhelpers'),
                ['rows' => 5, 'cols' => 60]
            );
            $mform->setType('tag_lists', PARAM_TEXT);
            $mform->addHelpButton('tag_lists', 'tag_lists', 'local_stablezhelpers');
        }

        // -------------------------------------------------------------------------
        // Status.
        // -------------------------------------------------------------------------

        $mform->addElement(
            'checkbox',
            'status',
            get_string('status', 'local_stablezhelpers'),
            get_string('publish', 'local_stablezhelpers')
        );

        $mform->setType('status', PARAM_INT);
        $mform->setDefault('status', 1);

        $mform->addHelpButton(
            'status',
            'status',
            'local_stablezhelpers'
        );

        // Add CTA fields.
        $cta_btns = $conditions[$contentid]['cta_btns'] ?? true;
        if ($cta_btns) {
            $this->field_cta_btns($contentdata);
        }

        // Repeated content items (title, sub title, desc, image).
        $repeated_content = $conditions[$contentid]['repeated_content'] ?? true;
        if ($repeated_content) {
            $repeated_content_condition = $conditions[$contentid]['repeated_content_condition'] ?? [];
            $this->field_repeated_content($contentdata, $repeated_content_condition);
        }
        // -------------------------------------------------------------------------
        // Hidden fields.
        // -------------------------------------------------------------------------

        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);
        $mform->setDefault('id', 0);

        $mform->addElement('hidden', 'parentid');
        $mform->setType('parentid', PARAM_INT);
        $mform->setDefault('parentid', 0);

        $mform->addElement('hidden', 'type');
        $mform->setType('type', PARAM_TEXT);
        $mform->setDefault(
            'type',
            'block'
        );

        $mform->addElement('hidden', 'returnurl');
        $mform->setType('returnurl', PARAM_URL);
        $mform->setDefault('returnurl', $returnurl);

        // -------------------------------------------------------------------------
        // Buttons.
        // -------------------------------------------------------------------------

        $this->add_action_buttons();

        // -------------------------------------------------------------------------
        // Set defaults when editing.
        // -------------------------------------------------------------------------

        if ($contentdata) {
            $this->set_data(
                $this->prepare_data_for_form($contentdata)
            );
        }
    }

    /**
     * Add the repeatable CTA (call-to-action) button fields to the form.
     *
     * Renders one editable row per existing CTA button (or a single blank
     * row for new content), each with a label, URL, style, hidden id, a
     * visual separator above it, and a per-row delete button. Uses Moodle's
     * repeat_elements() helper, which:
     * - clones the given element definitions N times based on $repeatno.
     * - automatically wires the "add more" button (no-submit, re-renders
     *   the form with extra rows via JS without a real page submit).
     * - automatically wires the trailing delete-button name as a per-row
     *   remove trigger (also a no-submit action) when supplied.
     *
     * The row count ($repeatno) MUST reflect the actual number of CTAs
     * already saved against this content record when editing, otherwise
     * set_data() in definition() will have no matching rows to populate
     * for the extra CTAs and they will not appear in the form.
     *
     * @param object|null $contentdata Existing content record being edited,
     *                                  or null when adding new content.
     */
    private function field_cta_btns($contentdata = null) {
        $mform = $this->_form;

        // -------------------------------------------------------------------------
        // CTA buttons (repeated).
        // -------------------------------------------------------------------------

        $mform->addElement('header', 'ctabuttonsheader', get_string('ctabuttons', 'local_stablezhelpers'));
        $mform->setExpanded('ctabuttonsheader', true);

        // Visual separation between CTA rows. The :first-of-type rule hides
        // the divider above the very first row so the section doesn't open
        // with a stray line right under the header.
        $mform->addElement('html', '
            <style>
                .cta-repeat-separator {
                    margin: 1.5rem 0;
                    border: none;
                    border-top: 1px solid #dcdcdc;
                }
                .cta-repeat-separator:first-of-type {
                    display: none;
                }
            </style>
        ');

        $ctarepeatarray = [];

        $ctarepeatarray[] = $mform->createElement('html', '<hr class="cta-repeat-separator">');

        $ctarepeatarray[] = $mform->createElement(
            'text',
            'cta_label',
            get_string('ctalabel', 'local_stablezhelpers'),
            ['size' => 30]
        );
        $ctarepeatarray[] = $mform->createElement(
            'text',
            'cta_url',
            get_string('ctaurl', 'local_stablezhelpers'),
            ['size' => 40]
        );
        $ctarepeatarray[] = $mform->createElement('select', 'cta_style', get_string('ctastyle', 'local_stablezhelpers'), [
            'primary'   => 'Primary CTA',
            'secondary' => 'Secondary CTA',
            'link'      => 'Link CTA',
        ]);
        $ctarepeatarray[] = $mform->createElement('hidden', 'cta_id', 0);

        // Per-row delete button. Passing its name as the trailing argument
        // to repeat_elements() below registers it as the row-delete trigger;
        // Moodle handles the removal + re-render internally, no extra code
        // needed in validation() or the save handler.
        $ctarepeatarray[] = $mform->createElement(
            'submit',
            'cta_delete',
            get_string('deletecta', 'local_stablezhelpers')
        );

        $ctarepeatoptions = [
            'cta_label' => [
                'type' => PARAM_TEXT,
            ],
            'cta_url' => [
                'type' => PARAM_URL,
            ],
            'cta_style' => [
                'type' => PARAM_ALPHA,
            ],
            'cta_id' => [
                'type' => PARAM_INT,
            ],
            'cta_delete' => [
                'type' => PARAM_RAW,
            ],
        ];

        $ctacount = !empty($contentdata->ctabuttons) ? count($contentdata->ctabuttons) : 0;
        $repeatno = $ctacount > 0 ? $ctacount : 0;

        $this->repeat_elements(
            $ctarepeatarray,
            $repeatno,
            $ctarepeatoptions,
            'cta_repeats',      // Hidden field storing the current repeat count.
            'cta_add_fields',   // Name of the "add more" no-submit button.
            1,                  // How many extra rows to add per click.
            get_string('addmorectabuttons', 'local_stablezhelpers'),
            true,               // Button appears inside the fieldset/table.
            'cta_delete'        // Per-row delete button name.
        );
    }

    /**
     * Add the repeatable content item fields (title, sub title, desc, image)
     * to the form.
     *
     * Mirrors field_cta_btns() above, but uses bracket-notation element
     * names (item[title], item[subtitle], etc.). Moodle's repeat_elements()
     * appends the row index as an additional array dimension after the
     * element name structure, so item[title] becomes item[title][0],
     * item[title][1], ... on submission — i.e. the submitted data is
     * FIELD-MAJOR ($formdata->item['title'][$i]), not row-major
     * ($formdata->item[$i]['title']).
     *
     * The row count ($repeatno) MUST reflect the actual number of items
     * already saved against this content record when editing, otherwise
     * set_data() in definition() will have no matching rows to populate
     * for the extra items and they will not appear in the form.
     *
     * @param object|null $contentdata Existing content record being edited,
     *                                  or null when adding new content.
     */
    private function field_repeated_content($contentdata = null, $repeated_content_condition = []) {
        $mform = $this->_form;

        // -------------------------------------------------------------------------
        // Repeated content items (title, sub title, description, image).
        // -------------------------------------------------------------------------

        $mform->addElement('header', 'repeatedcontentheader', get_string('repeatedcontent', 'local_stablezhelpers'));
        $mform->setExpanded('repeatedcontentheader', true);

        // Visual separation between repeated rows. The :first-of-type rule
        // hides the divider above the very first row so the section
        // doesn't open with a stray line right under the header.
        $mform->addElement('html', '
            <style>
                .content-repeat-separator {
                    margin: 1.5rem 0;
                    border: none;
                    border-top: 1px solid #dcdcdc;
                }
                .content-repeat-separator:first-of-type {
                    display: none;
                }
            </style>
        ');

        $contentrepeatarray = [];

        $contentrepeatarray[] = $mform->createElement('html', '<hr class="content-repeat-separator">');

        $contentrepeatarray[] = $mform->createElement(
            'text',
            'item[title]',
            get_string('itemtitle', 'local_stablezhelpers'),
            ['size' => 40]
        );

        $subtitle = $repeated_content_condition['subtitle'] ?? true;
        if ($subtitle) {
            $contentrepeatarray[] = $mform->createElement(
                'text',
                'item[subtitle]',
                get_string('itemsubtitle', 'local_stablezhelpers'),
                ['size' => 40]
            );
        }

        $desc = $repeated_content_condition['desc'] ?? true;
        if ($desc) {
            $contentrepeatarray[] = $mform->createElement(
                'textarea',
                'item[desc]',
                get_string('itemdesc', 'local_stablezhelpers'),
                ['rows' => 4, 'cols' => 50]
            );
        }

        $image = $repeated_content_condition['image'] ?? true;
        if ($image) {
            $contentrepeatarray[] = $mform->createElement(
                'filemanager',
                'item[image]',
                get_string('itemimage', 'local_stablezhelpers'),
                null,
                [
                    'subdirs' => 0,
                    'maxfiles' => 1,
                    'accepted_types' => ['image'],
                ]
            );
        }

        $contentrepeatarray[] = $mform->createElement('hidden', 'item[id]', 0);

        // Per-row delete button. Its name must match the trailing argument
        // passed to repeat_elements() below EXACTLY, since Moodle matches
        // it against submitted button names internally to detect which
        // row's delete was clicked.
        $contentrepeatarray[] = $mform->createElement(
            'submit',
            'item[delete]',
            get_string('deleteitem', 'local_stablezhelpers')
        );

        $contentrepeatoptions = [
            'item[title]' => [
                'type' => PARAM_TEXT,
            ],
            'item[subtitle]' => [
                'type' => PARAM_TEXT,
            ],
            'item[desc]' => [
                'type' => PARAM_RAW,
            ],
            'item[image]' => [
                'type' => PARAM_INT,
            ],
            'item[id]' => [
                'type' => PARAM_INT,
            ],
            'item[delete]' => [
                'type' => PARAM_RAW,
            ],
        ];

        $itemcount = !empty($contentdata->items) ? count($contentdata->items) : 0;
        $repeatno = $itemcount > 0 ? $itemcount : 0;

        $this->repeat_elements(
            $contentrepeatarray,
            $repeatno,
            $contentrepeatoptions,
            'item_repeats',      // Hidden field storing the current repeat count.
            'item_add_fields',   // Name of the "add more" no-submit button.
            1,                   // How many extra rows to add per click.
            get_string('addmoreitems', 'local_stablezhelpers'),
            true,                // Button appears inside the fieldset/table.
            'item[delete]'       // Per-row delete button name — must match the element name exactly.
        );
    }

    /**
     * Fetch and decode the saved CTA buttons for a content record.
     *
     * Single source of truth for reading CTA data, used both to size the
     * repeat_elements() block in field_cta_btns() and to populate form
     * values in prepare_data_for_form(), so the two never fall out of sync.
     *
     * @param int $contentid Content record id. 0 for new/unsaved content.
     * @return array<int, object> List of CTA objects, each with
     *                            id, label, url and style properties.
     *                            Empty array when there is no saved data.
     */
    private function get_cta_buttons_data(int $contentid): array {
        if (empty($contentid)) {
            return [];
        }

        $raw = content_datarepository::get_meta_value($contentid, content_datarepository::CTA_META_KEY);

        if (empty($raw)) {
            return [];
        }

        $decoded = json_decode($raw);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Fetch and decode the saved repeated content items for a content record.
     *
     * Single source of truth for reading content-item data, used both to
     * size the repeat_elements() block in field_repeated_content() and to
     * populate form values in prepare_data_for_form(), so the two never
     * fall out of sync.
     *
     * @param int $contentid Content record id. 0 for new/unsaved content.
     * @return array<int, object> List of item objects, each with
     *                            id, title, subtitle, desc and imageitemid
     *                            properties. Empty array when there is no
     *                            saved data.
     */
    private function get_content_items_data(int $contentid): array {
        if (empty($contentid)) {
            return [];
        }

        $raw = content_datarepository::get_meta_value($contentid, content_datarepository::BLOCK_REPEATED_ITEM_META_KEY);

        if (empty($raw)) {
            return [];
        }

        $decoded = json_decode($raw);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Prepare content data for form.
     *
     * @param object $contentdata Content record.
     * @return array
     */
    private function prepare_data_for_form($contentdata) {
        global $CFG;

        $context = \context_system::instance();

        $data = clone $contentdata;

        // ---------------------------------------------------------------------
        // Content editor.
        // ---------------------------------------------------------------------

        $editoroptions = [
            'maxfiles' => EDITOR_UNLIMITED_FILES,
            'maxbytes' => $CFG->maxbytes,
            'trusttext' => true,
            'noclean' => true,
            'context' => $context,
            'subdirs' => true,
        ];

        /*
         * IMPORTANT:
         *
         * This prepares the existing permanent files:
         *
         * local_stablezhelpers/content/<contentid>/
         *
         * into the user's draft area.
         *
         * It also prepares the editor data correctly.
         */
        $data = file_prepare_standard_editor(
            $data,
            'content',
            $editoroptions,
            $context,
            'local_stablezhelpers',
            'content',
            $contentdata->id
        );

        $data->content = $data->content_editor;

        // ---------------------------------------------------------------------
        // Feature image.
        // ---------------------------------------------------------------------

        if (!empty($contentdata->image)) {
            $draftitemid = file_get_submitted_draft_itemid(
                'image_filemanager'
            );

            $imageoptions = page_manager::get_image_filemanager_options();

            file_prepare_draft_area(
                $draftitemid,
                $context->id,
                'local_stablezhelpers',
                'content_page_image',
                $contentdata->id,
                $imageoptions
            );

            $data->image_filemanager = $draftitemid;
        }

        // ---------------------------------------------------------------------
        // CTA buttons.
        //
        // ---------------------------------------------------------------------

        if (!empty($data->ctabuttons)) {
            $ctabuttons = $data->ctabuttons;
            if (!empty($ctabuttons)) {
                $data->cta_label = [];
                $data->cta_url = [];
                $data->cta_style = [];
                $data->cta_id = [];

                foreach (array_values($ctabuttons) as $i => $cta) {
                    $data->cta_label[$i] = $cta->label ?? '';
                    $data->cta_url[$i]   = $cta->url ?? '';
                    $data->cta_style[$i] = $cta->style ?? 'primary';
                    $data->cta_id[$i]    = $cta->id ?? 0;
                }
            }
        }

        // ---------------------------------------------------------------------
        // Repeated content items (title, sub title, desc, image).
        //
        // Field-major structure to match how repeat_elements() submits
        // bracket-notation element names: item[title][$i], item[image][$i], etc.
        // ---------------------------------------------------------------------

        if (!empty($data->items)) {
            $items = $data->items;

            $data->item = [
                'id'       => [],
                'title'    => [],
                'subtitle' => [],
                'desc'     => [],
                'image'    => [],
            ];

            foreach (array_values($items) as $i => $item) {
                $data->item['id'][$i]       = $item->id ?? 0;
                $data->item['title'][$i]    = $item->title ?? '';
                $data->item['subtitle'][$i] = $item->subtitle ?? '';
                $data->item['desc'][$i]     = $item->desc ?? '';

                // filemanager needs a fresh draft itemid per row, seeded
                // from whatever was already saved under this row's
                // permanent file area (imageitemid).
                $draftitemid = file_get_submitted_draft_itemid('item[image][' . $i . ']');

                file_prepare_draft_area(
                    $draftitemid,
                    $context->id,
                    'local_stablezhelpers',
                    'contentitemimage',
                    $item->imageitemid ?? null,
                    ['subdirs' => 0, 'maxfiles' => 1]
                );

                $data->item['image'][$i] = $draftitemid;
            }
        }

        return (array) $data;
    }

    /**
     * Validation.
     *
     * @param array $data Submitted data.
     * @param array $files Submitted files.
     * @return array
     */
    public function validation($data, $files) {
        global $DB;

        $errors = parent::validation($data, $files);

        if (empty(trim($data['title']))) {
            $errors['title'] = get_string('required');
        }

        // if (empty($data['content']['text'])) {
        //     $errors['content'] = get_string('required');
        // }

        if (!empty($data['shortname'])) {
            $datashortname = trim($data['shortname']);
            $contenttype = trim($data['type']);

            $existing = $DB->get_record(
                'local_stablezhelpers_content',
                ['shortname' => $datashortname, 'contenttype' => $contenttype]
            );

            if ($existing && (!$data['id'] || $existing->id != $data['id'])) {
                $errors['shortname'] =
                    'Short name "' .
                    $datashortname .
                    '" already exists.';
            }
        }

        return $errors;
    }

    /**
     * 
     */
    public static function field_instance_condition() {
        return [
            10 => [
                'subtitle' => false,
                'content' => false,
                'image_filemanager' => false,
                'cta_btns' => false,
                'repeated_content_condition' => [
                    'subtitle' => false,
                    'desc' => false,
                    'image' => false,
                ]
            ],
            9 => [
                'image_filemanager' => false,
                'repeated_content' => false,
            ],
            8 => [
                'cta_btns' => false,
                'tag_lists' => true,
            ],
            7 => [
                'image_filemanager' => false,
                'cta_btns' => false,
            ],
            6 => [
                'content' => false,
                'image_filemanager' => false,
                'cta_btns' => false,
            ],
            5 => [
                'image_filemanager' => false,
                'cta_btns' => false,
            ],
            4 => [
                'content' => false,
                'repeated_content' => false,
            ]

        ];
    }
}
