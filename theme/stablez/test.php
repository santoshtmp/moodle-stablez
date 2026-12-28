<?php

use local_customcleanurl\handler\customcleanurl_handler;

require_once(dirname(__FILE__) . '/../../config.php');
global $CFG, $DB, $PAGE;
$PAGE->set_url(new \moodle_url('/theme/stablez/test.php'));
$context = context_system::instance(); // System-level context.
$PAGE->set_context($context);

$userid = 0;

$courseid = 2;


// Step 1: Prepare data.
$mformdata = new stdClass();
$mformdata->default_url = '/course/view.php?id=123456';
$mformdata->custom_url = '/course-123456';
$mformdata->type = 'defineurl';
// $mformdata->action = 'edit';
// $mformdata->id = 0; //'0'; // 0 for new , 1234 id for existing data.

// Step 2: Validate and save.
$result = customcleanurl_handler::validate_and_save_custom_url(
    $mformdata,
    new moodle_url('/admin'),
    'defineurl'
);

// Step 3: Debug the result structure.
echo '<pre>';
print_r($result);
echo '</pre>';

die;