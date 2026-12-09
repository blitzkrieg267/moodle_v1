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
 * Strings for component 'local_kreck'.
 *
 * @package   local_kreck
 * @copyright 2026 KRECK MicroLearn
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'KRECK MicroLearn data';

// Capabilities.
$string['kreck:view'] = 'View KRECK learner data (attendance, fees, streaks, topics)';
$string['kreck:manage'] = 'Create and update KRECK learner data';
$string['kreck:viewinstitution'] = 'View whole-school KRECK analytics';

// Settings.
$string['enabled'] = 'Enable KRECK data';
$string['enabled_desc'] = 'Turn the KRECK MicroLearn data backbone on or off site-wide.';
$string['defaultcurrency'] = 'Default currency';
$string['defaultcurrency_desc'] = 'ISO currency code used for fee balances when a learner record does not specify one (e.g. BWP, ZAR).';
$string['attendancewindow'] = 'Attendance window (days)';
$string['attendancewindow_desc'] = 'How many recent days the learner attendance rate is calculated over.';
$string['feegatesapp'] = 'Let fee status gate app access';
$string['feegatesapp_desc'] = 'If enabled, a school may restrict learning-app access based on fee status. Off by default; this is a school-level policy decision.';

// Fee status labels (shared by the seed form).
$string['feestatus_current'] = 'Up to date';
$string['feestatus_overdue'] = 'Overdue';
$string['feestatus_paid'] = 'Paid';
$string['feestatus_failed'] = 'Payment failed';

// Seed tool.
$string['seedpage'] = 'Seed KRECK sample data';
$string['seed_intro'] = 'Put sample attendance, fee, streak and topic data onto a learner so the KRECK dashboards and blocks populate without the live SMS feed. This is a testing tool.';
$string['seed_identity'] = 'Learner';
$string['seed_username'] = 'Username';
$string['seed_username_help'] = 'The username of the LMS user to put sample KRECK data on. Use your own admin username to see the cards populate on your dashboard.';
$string['seed_studentid'] = 'Student ID (optional)';
$string['seed_classname'] = 'Class (optional)';
$string['seed_engagement'] = 'Streak';
$string['seed_streakcurrent'] = 'Current streak (days)';
$string['seed_streaklongest'] = 'Longest streak (days)';
$string['seed_attendance'] = 'Attendance';
$string['seed_attendancetotal'] = 'Session days to generate';
$string['seed_attendancepresent'] = 'Of those, days present';
$string['seed_fees'] = 'Fees';
$string['seed_feebalance'] = 'Balance (major units, e.g. 450.00)';
$string['seed_feecurrency'] = 'Currency code';
$string['seed_feestatus'] = 'Fee status';
$string['seed_topic'] = 'Focus topic';
$string['seed_topicname'] = 'Topic name';
$string['seed_topicattempts'] = 'Attempts';
$string['seed_topicwrong'] = 'Wrong answers';
$string['seed_submit'] = 'Seed data';
$string['seed_done'] = 'Sample KRECK data saved for {$a}.';
$string['seed_nouser'] = 'No active user has that username.';
$string['seed_presenttoohigh'] = 'Days present cannot exceed the number of session days.';
$string['seed_wrongtoohigh'] = 'Wrong answers cannot exceed attempts.';

// Starter password + landing page settings.
$string['defaultpassword'] = 'Starter password for provisioned users';
$string['defaultpassword_desc'] = 'When set, every user the onboarding engine creates is given this password so they can log in. Leave blank to create accounts without a password (they cannot log in until one is set). A manifest\'s own "defaultpassword" overrides this.';
$string['forcepasswordchange'] = 'Force password change at first login';
$string['forcepasswordchange_desc'] = 'If enabled, provisioned users must choose their own password the first time they log in with the starter password.';
$string['landingenabled'] = 'Public landing page';
$string['landingenabled_desc'] = 'Send anonymous visitors from the site front page to a friendly public page showing the institution, its categories and the courses offered. Logged-in users are unaffected. Turn off to restore the LMS default front page.';
$string['loginstyleenabled'] = 'KRECK branded sign-in page';
$string['loginstyleenabled_desc'] = 'Restyle the LMS login page to match the KRECK welcome page — a glass sign-in panel on the KRECK gradient, with the KRECK wordmark in place of the stock "Welcome to Moodle" screen. Turn off to restore the default login page.';
$string['login_tagline'] = 'One record. Every learner. Lifelong.';
$string['login_hero'] = 'Attendance, fees, grades and lessons — one shared record for every learner, from the school office to the classroom to the parent at home.';
$string['landingintro'] = 'Landing page intro text';
$string['landingintro_desc'] = 'Optional short paragraph shown on the public landing page. Leave blank to use the site summary.';
$string['landing_aw_placeholder'] = 'Ask KRECK anything…';
$string['landing_eyebrow'] = 'Welcome to';
$string['landing_defaultintro'] = 'Explore the courses offered here. Log in to start learning.';
$string['landing_dashboard'] = 'Go to my dashboard';
$string['landing_dashboard_eyebrow'] = 'Welcome back';
$string['landing_dashboard_title'] = 'Your learning timetable';
$string['landing_dashboard_intro'] = 'See what is coming up across your enrolled courses, including classes, deadlines and LMS activities.';
$string['landing_calendar_eyebrow'] = 'Your schedule';
$string['landing_calendar_title'] = 'Monthly timetable';
$string['landing_calendar_label'] = 'Monthly LMS calendar';
$string['landing_calendar_school_eyebrow'] = 'School schedule';
$string['landing_calendar_school_title'] = 'School-wide timetable';
$string['landing_calendar_school_label'] = 'Calendar of events across all visible courses';
$string['landing_calendar_school_open'] = 'Open school-wide calendar';
$string['landing_school_dashboard_title'] = 'School-wide schedule';
$string['landing_school_dashboard_intro'] = 'See classes, deadlines and activities across all visible courses.';
$string['landing_school_upcoming_label'] = 'Upcoming events across all visible courses';
$string['landing_calendar_open'] = 'Open full calendar';
$string['landing_upcoming_label'] = 'Upcoming classes, deadlines and activities';
$string['landing_browse'] = 'Explore courses';
$string['landing_searchph'] = 'Search courses by name, code, category, or content…';
$string['landing_noresults'] = 'No courses match that search. Try another name, code, or subject.';
$string['landing_my_courses_eyebrow'] = 'Your learning';
$string['landing_my_courses_title'] = 'Your courses';
$string['landing_my_courses_sub'] = 'Continue with courses you are enrolled in. Course cards show their activities, lessons, discussions and descriptions.';
$string['landing_my_courses_search'] = 'Search your courses by name, code, or content…';
$string['landing_my_courses_empty'] = 'You are not currently enrolled in any courses that are available here.';
$string['landing_feat1_t'] = 'Keep the momentum going';
$string['landing_feat1_d'] = 'Short lessons built for a few minutes at a time, with streaks and instant quiz feedback that keep learners coming back.';
$string['landing_feat1_chip'] = 'Streaks & instant feedback';
$string['landing_feat2_t'] = 'Built for phones, light on data';
$string['landing_feat2_d'] = 'A mobile-first experience tuned for low-bandwidth networks, so every learner can take part wherever they are.';
$string['landing_feat2_chip'] = 'Mobile-first';
$string['landing_feat3_t'] = 'One student, one record';
$string['landing_feat3_d'] = 'Attendance, results and learning follow each learner through a single student ID — the school and the classroom in one place.';
$string['landing_feat3_chip'] = 'One lifelong record';
$string['landing_cta_title'] = 'Ready to start learning?';
$string['landing_cta_sub'] = 'Log in to pick up where you left off, or get in touch with the school.';
$string['landing_cta_contact'] = 'Contact the school';
$string['landing_cookie_title'] = 'This site uses cookies';
$string['landing_cookie_body'] = 'We use essential cookies to keep you signed in and remember your preferences. Choose whether to allow optional cookies.';
$string['landing_cookie_reject'] = 'Reject all';
$string['landing_cookie_accept'] = 'Accept all cookies';
$string['landing_stat_summary'] = 'KRECK course and learner totals';
$string['landing_stat_courses'] = 'Courses';
$string['landing_stat_categories'] = 'Course categories';
$string['landing_stat_activities'] = 'Visible activities';
$string['landing_stat_learners'] = 'Learners';
$string['landing_nocourses'] = 'Courses will appear here once they are published.';

// Landing page glass course wall.
$string['landingcourses'] = 'Show the course wall on the landing page';
$string['landingcourses_desc'] = 'Show the glass course wall. Public visitors see published courses; logged-in learners see only their enrolled courses, with live content stats and descriptions.';
$string['landing_wall_eyebrow'] = 'Your KRECK learning space';
$string['landing_featured_title'] = 'Find your next course';
$string['landing_featured_sub'] = 'Explore every published course. Each card shows its real activities, lessons, discussions, and course description.';
$string['landing_card_course'] = 'Course {$a}';
$string['landing_card_activities'] = 'Activities';
$string['landing_card_lessons'] = 'Lessons';
$string['landing_card_discussions'] = 'Discussions';
$string['landing_card_viewcourse'] = 'View course';
$string['landing_card_readmore'] = 'Read more';
$string['landing_card_readless'] = 'Read less';
$string['landing_card_nodesc'] = 'No description available for this course yet.';
$string['landing_wall_previous'] = 'Previous';
$string['landing_wall_next'] = 'Next';
$string['landing_wall_position'] = 'Course {$a->index} of {$a->total}';
$string['landing_wall_navigation'] = 'Course navigation';

$string['landingcoursesdebug'] = 'Debug the course wall';
$string['landingcoursesdebug_desc'] = 'Log database errors from the course wall query to the server error log, and show a debug notice to site administrators on the landing page.';

$string['changelogtitle'] = 'KRECK MicroLearn — what\'s new';
$string['changelogmarkseen'] = 'Mark as read';

// Onboarding engine.
$string['onboarding'] = 'KRECK onboarding & provisioning';
$string['onb_intro'] = 'Provision a whole institution from a JSON manifest: categories, users and weekly courses pre-populated with a complete set of core activities. Run a dry run first, then provision, and roll back any batch by its id.';
$string['onb_manifest'] = 'Onboarding manifest (JSON)';
$string['onb_manifest_help'] = 'Paste a KRECK onboarding manifest. Download the template below for the expected structure. No media is uploaded; media slots become text placeholders you edit later.';
$string['onb_mode'] = 'Mode';
$string['onb_mode_dryrun'] = 'Dry run (validate only, no changes)';
$string['onb_mode_execute'] = 'Provision (create everything)';
$string['onb_mode_csv'] = 'Build manifest from courses CSV';
$string['onb_mode_workbook'] = 'Build manifest from intake workbook (.xlsx)';
$string['onb_mode_rollback'] = 'Roll back a batch';
$string['onb_intakefile'] = 'Institution intake workbook (.xlsx)';
$string['onb_intakefile_help'] = 'Upload the filled KRECK institution intake workbook. Its Categories, Staff, Cohorts, Students and Courses sheets are read into a manifest, shown and validated below. Only the columns in the sheets are used; anything the system fills by default (course format, activities, logins) is ignored.';
$string['onb_wb_nofile'] = 'Please choose an .xlsx file to upload.';
$string['onb_wb_unreadable'] = 'The uploaded workbook could not be read.';
$string['onb_wb_badfile'] = 'The file is not a valid .xlsx workbook: {$a}';
$string['onb_downloadworkbook'] = 'Download the intake workbook (Excel)';
$string['onb_presets'] = 'Starter templates by exam body';
$string['onb_presets_help'] = 'Download a ready-made manifest of the standard subjects for an exam body, paste it into the manifest box, dry-run it, then provision. Add teachers, cohorts and learners, and adjust the number of weeks, afterwards.';
$string['onb_coursescsv'] = 'Courses CSV';
$string['onb_coursescsv_help'] = 'Paste a CSV with a header row. Recognised columns: fullname, shortname, category_path, numsections, startdate (YYYY-MM-DD), summary, teachers (semicolon-separated emails), cohorts (semicolon-separated idnumbers), format. Each course gets the default weekly blueprint (announcements plus one of every activity per week).';
$string['onb_csv_built'] = 'Manifest built from your CSV and validated below.';
$string['onb_csv_copy'] = 'Copy this JSON into the manifest box, choose Provision, and Run:';
$string['onb_downloadcsv'] = 'Download the courses CSV template';
$string['onb_rollbackbatch'] = 'Batch id to roll back';
$string['onb_submit'] = 'Run';
$string['onb_downloadtemplate'] = 'Download the manifest template (JSON)';
$string['onb_results'] = 'Result';
$string['onb_dryrun_pass'] = '[DRY-RUN PASSED] No blocking errors. {$a} activities would be created.';
$string['onb_dryrun_fail'] = '[DRY-RUN FAILED] Fix the errors below before provisioning.';
$string['onb_provisioned'] = 'Provisioned successfully. Batch id: {$a}. Keep this id to roll back.';
$string['onb_provision_failed'] = 'Provisioning failed and the partial batch was rolled back: {$a}';
$string['onb_rolledback'] = 'Rolled back batch {$a->batch}: {$a->courses} courses, {$a->users} users, {$a->cohorts} cohorts, {$a->categories} categories removed.';
$string['onb_plan_cats'] = 'Categories: {$a->create} to create, {$a->exist} already exist.';
$string['onb_plan_courses'] = 'Courses: {$a} to create.';
$string['onb_plan_users'] = 'Staff users: {$a->create} to create, {$a->exist} already exist.';
$string['onb_plan_cohorts'] = 'Cohorts: {$a->create} to create, {$a->exist} already exist.';
$string['onb_plan_students'] = 'Students to create (explicit + generated): {$a}.';
$string['onb_plan_enrolments'] = 'Enrolments to create: {$a}.';
$string['onb_plan_modules'] = 'Activities to create: {$a}.';
$string['onb_err_enrolfields'] = 'An enrolment row is missing its user or course.';
$string['onb_err_enrolnocourse'] = 'Enrolment target course not found (and not created in this manifest): {$a}';
$string['onb_log_enrolled'] = 'Enrolled {$a->user} in {$a->course}';
$string['onb_log_cohortcreated'] = 'Created cohort: {$a}';
$string['onb_log_studentsgenerated'] = 'Generated {$a->count} students ({$a->prefix}NNN)';
$string['onb_knownbatches'] = 'Provisioned batches (available to roll back)';
$string['onb_nobatches'] = 'No provisioned batches yet.';

// Smart importer.
$string['import_pagename'] = 'KRECK smart import';
$string['import_intro'] = 'Upload any CSV or Excel file — your own layout, your own headers. KRECK guesses which column is which (and sniffs email columns even without a header), you confirm the mapping once, and it validates and creates the records. The mapping is remembered for next time.';
$string['import_type'] = 'What are you importing?';
$string['import_type_courses'] = 'Courses';
$string['import_type_students'] = 'Students / learners';
$string['import_type_staff'] = 'Staff / teachers';
$string['import_type_enrolments'] = 'Enrolments (user into course)';
$string['import_file'] = 'CSV or Excel file (.csv, .xlsx)';
$string['import_upload'] = 'Upload & preview';
$string['import_skip'] = '— Don\'t import —';
$string['import_mapheading'] = 'Map your columns';
$string['import_mapintro'] = 'We guessed how your columns map to KRECK fields. Fix anything wrong, set columns you don\'t need to "Don\'t import", then preview. Fields marked * are required.';
$string['import_rows'] = '{$a} data rows found.';
$string['import_col_header'] = 'Your column';
$string['import_col_field'] = 'Maps to';
$string['import_col_sample'] = 'Sample values';
$string['import_requirednote'] = 'Fields marked * are required. Email columns are detected by their shape even if the header is unusual.';
$string['import_confirm'] = 'Preview & validate';
$string['import_report'] = 'Validation report';
$string['import_saved'] = 'This column layout is remembered — the next file with these headers maps itself.';
$string['import_missingrequired'] = 'These required fields are not mapped yet: {$a}';
$string['import_provision'] = 'Create them now';
$string['import_backtomap'] = 'Back to mapping';
$string['import_nostaged'] = 'That import session expired or was not found. Please upload the file again.';
$string['import_done'] = 'Imported successfully. Batch id: {$a} — roll it back from the onboarding console if needed.';
$string['import_failed'] = 'Import failed and the partial batch was rolled back: {$a}';
$string['import_again'] = 'Import another file';

// Blueprint content.
$string['onb_generaltitle'] = 'General course administration';
$string['onb_weektitle'] = 'Week {$a}';
$string['onb_announcements'] = 'Announcements';
$string['onb_announcements_intro'] = 'Official announcements and notices for this course.';
$string['onb_mod_notes'] = 'Week {$a}: Study guide';
$string['onb_mod_assign'] = 'Week {$a}: Diagnostic task';
$string['onb_mod_quiz'] = 'Week {$a}: Checkpoint quiz';
$string['onb_mod_forum'] = 'Week {$a}: Discussion';
$string['onb_mod_path'] = 'Week {$a}: Self-paced path';

// Engine messages.
$string['onb_badjson'] = 'The manifest is not valid JSON.';
$string['onb_unsupportedmodule'] = 'Unsupported module type: {$a}';
$string['onb_err_nouser'] = 'A user entry is missing a username and email.';
$string['onb_err_duplicateuser'] = 'The manifest contains the same username more than once: {$a}';
$string['onb_err_coursefields'] = 'A course entry is missing its fullname or shortname.';
$string['onb_err_shortname'] = 'Course shortname already exists: {$a}';
$string['onb_err_nobatch'] = 'No stored batch with id: {$a}';
$string['onb_warn_module'] = 'Module type "{$a}" is not natively supported and will be skipped.';
$string['onb_warn_teacher'] = 'Teacher {$a} does not exist and will be created as a stub account.';
$string['onb_log_catcreated'] = 'Created category: {$a}';
$string['onb_log_usercreated'] = 'Created user: {$a}';
$string['onb_log_parentcreated'] = 'Created parent/guardian: {$a}';
$string['onb_log_coursecreated'] = 'Created course: {$a}';
$string['onb_log_calendareventscreated'] = 'Created {$a} course timetable calendar event(s).';
$string['onb_invalidschedule'] = 'The date/time value for {$a} is invalid or incomplete. Use YYYY-MM-DD and 24-hour HH:MM.';
$string['onb_invalidtimezone'] = 'The source timezone "{$a}" is invalid.';
$string['onb_invalidassignmentdates'] = 'Assignment opening, due, and cutoff date-times are not in a valid order.';
$string['onb_invalidassignmentgrade'] = 'An assignment maximum grade must be greater than zero.';
$string['onb_log_done'] = 'Provisioning complete. Batch id: {$a}';

// Privacy.
$string['privacy:metadata:local_kreck_student'] = 'The lifelong KRECK student record linking a user to their student ID, school and class.';
$string['privacy:metadata:local_kreck_student:userid'] = 'The user the record belongs to.';
$string['privacy:metadata:local_kreck_student:studentid'] = 'The KRECK lifelong student ID.';
$string['privacy:metadata:local_kreck_student:schoolid'] = 'The school the learner belongs to.';
$string['privacy:metadata:local_kreck_student:classname'] = 'The learner\'s class.';
$string['privacy:metadata:local_kreck_student:stream'] = 'The learner\'s stream.';
$string['privacy:metadata:local_kreck_student:guardiancontact'] = 'A guardian contact detail for the learner.';

$string['privacy:metadata:local_kreck_attendance'] = 'Daily attendance marks for the learner.';
$string['privacy:metadata:local_kreck_attendance:userid'] = 'The learner the mark belongs to.';
$string['privacy:metadata:local_kreck_attendance:sessiondate'] = 'The day of the session.';
$string['privacy:metadata:local_kreck_attendance:status'] = 'Present, absent, late or excused.';

$string['privacy:metadata:local_kreck_feeaccount'] = 'The learner\'s fee balance and debit-order status.';
$string['privacy:metadata:local_kreck_feeaccount:userid'] = 'The learner the account belongs to.';
$string['privacy:metadata:local_kreck_feeaccount:balancecents'] = 'The outstanding balance.';
$string['privacy:metadata:local_kreck_feeaccount:status'] = 'The account status.';

$string['privacy:metadata:local_kreck_streak'] = 'The learner\'s app-engagement streak.';
$string['privacy:metadata:local_kreck_streak:userid'] = 'The learner the streak belongs to.';
$string['privacy:metadata:local_kreck_streak:current'] = 'The current streak length.';
$string['privacy:metadata:local_kreck_streak:longest'] = 'The longest streak reached.';

$string['privacy:metadata:local_kreck_topicstat'] = 'Per-topic attempt and wrong-answer counts for the learner.';
$string['privacy:metadata:local_kreck_topicstat:userid'] = 'The learner the stats belong to.';
$string['privacy:metadata:local_kreck_topicstat:topic'] = 'The topic.';
$string['privacy:metadata:local_kreck_topicstat:attempts'] = 'Number of attempts.';
$string['privacy:metadata:local_kreck_topicstat:wrong'] = 'Number of wrong answers.';

// KRECK <-> SMS deep-links (Phase D).
$string['gibbonbaseurl'] = 'KRECK SMS base URL';
$string['gibbonbaseurl_desc'] = 'The root URL of your KRECK SMS site, e.g. https://sms.yourschool.edu. Used to turn the stored relative links into working "View in KRECK SMS" links on course and user pages. Leave blank to hide those links.';
$string['gibbonwebhookurl'] = 'SMS webhook receiver URL';
$string['gibbonwebhookurl_desc'] = 'HTTPS URL of the Kreck Bridge webhook receiver. LMS sends signed course, user, activity, and enrolment change notices here and uses the same endpoint for connection checks.';
$string['gibbonwebhooksecret'] = 'SMS webhook signing secret';
$string['gibbonwebhooksecret_desc'] = 'Shared secret used to sign webhook deliveries and connection checks. Set the same secret in Kreck Bridge settings; use a long random value and keep it out of source control.';
$string['syncbusy'] = 'Another SMS manifest is currently being synchronized. Retry shortly.';
$string['syncreceiptinvalid'] = 'The saved synchronization receipt is invalid; contact the site administrator.';
$string['syncmanifestconflict'] = 'The manifest was not applied. Review the listed conflicts in SMS and LMS before retrying.';
$string['syncmanifestvalidated'] = 'The SMS manifest passed preflight. Review its impact before confirming synchronization.';
$string['syncmanifestdone'] = 'SMS manifest imported as batch {$a}.';
$string['syncmanifestwarningcount'] = '{$a} non-blocking warning(s) were present during the import.';
$string['connectiontitle'] = 'KRECK Connection Health';
$string['connectionintro'] = 'Check both server-to-server paths. These signed, read-only checks do not change courses or student data. Status refreshes every 60 seconds while this page is open.';
$string['connectiongibbontomoodle'] = 'SMS → LMS';
$string['connectionmoodletogibbon'] = 'LMS → SMS';
$string['connectiongibbonlastseen'] = 'Last successful SMS heartbeat received by LMS: {$a}';
$string['connectionlastattempt'] = 'Last LMS-to-SMS check: {$a}';
$string['connectionnever'] = 'Not checked yet';
$string['connectionstatuschecking'] = 'Not checked yet. This page checks automatically when JavaScript is available.';
$string['connectionjavascriptrequired'] = 'JavaScript is required to run the connection check. Enable it and reload this page.';
$string['connectionchecknow'] = 'Check connection now';
$string['connectionconnecting'] = 'LMS is sending the signed heartbeat to SMS.';
$string['connectionwaiting'] = 'Waiting for SMS to acknowledge the signed heartbeat.';
$string['connectionelapsed'] = 'Elapsed: {$a}s.';
$string['connectiontimeout'] = 'Timed out after 25 seconds waiting for LMS. Check LMS and SMS server logs; the server request may still be running.';
$string['connectionunexpectedresponse'] = 'LMS returned a non-JSON response. This often indicates a PHP error or expired login.';
$string['connectionnetworkerror'] = 'The connection check could not reach LMS. Check your login and browser network connection.';
$string['connectionbrowserunsupported'] = 'This browser does not support a safe timed connection check. Update the browser and reload.';
$string['connectiondiagnosticssummary'] = 'Full connection diagnostics (secrets redacted)';
$string['connectiondiagnosticserror'] = 'No request details were returned. Check the browser response and LMS logs.';
$string['connectionnotconfigured'] = 'Set the HTTPS SMS webhook receiver URL and shared signing secret in LMS settings.';
$string['connectionhttpsrequired'] = 'The SMS webhook receiver URL must use HTTPS.';
$string['connectionrandomunavailable'] = 'Secure random values are unavailable on this server.';
$string['connectionencodefailed'] = 'Could not encode the heartbeat request.';
$string['connectionok'] = 'Connection successful.';
$string['connectioncurlfailed'] = 'cURL failed before receiving an HTTP response. Error {$a->curlerrno}: {$a->curlmessage}.';
$string['connectionrequestfailed'] = 'Heartbeat request failed. HTTP: {$a->httpstatus}; cURL error: {$a->curlerrno} {$a->curlmessage}; SMS response: {$a->responsemessage}. Check the exact response and the server logs.';
$string['connectiongibbonsecretmissing'] = 'SMS returned HTTP 503: its Shared Webhook Secret setting is missing or blank. On the SMS site reached by this URL, set and save it in Kreck Bridge → Kreck Settings. If that page already says Configured, this URL is reaching a different SMS installation or database.';
$string['connectiongibbonsignatureinvalid'] = 'SMS returned HTTP 401: it has a secret, but rejected the HMAC signature. Verify the SMS and LMS shared webhook secrets match exactly and contain no extra whitespace.';
$string['connectiongibbontimestampinvalid'] = 'SMS returned HTTP 401 because the heartbeat timestamp is invalid or older than five minutes. Check the system clocks on both servers.';
$string['connectiongibbonroute404'] = 'SMS returned HTTP 404: the configured host has no receiver at this path. Set the URL to the SMS Kreck webhook receiver, including any SMS subdirectory.';
$string['connectiongibbonpayloadinvalid'] = 'SMS returned HTTP 400: the receiver rejected the heartbeat payload. Check that the SMS and LMS plugins are updated and review the SMS server log.';
$string['connectioninternalerror'] = 'LMS could not complete the connection check. Check the LMS error log and retry.';
$string['taskdeliverwebhookoutbox'] = 'Deliver LMS change notifications to SMS';
$string['privacy:metadata:local_kreck_sync_receipt'] = 'Idempotency receipts for SMS institution manifest synchronization.';
$string['privacy:metadata:local_kreck_sync_receipt:requestid'] = 'Stable identifier for a manifest synchronization request.';
$string['privacy:metadata:local_kreck_sync_receipt:digest'] = 'SHA-256 digest used to verify a repeated request has not changed.';
$string['privacy:metadata:local_kreck_sync_receipt:response'] = 'Stored non-personal response returned for an identical retry.';
$string['privacy:metadata:local_kreck_sync_event'] = 'LMS entity change events waiting to be delivered to SMS.';
$string['privacy:metadata:local_kreck_sync_event:eventid'] = 'Unique idempotency key for the change event.';
$string['privacy:metadata:local_kreck_sync_event:eventtype'] = 'LMS event class that triggered the notification.';
$string['privacy:metadata:local_kreck_sync_event:entitytype'] = 'Kind of LMS entity that changed.';
$string['privacy:metadata:local_kreck_sync_event:entityid'] = 'LMS identifier for the changed entity.';
$string['privacy:metadata:local_kreck_sync_event:payload'] = 'Event type and cross-system entity identifiers; no learner names, emails, or grades.';
$string['viewinsms'] = 'View in KRECK SMS';

// LMS -> SMS link & mark export (Phase D, Legs B & C).
$string['importlinks'] = 'Import SMS links into KRECK LMS';
$string['importlinks_intro'] = 'Upload the SMS links file exported from the KRECK SMS (Kreck Bridge → Export to Kreck LMS → "Download SMS links"). It stores the SMS deep-links so every course page and user profile here can show a "View in KRECK SMS" link. Re-running updates in place and never duplicates.';
$string['importlinks_file'] = 'SMS links file (JSON)';
$string['importlinks_submit'] = 'Import SMS links';
$string['importlinks_nofile'] = 'No file was uploaded. Choose the SMS links JSON file and try again.';
$string['importlinks_badjson'] = 'The uploaded file is not valid JSON.';
$string['importlinks_notlinks'] = 'This does not look like an SMS links file (no "courses" or "students").';
$string['importlinks_done'] = 'Imported SMS links: {$a->created} created, {$a->updated} updated, {$a->skipped} skipped.';
$string['importlinks_type'] = 'Type';
$string['importlinks_key'] = 'Key';
$string['importlinks_result'] = 'Result';
$string['importlinks_help'] = 'The SMS base URL is set under KRECK MicroLearn settings; it is prepended to these relative links when the "View in KRECK SMS" buttons are shown.';
$string['exportlinks'] = 'Export LMS links to KRECK SMS';
$string['exportlinks_intro'] = 'Download a links file describing the LMS courses and activities this plugin provisioned. Import it on the KRECK SMS side so staff can open each class and its activities directly in the LMS ("Open in KRECK LMS").';
$string['exportlinks_nobatch'] = 'No onboarding batch found. Provision an institution from the onboarding console first, then return here to export its links.';
$string['exportlinks_batch'] = 'Batch id';
$string['exportlinks_courses'] = 'Courses';
$string['exportlinks_activities'] = 'Activities';
$string['exportlinks_download'] = 'Download links file';
$string['exportlinks_preview'] = 'Preview (newest batch)';
$string['exportmarks'] = 'Export marks to KRECK SMS';
$string['exportmarks_intro'] = 'Download a marks file from the LMS gradebook for a provisioned batch. Import it on the KRECK SMS side to keep each learner\'s results on their school record.';
$string['exportmarks_nobatch'] = 'No onboarding batch found. Provision an institution first, then return here to export marks.';
$string['exportmarks_batch'] = 'Batch id';
$string['exportmarks_courses'] = 'Courses';
$string['exportmarks_learners'] = 'Learners';
$string['exportmarks_download'] = 'Download marks (JSON)';
$string['exportmarks_downloadcsv'] = 'Download marks (CSV)';
$string['exportmarks_preview'] = 'Preview (newest batch)';
$string['onb_created'] = 'Created';

// Parent mirror: the KRECK Parent role and the parent-facing pages.
$string['parentrole'] = 'KRECK Parent';
$string['parentrole_desc'] = 'A parent or guardian who can view their linked child\'s KRECK summary (attendance, fees, streak and topics). Assigned automatically in each child\'s user context during KRECK sync.';
$string['mychildren'] = 'My children';
$string['mychildren_heading'] = 'My children';
$string['mychildren_intro'] = 'The learners linked to your account. Select a child to see their KRECK summary and fee balance.';
$string['mychildren_none'] = 'No children are linked to your account yet. Linking is managed in the school system (KRECK SMS); contact the school office if a child is missing.';
$string['mychildren_view'] = 'View summary';
$string['childsummary_heading'] = 'Child summary';
$string['childsummary_for'] = 'Summary for {$a}';
$string['childsummary_attendance'] = 'Attendance (last {$a} days)';
$string['childsummary_fees'] = 'Fees';
$string['childsummary_feebalance'] = 'Balance';
$string['childsummary_feestatus'] = 'Status';
$string['childsummary_nofees'] = 'No fee account on record.';
$string['childsummary_present'] = 'present';
$string['childsummary_streak'] = 'Learning streak';
$string['childsummary_topics'] = 'Topics to work on';
$string['childsummary_notlinked'] = 'That learner is not linked to your account.';
$string['childsummary_back'] = 'Back to my children';
$string['feestatus_0'] = 'Current';
$string['feestatus_1'] = 'Overdue';
$string['feestatus_2'] = 'Paid';
$string['feestatus_3'] = 'Failed mandate';

// One-click LMS demo seeder.
$string['demoseed'] = 'Seed LMS Demo';
$string['demoseed_intro'] = 'Stand up a complete demo on this LMS so the whole MicroLearn experience can be shown — no live SMS feed needed. One click creates a demo course with an assignment and marks, 15 logins across every actor, the KRECK learner analytics, and the parent mirror.';
$string['demoseed_adds'] = 'This run adds:';
$string['demoseed_i_logins'] = '15 demo logins (admin, principal, finance, registrar, HOD, teachers, support, students, parents) — matching the SMS side';
$string['demoseed_i_course'] = 'A demo course "KRECK Demo Class" with teachers and students enrolled';
$string['demoseed_i_assign'] = 'An assignment ("Term Project") with recorded marks in the gradebook';
$string['demoseed_i_analytics'] = 'KRECK learner analytics — attendance, fee balance, streak and struggle topics';
$string['demoseed_i_parents'] = 'The parent mirror — each parent linked to their child (KRECK Parent role in the child\'s context)';
$string['demoseed_idempotent'] = 'Seeding is idempotent — it first clears any previous demo (the demo.* accounts and the demo course) and reseeds. It only adds clearly-marked demo records.';
$string['demoseed_present'] = 'Demo data is currently present ({$a} demo accounts).';
$string['demoseed_run'] = 'Seed LMS demo';
$string['demoseed_reseed'] = 'Re-seed LMS demo';
$string['demoseed_remove'] = 'Remove demo data';
$string['demoseed_confirmremove'] = 'Remove all demo data (the demo.* accounts, the demo course and their records)?';
$string['demoseed_done'] = 'LMS demo seeded. The 15 logins below all use the same password.';
$string['demoseed_removed'] = 'Removed demo data ({$a} accounts and their records).';
$string['demoseed_whathappened'] = 'What happened';
$string['demoseed_logins'] = 'Demo logins';
$string['demoseed_password'] = 'password for all:';
$string['demoseed_lmsnote'] = 'These accounts match the SMS demo usernames, so if you also run the SMS seeder and sync, they reconcile into one set of people.';
$string['seed_pickuser'] = 'Choose a user — or type to search';
$string['seed_pickclass'] = 'Choose a class — or type a new one';
$string['seed_picktopic'] = 'Choose a topic — or type a new one';
$string['seed_badcurrency'] = 'Choose a currency from the list.';
$string['onb_pickbatch'] = 'Choose a batch to roll back';

// Data & Backups.
$string['kreck:managebackups'] = 'Manage KRECK data backups (schedule, destinations, download database and file copies)';
$string['backupspage'] = 'KRECK Data & Backups';
$string['backupstitle'] = 'Data & Backups';
$string['taskrunscheduledbackups'] = 'Run due KRECK backups';
$string['taskrunbackupnow'] = 'Run a KRECK backup now';
$string['privacy:metadata:aiprovider'] = 'The AI Assistant sends each message to the AI provider this site has configured in Moodle (Site administration > General > AI). The provider\'s own terms and retention apply.';
$string['privacy:metadata:aiprovider:question'] = 'The question the user typed.';
$string['privacy:metadata:aiprovider:history'] = 'The user\'s recent questions and the assistant\'s answers in the current login session.';
$string['privacy:metadata:aiprovider:data'] = 'Only the information needed to answer, looked up with the asking user\'s own permissions: for example their own courses, grades and feedback, due dates, school record and attendance. Administrators may also cause another student\'s grades, record or fee status to be sent when they ask about that student. Guardian contact details, debit-order mandate references and attendance notes are never sent.';
$string['privacy:metadata:coreai'] = 'The AI Assistant uses Moodle\'s AI subsystem, which logs each request, including the full text sent to the provider (the question and the information looked up) and the reply, in plain text, and shows it in the AI usage report. The Assistant itself stores no chat data; its conversation memory lives in the login session and is discarded at logout.';
$string['privacy:metadata:backup'] = 'KRECK Data & Backups can copy the whole site (database and files) to a destination chosen by an administrator, optionally encrypted.';
$string['privacy:metadata:backup:data'] = 'The complete database and file store of this site, including personal data of every user.';

// AI Assistant.
$string['kreck:usechat'] = 'Use the KRECK AI Assistant';
$string['eventchatanswered'] = 'KRECK AI Assistant answered';
$string['chatsettings'] = 'AI Assistant';
$string['chatsettings_desc'] = 'A chat assistant that answers questions from this site\'s data, limited to what each person is allowed to see. It uses the site\'s Moodle AI provider (Site administration > General > AI). Set up a provider and enable text generation first. Note: Moodle\'s own AI usage log stores the full question, the data looked up for it and the reply in plain text, visible in the AI usage report.';
$string['chatenabled'] = 'Enable the AI Assistant';
$string['chatenabled_desc'] = 'Off by default. When on, students and administrators who accepted the AI usage policy can chat.';
$string['chatstudentsseefees'] = 'Students may ask about fees';
$string['chatstudentsseefees_desc'] = 'Off by default: fee balances are shown to administrators only.';
$string['chatratelimit'] = 'Messages per user per hour';
$string['chatratelimit_desc'] = 'Each message uses up to two AI provider calls. 0 means no limit from KRECK (the provider\'s own limits still apply).';
$string['chatmaxturns'] = 'Conversation turns remembered';
$string['chatmaxturns_desc'] = 'How many recent question/answer pairs are sent with each message (kept for the login session only, max 20).';
$string['chatmaxdata'] = 'Data budget per answer (characters)';
$string['chatmaxdata_desc'] = 'Upper limit on the data looked up and sent to the AI for one question.';
$string['chatextrainstructions'] = 'Extra guidance for the assistant';
$string['chatextrainstructions_desc'] = 'Optional short text such as the school name or preferred tone. Keep it brief; it is added to every prompt.';
$string['chatstatus_title'] = 'Is the AI Assistant ready?';
$string['chatstatus_intro'] = 'The chat button only appears when every item below is ticked. Reload this page after fixing one.';
$string['chatstatus_enabled'] = 'The assistant is switched on (setting below)';
$string['chatstatus_enabled_fix'] = 'Tick "Enable the AI Assistant" below and save.';
$string['chatstatus_provider'] = 'An AI provider with the "Generate text" action is enabled';
$string['chatstatus_provider_fix'] = 'Go to Site administration > General > AI > AI providers, add a provider with its key and switch on "Generate text".';
$string['chatstatus_hook'] = 'The plugin is attached to the page footer';
$string['chatstatus_hook_fix'] = 'Run Site administration > Notifications to finish the upgrade, then Site administration > Development > Purge caches.';
$string['chatstatus_capability'] = 'Ordinary users are allowed to use the assistant';
$string['chatstatus_capability_fix'] = 'The "Use the KRECK AI Assistant" permission is not allowed for Authenticated user. Allow it under Site administration > Users > Permissions > Define roles.';
$string['chatstatus_yourrole'] = 'You are treated as: {$a} (the assistant answers students and administrators only)';
$string['chaterr_disabled'] = 'The AI Assistant is not turned on for this site.';
$string['chaterr_nocapability'] = 'You do not have access to the AI Assistant.';
$string['chaterr_role'] = 'The AI Assistant is not available for your role yet.';
$string['chaterr_empty'] = 'Please type a question.';
$string['chaterr_toolong'] = 'That message is too long. Please keep it under 1000 characters.';
$string['chaterr_noai'] = 'No AI provider is set up for this site yet. Please ask your administrator.';
$string['chaterr_policy'] = 'Please accept the AI usage policy before using the assistant.';
$string['chaterr_throttled'] = 'You have reached the hourly limit for the assistant. Please try again later.';
$string['chaterr_aifail'] = 'The assistant could not answer right now. Please try again in a moment.';
$string['cachedef_chatthrottle'] = 'Recent AI Assistant messages per user (hourly limit)';
$string['kreck:viewchild'] = 'View a linked child\'s KRECK summary and fees';
$string['chatui_title'] = 'KRECK Assistant';
$string['chatui_open'] = 'Open the KRECK Assistant';
$string['chatui_close'] = 'Close the assistant';
$string['chatui_newchat'] = 'New chat';
$string['chatui_placeholder'] = 'Ask a question...';
$string['chatui_send'] = 'Send';
$string['chatui_thinking'] = 'Thinking...';
$string['chatui_welcome'] = 'Hi! Ask me about your courses, grades, what is due, or what is on at school.';
$string['chatui_welcomeadmin'] = 'Hi! Ask me about courses, a student\'s grades or record, attendance, or fees across the school.';
$string['chatui_you'] = 'You';
$string['chatui_assistant'] = 'KRECK Assistant';
$string['chatui_error'] = 'Something went wrong';
$string['chatui_neterror'] = 'Could not reach the assistant. Please check your connection and try again.';
$string['chatui_aidisclaimer'] = 'AI-generated answers can be wrong. Check anything important with your teacher or the school office.';
