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
 * English language strings for the eLeDia.ai Tutor block.
 *
 * @package     block_elediaai_tutor
 * @author      Christopher Reimann <christopher.reimann@eledia.de>
 * @copyright   2026 eLeDia GmbH, Berlin
 * @link        https://eledia.de
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['action_detail'] = 'More detail';
$string['action_detail_aria'] = 'More detail: ask for a more detailed explanation';
$string['action_example'] = 'Example';
$string['action_example_aria'] = 'Example: ask for an example';
$string['action_quizme'] = 'Quiz me on this';
$string['action_quizme_aria'] = 'Quiz me on this: ask for practice questions on this answer';
$string['action_regenerate'] = 'Answer again';
$string['action_regenerate_aria'] = 'Answer again: ask for a new answer to the last question';
$string['action_simpler'] = 'Simpler';
$string['action_simpler_aria'] = 'Simpler: ask for a simpler explanation';
$string['answerstyle'] = 'Answer style';
$string['answerstyle_explain'] = 'Explain';
$string['answerstyle_explain_desc'] = 'Short, accurate explanations of what you ask.';
$string['answerstyle_hint'] = 'Hints only';
$string['answerstyle_hint_desc'] = 'Guiding questions or a first step instead of the solution; the hints get more concrete if you get stuck.';
$string['answerstyle_locked'] = 'Set by your teachers';
$string['answerstyle_quiz'] = 'Quiz me';
$string['answerstyle_quiz_desc'] = 'Practice questions on the topic: your answer is checked, and the difficulty adapts.';
$string['authmethod_bearer'] = 'Bearer token';
$string['authmethod_header'] = 'Custom header';
$string['authmethod_none'] = 'None';
$string['briefing_button'] = 'Daily briefing';
$string['briefing_button_sub'] = 'What matters today';
$string['cachedef_audience'] = 'Coarse user audience (student/teacher/manager) for dashboard prompt starters';
$string['cachedef_configerrorseen'] = 'Configuration errors already logged today, per person and course';
$string['card_intro_default'] = 'I answer your questions about this course and help you learn.';
$string['card_open'] = 'Ask a question';
$string['clearconversation'] = 'Clear conversation';
$string['cleared'] = 'Conversation cleared.';
$string['close'] = 'Close';
$string['collapsechat'] = 'Shrink chat';
$string['composer_charsleft'] = 'Characters left: {$a}';
$string['composer_newline'] = 'Shift+Enter for a new line';
$string['composer_toolong'] = 'Characters over the limit: {$a}. Shorten your message to send it.';
$string['config_allowstylechange'] = 'Learners may change the answer style';
$string['config_answerstyle'] = 'Default answer style';
$string['config_answerstyle_help'] = 'How the tutor responds by default: full explanations, guiding hints without final solutions, or practice questions. Learners can switch styles unless you lock the choice below.';
$string['config_avatar'] = 'Conversation avatar (this block)';
$string['config_avatar_help'] = 'The avatar shown next to the tutor\'s messages in this block only. Leave empty to use the site conversation avatar.';
$string['config_brandaccent'] = 'Accent colour';
$string['config_brandaccent_help'] = 'A hex colour (e.g. #1e3f59) overriding the accent for this block only. Leave empty to use the site branding.';
$string['config_brandbotbubble'] = 'Tutor bubble colour';
$string['config_brandbotbubble_help'] = 'A hex colour (e.g. #ffffff) for the tutor\'s message bubbles in this block only. Leave empty to use the site branding.';
$string['config_brandbubble'] = 'User bubble colour';
$string['config_brandbubble_help'] = 'A hex colour (e.g. #fce9db) for the learner\'s message bubbles in this block only. Leave empty to use the site branding.';
$string['config_dailylimit'] = 'Daily message limit';
$string['config_dailylimit_help'] = '-1 = use the site default, 0 = unlimited, any other number = maximum messages per user per day in conversations through this block. The counter is shared across the whole site.';
$string['config_displaymode'] = 'Display mode';
$string['config_displaymode_help'] = 'How the chat is presented: embedded inside the block, a docked panel that floats above the page, a centred modal dialog, or a full-screen experience.';
$string['config_historyenabled'] = 'Enable conversation history';
$string['config_launcherstyle'] = 'Launcher button style';
$string['config_launcherstyle_help'] = 'How the "open the tutor" button looks in docked/modal/fullscreen modes for this block. "Use site default" follows the site setting.';
$string['config_launcherstyle_site'] = 'Use site default';
$string['config_launchlabel'] = 'Launcher label';
$string['config_launchlabel_help'] = 'Overrides the launcher button text for this block only. Leave empty to use the site default. With the style "Floating button with label", an empty label shows the tutor\'s name. Multilingual text is possible as well, written the way the "Multi-language content" filter expects: `<span lang="de" class="multilang">…</span><span lang="en" class="multilang">…</span>`; the help next to the welcome message explains it in detail.';
$string['config_logo'] = 'Tutor logo (this block)';
$string['config_logo_help'] = 'A logo for the launcher and chat header of this block only. Leave empty to use the site logo.';
$string['config_passcoursecontext'] = 'Pass course context';
$string['config_passcoursecontext_help'] = 'When enabled and the block is on a course page, the current course id is sent to the tutor so it can answer course-specific questions. The tutor still works for general questions.';
$string['config_persona'] = 'Assistant persona label';
$string['config_promptstarters'] = 'Prompt starters';
$string['config_promptstarters_help'] = 'Suggested prompts shown as tappable chips, one per line (at most 6 are shown). Line formats: "fa-icon | Label | Prompt" or "Label | Prompt" — the short label is the button text, the prompt is what gets sent. A line without "|" uses the whole text as both. Leave empty to use the site default. Multilingual text is possible as well, written the way the "Multi-language content" filter expects: `<span lang="de" class="multilang">…</span><span lang="en" class="multilang">…</span>`; the help next to the welcome message explains it in detail. For prompt starters, each question goes on a line of its own with its own language blocks.';
$string['config_promptstarters_manager'] = 'Prompt starters (managers)';
$string['config_promptstarters_manager_help'] = 'Dashboard pills for users who manage courses, one per line: "fa-icon | Label | Prompt" or "Label | Prompt". The short label is the button text, the prompt is what gets sent. Multilingual text is possible as well: each line with its own language blocks, e.g. `<span lang="de" class="multilang">Ideen | Gib mir drei Ideen</span><span lang="en" class="multilang">Ideas | Give me three ideas</span>`; the help next to the welcome message explains it in detail.';
$string['config_promptstarters_student'] = 'Prompt starters (students)';
$string['config_promptstarters_student_help'] = 'Dashboard pills for learners, one per line: "fa-icon | Label | Prompt" or "Label | Prompt". The short label is the button text, the prompt is what gets sent. Leave empty for the built-in learner pills. Multilingual text is possible as well: each line with its own language blocks, e.g. `<span lang="de" class="multilang">Ideen | Gib mir drei Ideen</span><span lang="en" class="multilang">Ideas | Give me three ideas</span>`; the help next to the welcome message explains it in detail.';
$string['config_promptstarters_teacher'] = 'Prompt starters (teachers)';
$string['config_promptstarters_teacher_help'] = 'Dashboard pills for teachers, one per line: "fa-icon | Label | Prompt" or "Label | Prompt". The short label is the button text, the prompt is what gets sent. Multilingual text is possible as well: each line with its own language blocks, e.g. `<span lang="de" class="multilang">Ideen | Gib mir drei Ideen</span><span lang="en" class="multilang">Ideas | Give me three ideas</span>`; the help next to the welcome message explains it in detail.';
$string['config_ragmode'] = 'Answer source';
$string['config_ragmode_help'] = 'Grounded: the tutor answers from this course\'s ingested materials (with citations). LLM-only: the tutor answers from the language model\'s general knowledge without searching the course knowledge base. If the course has no ingested content, the tutor uses LLM-only automatically.';
$string['config_ragmode_nokb'] = 'General knowledge (LLM only) — this course has no ingested knowledge base, so grounded answers are not available. Mark the course for ingestion to enable them.';
$string['config_theme'] = 'Theme';
$string['config_theme_help'] = 'Visual theme for this block only. "Use site theme" follows the site-wide setting.';
$string['config_theme_site'] = 'Use site theme';
$string['config_title'] = 'Block title';
$string['config_usesite'] = 'Use site default';
$string['config_welcomemessage'] = 'Welcome message';
$string['configerror'] = 'eLeDia.ai Tutor configuration problem';
$string['configuration'] = 'eLeDia.ai | AI Tutor: System status';
$string['configuration_admin_settings_title'] = 'Settings';
$string['consent_accept'] = 'Confirm and start';
$string['consent_checkbox'] = 'I have read the privacy guidelines.';
$string['consent_intro'] = 'Before you use the tutor for the first time, please read the privacy guidelines and confirm that you have read them.';
$string['contextline'] = 'Refers to: {$a}';
$string['contextline_activity'] = '{$a->activity} in {$a->course}';
$string['contextline_general'] = 'General knowledge';
$string['contextline_more'] = '{$a->names} and {$a->count} more';
$string['contextline_mycourses'] = 'Your courses';
$string['conversation'] = 'Conversation';
$string['copied'] = 'Answer copied to clipboard.';
$string['copilot_aigenerated'] = 'AI-generated. Please check the statements before acting on them.';
$string['copilot_aitoolsoff'] = 'AI tools are not allowed in this course. The analysis can only be generated once the course setting "Allow AI tools for this course" is switched on.';
$string['copilot_done'] = 'The analysis is ready.';
$string['copilot_failed'] = 'The analysis could not be generated. Please try again.';
$string['copilot_generate'] = 'Generate analysis';
$string['copilot_generatedat'] = 'Generated on {$a}';
$string['copilot_intro'] = 'Let the AI summarise what learners are struggling with and suggest concrete actions. The analysis uses the anonymised questions of the last 30 days.';
$string['copilot_nodata'] = 'There are not enough logged questions yet to generate an analysis.';
$string['copilot_noprovider'] = 'The AI analysis is not available because no AI provider for text generation is set up and enabled on this site. Please contact the site administration.';
$string['copilot_noprovider_admin'] = 'The AI analysis is not available because no AI provider for text generation is set up and enabled on this site. Set one up under Site administration > AI > AI providers and enable the action "Generate text": {$a}';
$string['copilot_policydeclined'] = 'The analysis is only generated after you have accepted the AI usage policy.';
$string['copilot_policyrequired'] = 'Please accept the AI usage policy of this site first. The analysis is then generated.';
$string['copilot_prompt'] = 'You are a didactic analysis assistant for teachers. Below are the topics and a sample of the anonymised questions that learners asked the AI tutor in this course in the last {$a->days} days, together with the contents of the course.

Write in English and address the teacher directly. Keep exactly this Markdown form:

<One sentence with the most important finding, no heading.>

### What learners are working on

- **<Topic>:** <pattern or misconception, one idea>

### Affected course content

- **<Name of the course content>:** <what is missing or unclear there>

### Recommended actions

- **<Action in a few words>:** <what the teacher does, concretely>

Rules:
- Two to four points under each heading, exactly three under "Recommended actions". One idea per point, at most 25 words.
- Every point starts with the topic, the course content or the action in bold.
- A blank line before every heading and before every list. No numbered lists, no further headings, no tables, no paragraph longer than two sentences.
- Name course contents by their name from the course contents below. If a topic is missing from the course, say so explicitly instead of inventing content.
- Output only the analysis, without a code block, introduction or closing remark.
- Never name or guess individual learners; the data is anonymous.';
$string['copilot_prompt_topic'] = '{$a->label}: {$a->total} questions ({$a->ungroundedpct} % not answered from the course material)';
$string['copilot_providerfailed'] = 'The AI provider could not generate the analysis. Please try again later.{$a}';
$string['copilot_providermessage'] = 'Message from the provider: {$a}';
$string['copilot_regenerate'] = 'Generate again';
$string['copilot_title'] = 'AI interpretation';
$string['copilot_toofew'] = 'The analysis is only generated once at least {$a} different persons have asked questions in the last 30 days, so that no conclusions can be drawn about individuals.';
$string['copilot_working'] = 'Generating the analysis. This usually takes 10 to 30 seconds …';
$string['copy'] = 'Copy answer';
$string['course_not_indexed_admin'] = 'Course is released for AI Sources, but not indexed yet. Start indexing from the AI Sources reindex page or the setup wizard.';
$string['coursejob_ai_account'] = 'The AI\'s own account of the changes (it does not have to match the list below)';
$string['coursejob_announce'] = '{$a->title}: {$a->state}';
$string['coursejob_changes'] = 'What actually changed';
$string['coursejob_checkfailed'] = 'The status could not be retrieved.';
$string['coursejob_comment_counter'] = '{$a} characters left';
$string['coursejob_comment_hint'] = 'Describe in your own words what should change. Nothing is created before you confirm.';
$string['coursejob_comment_label'] = 'Comment on the outline';
$string['coursejob_confirm'] = 'Yes, create course';
$string['coursejob_confirming'] = 'Starting the course …';
$string['coursejob_decisionfailed'] = 'The decision could not be sent. Please try again.';
$string['coursejob_details'] = 'Show outline and learning objectives';
$string['coursejob_discard'] = 'Discard';
$string['coursejob_discarding'] = 'Discarding the outline …';
$string['coursejob_dismiss'] = 'Close notice';
$string['coursejob_ended'] = 'The status is no longer updated automatically.';
$string['coursejob_eyebrow'] = 'AI Course Author';
$string['coursejob_hint'] = 'Nothing is created before you confirm.';
$string['coursejob_level'] = 'Level: {$a}';
$string['coursejob_objectives'] = 'Learning objectives';
$string['coursejob_opencourse'] = 'Open course';
$string['coursejob_outline'] = 'Outline (sections: {$a})';
$string['coursejob_progress'] = 'Progress: {$a} %';
$string['coursejob_reason'] = 'Reason: {$a}';
$string['coursejob_recheck'] = 'Check again';
$string['coursejob_restoring'] = 'Switching to the earlier version …';
$string['coursejob_revise'] = 'Have outline revised';
$string['coursejob_revise_empty'] = 'Please write a comment first.';
$string['coursejob_revising'] = 'Sending your comment …';
$string['coursejob_revising_hint'] = 'The AI is revising the outline according to your comment. This card updates itself.';
$string['coursejob_revision_failed'] = 'The last revision did not work: {$a} The outline is unchanged. Please word the comment differently or try again.';
$string['coursejob_revisions_limit'] = 'The outline has been revised {$a} times, which is the limit. You can confirm it, discard it or choose an earlier version.';
$string['coursejob_revisions_used'] = 'Revised: {$a->number} of {$a->limit}.';
$string['coursejob_settled'] = 'This outline is handled in the AI Course Author card at the end of the conversation.';
$string['coursejob_stalled'] = 'Nothing has changed for 30 minutes. The job may have stopped.';
$string['coursejob_state_discarded'] = 'The outline was discarded. No course was created.';
$string['coursejob_state_done'] = 'The course is ready';
$string['coursejob_state_failed'] = 'The course could not be created';
$string['coursejob_state_gone'] = 'This job is no longer open.';
$string['coursejob_state_outlining'] = 'The outline is being created …';
$string['coursejob_state_review'] = 'The outline is waiting for your confirmation';
$string['coursejob_state_revising'] = 'The outline is being revised …';
$string['coursejob_state_writing'] = 'The course is being written …';
$string['coursejob_target'] = 'Target: {$a}';
$string['coursejob_untitled'] = 'New course';
$string['coursejob_version_comment'] = 'Comment: {$a}';
$string['coursejob_version_current'] = 'current';
$string['coursejob_version_first'] = 'First outline';
$string['coursejob_version_n'] = 'Version {$a}';
$string['coursejob_version_restore'] = 'Choose this version: {$a}';
$string['coursejob_version_sections'] = '{$a} sections';
$string['coursejob_versions'] = 'Earlier versions';
$string['default_briefingprompt'] = 'Give me a short daily briefing: which deadlines and submissions are coming up for me? Are there new forum posts or announcements? What should I do first today?';
$string['default_dashboardgreeting'] = 'Have you moodled today, {firstname}?';
$string['default_persona'] = 'eLeDia.ai Tutor';
$string['default_promptstarters_manager'] = 'action | fa-plus | Create a course::Set up a new course | Create a new course in Moodle. First ask me for the full name, short name and category, then create the course directly.
action | fa-users | Find a user::Search and manage | Find a user. Ask me for the name, then show me their profile and enrolments.
action | fa-bar-chart | Platform report::Usage and activity | Give me a short platform overview: which courses are active and which are dormant?';
$string['default_promptstarters_manager_free'] = 'action | fa-search | Find a course::Search the catalogue | Find a course for me. Ask me for keywords first, then list the matching courses with their categories.
action | fa-folder-open | Course categories::Where courses live | Show me the course categories on this site in which I can create courses.
action | fa-user-plus | Create a user account::A new person | Create a new user account. First ask me for the first name, last name and email address.';
$string['default_promptstarters_student'] = 'action | fa-calendar-check-o | What is due?::Assignments and dates | Which assignments, quizzes and deadlines are coming up for me this week? Sort them by urgency.
action | fa-line-chart | My progress::What you have achieved | Show me my current learning progress across my courses. Where am I falling behind?
action | fa-graduation-cap | Start learning::Pick up where you left off | Suggest what I should most usefully study or revise today. Check my courses and deadlines first.';
$string['default_promptstarters_teacher'] = 'action | fa-magic | Design a course::With the course author | Design a new Moodle course with me. Ask me step by step for the title and audience, then the learning objectives, then how each will be evidenced, then how the sections should be built, and only then generate the outline. Do not invent any of it yourself.
action | fa-tasks | Pending submissions::Waiting to be marked | Which submissions are waiting for me to grade? List them per course with the number of waiting submissions.
action | fa-comments-o | Open forum questions::Posts without a reply | Show me unanswered forum posts in my courses, sorted by age.
action | fa-bar-chart | Course activity::Who is active right now | How active were my courses this week? Are there courses with strikingly little activity?';
$string['default_promptstarters_teacher_free'] = 'action | fa-book | My courses::Structure and content | Give me an overview of my courses: their sections and activities, and anything that looks incomplete.
action | fa-question-circle | What learners ask::Questions to the tutor | What have learners asked the AI tutor in my courses recently? Which topics come up most often?
action | fa-calendar | Upcoming dates::Deadlines in my courses | Which deadlines and events are coming up in my courses in the next two weeks?
action | fa-search | Find material::Search my courses | Help me find material in my courses. Ask me what I am looking for first.';
$string['default_welcome'] = 'Hi! I am your eLeDia.ai Tutor. Ask me about your courses, assignments or anything you are studying.';
$string['deleteall_confirm'] = 'This removes all of your saved tutor conversations. This cannot be undone. Do you want to continue?';
$string['deleteall_confirm_title'] = 'Delete all tutor data?';
$string['deleteall_confirmbutton'] = 'Yes, delete everything';
$string['deleteall_done'] = 'Local tutor data deleted: {$a} stored item(s). The record that AI answers were given to you and the usage accounting are kept until the retention period ends.';
$string['deleteall_external_done'] = 'The external tutor service also completed the deletion request.';
$string['deleteall_external_failed'] = 'The external tutor service could not complete {$a} deletion request(s). Your local Moodle data was still deleted.';
$string['deleteall_external_unsupported'] = 'The external tutor service does not support remote deletion; transcripts stored there remain subject to its retention policy.';
$string['deletealldata'] = 'Delete all my tutor data';
$string['deletecurrent'] = 'Delete this conversation';
$string['deletecurrent_confirm'] = 'This conversation and all of its messages will be removed. This cannot be undone. Your other conversations are kept.';
$string['deletecurrent_confirm_title'] = 'Delete this conversation?';
$string['deletecurrent_confirmbutton'] = 'Yes, delete it';
$string['deletecurrent_done'] = 'Conversation deleted.';
$string['disabled'] = 'Disabled';
$string['displaymode_docked'] = 'Docked floating panel';
$string['displaymode_embedded'] = 'Embedded in block';
$string['displaymode_fullscreen'] = 'Full screen';
$string['displaymode_modal'] = 'Modal dialog';
$string['elediaai_tutor:addinstance'] = 'Add a new eLeDia.ai | AI Tutor block';
$string['elediaai_tutor:deleteownhistory'] = 'Delete own eLeDia.ai Tutor conversations';
$string['elediaai_tutor:manage'] = 'Manage the eLeDia.ai Tutor configuration';
$string['elediaai_tutor:myaddinstance'] = 'Add a new eLeDia.ai | AI Tutor block to the Dashboard';
$string['elediaai_tutor:use'] = 'Use the eLeDia.ai Tutor chat';
$string['elediaai_tutor:viewhistory'] = 'View eLeDia.ai Tutor conversation history';
$string['elediaai_tutor:viewmetrics'] = 'View the tutor metrics';
$string['elediaai_tutor:viewreports'] = 'View eLeDia.ai Tutor course reports';
$string['eledialink'] = 'Visit eledia.ai (opens in a new tab)';
$string['error_config_detail'] = 'The tutor is not configured correctly here: {$a}. Check the RAG server URL and the MCP service in the block settings.';
$string['error_config_learner'] = 'The tutor is not set up correctly for this page. Please let your administrator know.';
$string['error_connector_missing'] = 'The required MCP connector plugin (webservice_elediamcp) is not installed or is disabled.';
$string['error_consentrequired'] = 'Please confirm the privacy guidelines before using the tutor.';
$string['error_course_chat_disabled'] = 'Course chat is disabled on this site.';
$string['error_export_failed'] = 'Could not create the export bundle.';
$string['error_generic_detail'] = 'The tutor could not respond: {$a}.';
$string['error_generic_learner'] = 'The tutor could not respond right now. Please try again.';
$string['error_global_chat_disabled'] = 'Global chat is disabled on this site.';
$string['error_import_invalid'] = 'That file is not a valid tutor bundle.';
$string['error_invalid_context'] = 'Invalid context.';
$string['error_mcp_detail'] = 'The tutor could not access Moodle data: {$a}. Check the MCP external service and the user token settings.';
$string['error_mcp_learner'] = 'The tutor could not read your Moodle data right now. Please try again.';
$string['error_message_empty'] = 'Your message is empty.';
$string['error_message_too_long'] = 'Your message exceeds the maximum length of {$a} characters.';
$string['error_quota_exceeded'] = 'You have reached your daily limit of {$a} tutor messages. Please try again tomorrow.';
$string['error_rag_detail'] = 'The tutor/RAG server did not respond: {$a}. Check that the server is reachable and the RAG settings (server URL, private-network/insecure-transport, timeout).';
$string['error_rag_learner'] = 'The tutor\'s knowledge service is not responding right now. Please try again in a moment.';
$string['error_rag_unavailable'] = 'The tutor service is temporarily unavailable. Please try again.';
$string['error_rag_url_insecure'] = 'The RAG/Tutor server URL must use HTTPS.';
$string['error_rag_url_invalid'] = 'The configured RAG/Tutor server URL is not a valid URL.';
$string['error_rag_url_missing'] = 'The RAG/Tutor server URL has not been configured.';
$string['error_rate_limited'] = 'You are sending messages too quickly. Please wait {$a} seconds.';
$string['error_service_not_configured'] = 'No MCP external service has been selected in the eLeDia.ai Tutor settings.';
$string['error_starter_icon'] = 'Enter an icon name such as fa-lightbulb-o, or leave the field empty.';
$string['error_starter_nolabel'] = 'Enter a label for this question.';
$string['error_starter_pipe'] = 'A label cannot contain "|".';
$string['evaluation_feedback'] = 'Feedback';
$string['evaluation_feedback_count'] = 'Count';
$string['evaluation_feedback_day'] = 'Day';
$string['evaluation_feedback_helpful'] = 'Rated helpful';
$string['evaluation_feedback_none'] = 'Nobody has given feedback on an answer in this period yet.';
$string['evaluation_feedback_perday'] = 'Feedback per day';
$string['evaluation_feedback_questions'] = 'Questions whose answer was rated not helpful';
$string['evaluation_feedback_reason'] = 'Reason';
$string['evaluation_feedback_reason_none'] = 'No reason given';
$string['evaluation_feedback_reasons'] = 'Reasons for "not helpful"';
$string['evaluation_feedback_unhelpful_none'] = 'No answer was rated not helpful in this period.';
$string['evaluation_gap'] = 'Sources are missing on the topic "{$a}".';
$string['evaluation_gap_action'] = 'Add sources for "{$a}"';
$string['evaluation_gap_rule'] = 'A topic counts as a gap from 5 questions in 30 days of which less than half were answered from the course material.';
$string['evaluation_gaps_none'] = 'No topic lacks sources.';
$string['evaluation_intro'] = 'What the tutor achieves in this course and where material is missing, counted without names.';
$string['evaluation_metrics'] = 'Metrics';
$string['evaluation_nodata'] = 'Nobody has used the tutor in this course during this period yet.';
$string['evaluation_nudges'] = 'Hints (pilot)';
$string['evaluation_nudges_clicked'] = 'Link followed';
$string['evaluation_nudges_none'] = 'No hints were sent in this period.';
$string['evaluation_nudges_occasion'] = 'Occasion';
$string['evaluation_nudges_sent'] = 'Hints sent';
$string['evaluation_open_insights'] = 'Questions word for word in the course insights';
$string['evaluation_smallnumber_feedback'] = 'Fewer than {$a} different persons gave feedback in this period. To protect them, no values are shown.';
$string['evaluation_smallnumber_nudges'] = 'Fewer than {$a} different persons received hints in this period. To protect them, no values are shown.';
$string['evaluation_smallnumber_topics'] = 'Fewer than {$a} different persons asked questions in the last 30 days. To protect them, no values are shown.';
$string['evaluation_title'] = 'AI analysis';
$string['evaluation_topic'] = 'Topic';
$string['evaluation_topic_grounded'] = 'Answered from course material';
$string['evaluation_topic_questions'] = 'Questions';
$string['evaluation_topics'] = 'Topics';
$string['evaluation_topics_nodata'] = 'Nobody has asked a question in this course in the last 30 days yet.';
$string['evaluation_topics_none'] = 'No topic has been asked about often enough in the last 30 days yet.';
$string['evaluation_topics_scope'] = 'Last 30 days';
$string['event_configuration_error'] = 'Tutor configuration error detected';
$string['event_consent_given'] = 'Tutor privacy guidelines acknowledged';
$string['event_conversation_cleared'] = 'Tutor conversation cleared';
$string['event_conversation_created'] = 'Tutor conversation created';
$string['event_data_deletion_requested'] = 'Tutor data deletion requested';
$string['event_ltm_preference_changed'] = 'Tutor long-term memory preference changed';
$string['event_message_sent'] = 'Tutor message sent';
$string['event_nudge_sent'] = 'Proactive tutor hint sent';
$string['event_rag_request_failed'] = 'Tutor request failed';
$string['event_response_received'] = 'Tutor response received';
$string['event_token_provisioned'] = 'Tutor MCP token provisioned';
$string['expandchat'] = 'Enlarge chat';
$string['expertmode'] = 'Expert mode';
$string['expertmode_block'] = 'Block settings';
$string['expertmode_warning'] = 'These values can change the appearance and behaviour of the tutor considerably. Empty fields follow the site settings. Change them only if you know what they do.';
$string['explain_action'] = 'Explain this to me';
$string['explain_cut'] = 'The marked text was too long and has been shortened.';
$string['explain_prompt'] = 'Explain this to me: "{$a}"';
$string['export_aborted'] = 'Stopped before the answer was complete.';
$string['export_ainotice'] = 'The answers in this conversation were generated by AI ({$a}). Check important details against your course material.';
$string['export_answer'] = 'Answer';
$string['export_filename'] = 'Tutor conversation {$a->title} {$a->date}';
$string['export_heading'] = 'Tutor conversation: {$a}';
$string['export_heading_plain'] = 'Tutor conversation';
$string['export_menu'] = 'Export conversation';
$string['export_meta'] = 'Exported on {$a->exported}; conversation started on {$a->started}.';
$string['export_notyours'] = 'This conversation cannot be exported.';
$string['export_question'] = 'Question';
$string['export_source_untitled'] = 'Source without a title';
$string['export_sources'] = 'Sources';
$string['expose_desc'] = 'When enabled, a block instance may override this setting; otherwise it always follows the site value above.';
$string['expose_label'] = 'Allow per-instance override: {$a}';
$string['failed'] = 'Sorry, the tutor could not respond. Please try again.';
$string['feedback_cleared'] = 'Your feedback was withdrawn.';
$string['feedback_helpful'] = 'Helpful';
$string['feedback_label'] = 'Was this answer helpful?';
$string['feedback_notyours'] = 'You can only give feedback on answers in your own tutor conversations.';
$string['feedback_reason_legend'] = 'What did not fit? (optional)';
$string['feedback_reason_offtopic'] = 'Does not fit the question';
$string['feedback_reason_other'] = 'Other';
$string['feedback_reason_source'] = 'Source missing or wrong';
$string['feedback_reason_unclear'] = 'Unclear';
$string['feedback_reason_wrong'] = 'Wrong';
$string['feedback_saved'] = 'Thank you for your feedback.';
$string['feedback_saved_reason'] = 'Thank you for your feedback: {$a}.';
$string['feedback_unhelpful'] = 'Not helpful';
$string['flow_hint_next'] = 'Next hint';
$string['flow_hint_next_message'] = 'Please give me the next hint, still without the solution.';
$string['flow_hint_progress'] = 'Hint {$a->current} of {$a->total}';
$string['flow_hint_solution'] = 'Show solution';
$string['flow_hint_solution_message'] = 'Please show me the solution now.';
$string['flow_label'] = 'Learning flow';
$string['flow_notnow'] = 'Not now';
$string['flow_quiz_again'] = 'Keep practising';
$string['flow_quiz_answer'] = '(Please give me feedback on my answer, then ask question {$a->next} of {$a->total}.)';
$string['flow_quiz_done'] = '{$a->answered} of {$a->total} questions answered';
$string['flow_quiz_end'] = 'End';
$string['flow_quiz_last'] = '(That was the last question. Please give me feedback on my answer, then sum up which topics I seemed confident in and which I did not.)';
$string['flow_quiz_progress'] = 'Question {$a->current} of {$a->total}';
$string['flow_quiz_size'] = 'How many questions?';
$string['flow_quiz_size_option'] = '{$a} questions';
$string['flow_quiz_start'] = 'Please ask me {$a} questions, one at a time. Question 1 of {$a}.';
$string['flow_quiz_start_topic'] = 'Please ask me {$a} questions about this, one at a time. Question 1 of {$a}.';
$string['flow_quiz_startbutton'] = 'Start quiz';
$string['flow_quiz_stop'] = 'Please end the quiz here without another question and sum up which topics I seemed confident in and which I did not.';
$string['followup_actions'] = 'Continue from this answer';
$string['followup_detail'] = 'Please explain that in more detail.';
$string['followup_example'] = 'Please give me an example of this.';
$string['followup_quizme'] = 'Please quiz me on this.';
$string['followup_regenerate'] = 'Please answer my last question again.';
$string['followup_simpler'] = 'Please explain that more simply.';
$string['followups_explain_1'] = 'Can you give me an everyday example?';
$string['followups_explain_2'] = 'What is the most important point here?';
$string['followups_explain_3'] = 'How does this relate to the course topic?';
$string['followups_hint_1'] = 'Can you give me another hint?';
$string['followups_hint_2'] = 'What is the next step?';
$string['followups_hint_3'] = 'How can I tell whether I am on the right track?';
$string['followups_label'] = 'Suggested follow-up questions';
$string['followups_more'] = 'More suggestions';
$string['followups_quiz_1'] = 'Ask me another question about this.';
$string['followups_quiz_2'] = 'Please make the next question a little harder.';
$string['followups_quiz_3'] = 'Please make the next question a little easier.';
$string['footermode_custom'] = 'Show custom text';
$string['footermode_default'] = 'Show "Powered by eLeDia.ai"';
$string['footermode_none'] = 'Hide the footer (white-label)';
$string['groundedbadge'] = 'Source based';
$string['groundedbadge_title'] = 'This answer cites sources from the knowledge base.';
$string['health_configure'] = 'Settings';
$string['health_lastfailure'] = 'Most recent failure';
$string['health_lastfailure_detail'] = '{$a->when}, during {$a->phase}: {$a->detail}';
$string['health_privacytext'] = 'Privacy notice';
$string['health_privacytext_missing'] = 'No notice is set. The chat still runs, but the site does not tell learners where their text goes.';
$string['health_surfaces'] = 'Where the tutor answers';
$string['health_surfaces_off'] = 'Both course chat and global chat are off, so the tutor answers nowhere.';
$string['health_surfaces_on'] = 'At least one of course chat and global chat is on.';
$string['history'] = 'Conversation history';
$string['history_found'] = 'Conversations found: {$a}';
$string['history_group_older'] = 'Older';
$string['history_group_today'] = 'Today';
$string['history_group_week'] = 'Last 7 days';
$string['history_group_yesterday'] = 'Yesterday';
$string['history_nomatch'] = 'No conversation matches your search.';
$string['history_renamed'] = 'Title saved.';
$string['history_renamehint'] = 'Enter saves, Escape cancels. An empty title brings back the first question.';
$string['history_resetsearch'] = 'Reset search';
$string['history_search'] = 'Search conversations';
$string['history_titlelabel'] = 'Conversation title';
$string['inputplaceholder'] = 'Ask a question…';
$string['instance_preview_frame'] = 'Preview of this tutor as learners see it in the course; nothing can be sent';
$string['instance_preview_heading'] = 'Live preview';
$string['instance_preview_toggle'] = 'Minimise or restore the preview';
$string['instance_shell_edit_link'] = 'Edit in Plugin Shell';
$string['instance_shell_intro'] = 'Set up the tutor of this block: name and picture, greeting, suggested questions, answer source and answer style. Empty fields follow the site settings. Everything else the administration allows you to change is in the expert mode below.';
$string['instance_shell_siteadmin_link'] = 'Site-wide tutor settings';
$string['instance_shell_tagline'] = '{$a->section} ({$a->course})';
$string['instance_shell_title'] = 'Edit block instance';
$string['instancetutor_applyheading'] = 'Apply a ready-made tutor';
$string['instancetutor_applyhelp'] = 'Replace this block\'s look and persona with one of the site\'s ready-made tutors. Only the settings your administrator allows are changed.';
$string['instancetutor_exportbtn'] = 'Export this tutor';
$string['instancetutor_exporthelp'] = 'Download this block\'s current tutor (design, persona and images) as a file you can import elsewhere.';
$string['instancetutor_intro'] = 'Export this tutor\'s design and persona as a file to reuse elsewhere, import a tutor file onto this block, or apply one of the site\'s ready-made tutors. Only the settings your administrator has made available are affected.';
$string['instancetutor_link'] = 'Import / export this tutor…';
$string['instancetutor_title'] = 'Tutor design — import / export';
$string['launch'] = 'Open eLeDia.ai | AI Tutor';
$string['launcherstyle_compact'] = 'Compact row';
$string['launcherstyle_fab'] = 'Floating button (bottom corner)';
$string['launcherstyle_fablabel'] = 'Floating button with label (bottom corner)';
$string['launcherstyle_pill'] = 'Pill (outline)';
$string['launcherstyle_solid'] = 'Solid (accent-filled)';
$string['llmonly_banner'] = 'General knowledge mode — answers are not based on your course materials.';
$string['llmonly_unavailable'] = 'The eLeDia.ai Tutor is not available in this course yet: it has no knowledge base, and general-knowledge answers are disabled on this site.';
$string['loglevel_errors'] = 'Errors only';
$string['loglevel_normal'] = 'Normal';
$string['loglevel_verbose'] = 'Verbose';
$string['ltm_off_confirm'] = 'Everything the tutor has remembered about you is deleted for good. This cannot be undone, and switching it on again brings nothing back. Your conversations are kept. Switch off anyway?';
$string['ltm_off_confirm_title'] = 'Switch off long-term memory?';
$string['ltm_off_confirmbutton'] = 'Switch off and delete';
$string['ltm_off_lookfirst'] = 'Look first';
$string['ltm_optin'] = 'Allow the tutor to remember information across conversations (long-term memory)';
$string['ltm_saved'] = 'Preference saved.';
$string['managetutors'] = 'Tutors';
$string['managetutors_admin'] = 'eLeDia.ai | AI Tutor: Manage tutors';
$string['managetutors_intro'] = 'Manage tutors: apply a preset or a saved tutor to the whole site, create and edit your own tutor designs, and import or export tutors (settings + images) as a bundle. Each block instance can also be given its own tutor below.';
$string['memory_category_background'] = 'About you';
$string['memory_category_knowledge'] = 'What you already know';
$string['memory_category_other'] = 'Asked to remember';
$string['memory_category_preference'] = 'How you like your answers';
$string['memory_menu'] = 'Memory';
$string['memory_note_moodle'] = 'Changed in Moodle';
$string['memory_note_open'] = 'Left open';
$string['memory_note_workedon'] = 'Worked on';
$string['memory_session_coursegone'] = 'A course that no longer exists';
$string['memory_session_nocourse'] = 'Without a course';
$string['memory_view_empty'] = 'Nothing is stored.';
$string['memory_view_error'] = 'What the tutor has remembered could not be loaded. Please try again later.';
$string['memory_view_intro'] = 'This is what the tutor service holds about you as long-term memory. It is read for you now and not stored in Moodle.';
$string['memory_view_memories'] = 'Remembered about you';
$string['memory_view_more'] = 'Show more';
$string['memory_view_open'] = 'See what the tutor has remembered about me';
$string['memory_view_readonly'] = 'Something wrong? Tell the tutor in a conversation and it corrects the memory. A conversation note goes when you delete that conversation. Switching long-term memory off, or "Delete all my tutor data", removes everything.';
$string['memory_view_sessions'] = 'Notes on your conversations';
$string['memory_view_sessions_note'] = 'The tutor writes these notes for itself, in English; names and terms stay as they came up.';
$string['memory_view_title'] = 'What the tutor has remembered about me';
$string['memory_view_unavailable'] = 'The tutor service connected here cannot show its long-term memory.';
$string['messagelabel'] = 'Your message to the tutor';
$string['messageprovider:nudge'] = 'Hints from the tutor (pilot)';
$string['metrics_abandonpct'] = 'Conversations ended after the first answer';
$string['metrics_askerspermonth'] = 'Active askers per month';
$string['metrics_col_metric'] = 'Metric';
$string['metrics_col_value'] = 'Value';
$string['metrics_errorpct'] = 'Error and refusal rate';
$string['metrics_feedbackcount'] = 'Feedback on answers';
$string['metrics_feedbackhelpfulpct'] = 'Feedback: helpful';
$string['metrics_followuppct'] = 'Follow-up question within 30 minutes';
$string['metrics_groundedpct'] = 'Answers based on course material';
$string['metrics_heading_turns'] = 'Questions and answers';
$string['metrics_heading_usage'] = 'Use of the offers';
$string['metrics_insights_note'] = 'Answers based on course material and follow-up questions are read from the course insights of the AI suite and include every conversation of the suite in this scope.';
$string['metrics_intro'] = 'How the tutor is used, counted without names. The view sets no target values.';
$string['metrics_latencymedian'] = 'Response time (median)';
$string['metrics_latencyp95'] = 'Response time (95th percentile)';
$string['metrics_ms'] = '{$a} ms';
$string['metrics_nodata'] = 'No data';
$string['metrics_percent'] = '{$a} %';
$string['metrics_questionsperconversation'] = 'Questions per conversation';
$string['metrics_retention'] = 'Data older than {$a} days is deleted after the retention period of the AI suite core and is not included.';
$string['metrics_retention_none'] = 'The AI suite core keeps the data without a time limit.';
$string['metrics_scope_label'] = 'Scope';
$string['metrics_scope_site'] = 'Whole site';
$string['metrics_smallnumber'] = 'Fewer than {$a} different persons used the tutor in this period. To protect them, no values are shown.';
$string['metrics_title'] = 'Tutor metrics';
$string['metrics_usage_action'] = 'Answer action used';
$string['metrics_usage_cardquestion'] = 'Question of the block card chosen';
$string['metrics_usage_explain'] = '"Explain this to me" used';
$string['metrics_usage_export'] = 'Conversation exported';
$string['metrics_usage_feedback'] = 'Feedback given';
$string['metrics_usage_flowabort_hints'] = 'Hints in steps left early';
$string['metrics_usage_flowabort_quiz'] = 'Quiz ended early';
$string['metrics_usage_flowend_hints'] = 'Hints in steps completed';
$string['metrics_usage_flowend_quiz'] = 'Quiz completed';
$string['metrics_usage_flowstart_hints'] = 'Hints in steps started';
$string['metrics_usage_flowstart_quiz'] = 'Quiz started';
$string['metrics_usage_followup'] = 'Suggested follow-up question chosen';
$string['metrics_usage_nudgeclick'] = 'Link of a proactive hint followed';
$string['metrics_usage_open'] = 'Tutor opened';
$string['metrics_usage_source'] = 'Source opened';
$string['metrics_usage_starter'] = 'Suggested question chosen';
$string['metrics_usage_style'] = 'Answer style changed';
$string['metrics_window'] = 'Last {$a} days';
$string['metrics_window_label'] = 'Period';
$string['multilang_desc'] = 'Multilingual text is possible: each language in a block of its own, e.g. <code>&lt;span lang="de" class="multilang"&gt;Hallo!&lt;/span&gt;&lt;span lang="en" class="multilang"&gt;Hello!&lt;/span&gt;</code> or, with "Multi-Language Content (v2)", <code>&#123;mlang de&#125;Hallo!&#123;mlang&#125;&#123;mlang en&#125;Hello!&#123;mlang&#125;</code>. Each person sees the text in their Moodle language, and the AI model receives only that one. For prompt starters, each question goes on a line of its own with its own language blocks.';
$string['multilang_filteroff'] = '<strong>No language filter is currently switched on on this site</strong>, so all blocks would be shown. Switch on the filter "Multi-language content" under <a href="{$a}">Manage filters</a>.';
$string['multilang_filteron'] = 'A language filter is switched on on this site.';
$string['multilanghint'] = 'Multilingual text';
$string['multilanghint_help'] = 'This text can be provided in several languages. Each person then sees it in the language they have set in Moodle. The AI model also receives only that language.

Write each language in a block of its own, one directly after the other:

`<span lang="de" class="multilang">Hallo! Wie kann ich helfen?</span><span lang="en" class="multilang">Hello! How can I help?</span>`

For prompt starters, each question goes on a line of its own with its own language blocks.

If the add-on "Multi-Language Content (v2)" is installed, the shorter form &#123;mlang de&#125;Hallo!&#123;mlang&#125;&#123;mlang en&#125;Hello!&#123;mlang&#125; works as well.

Requirement: the filter "Multi-language content" or "Multi-Language Content (v2)" is switched on under Site administration > Plugins > Filters > Manage filters. "Filter all strings" does not need to be enabled. If the block for a language is missing, Moodle shows the block of the default language or the first block.';
$string['nav_aisources'] = 'AI Sources';
$string['nav_back_to_course'] = 'Back to course';
$string['nav_configuration'] = 'Dashboard';
$string['nav_elediamcp'] = 'MCP';
$string['nav_instance_mcp'] = 'MCP tokens';
$string['nav_instance_tutor'] = 'Tutor';
$string['nav_label'] = 'eLeDia.ai | AI Tutor sections';
$string['nav_literag'] = 'LiteRAG';
$string['nav_preview'] = 'Preview';
$string['nav_settings'] = 'Settings';
$string['nav_tutors'] = 'Tutors';
$string['newconversation'] = 'New conversation';
$string['newstarted'] = 'Started a new conversation.';
$string['nohistory'] = 'You have no saved conversations yet.';
$string['nohistorytool'] = 'Loading earlier messages is not available for this tutor.';
$string['notenabledincourse'] = 'The tutor is not enabled in this course. Teachers enable it by adding the eLeDia.ai | AI Tutor block to the course.';
$string['nudge_ask'] = 'Ask the tutor about it';
$string['nudge_deadline_approaching_body'] = '"{$a->name}" in the course {$a->course} is due on {$a->date}, and you have not submitted anything yet. A good next step: open the activity today and start with the first part. The tutor can help you get started.';
$string['nudge_deadline_approaching_question'] = 'How do I best get started with "{$a}"?';
$string['nudge_deadline_approaching_subject'] = 'Due soon: {$a->name}';
$string['nudge_footer'] = 'You receive this hint because your course takes part in a pilot of proactive hints from the tutor. To stop them, turn off "{$a}" in your notification preferences.';
$string['nudge_notfound'] = 'This hint does not exist or was not sent to you.';
$string['nudge_occasion_deadline_approaching'] = 'Due soon';
$string['nudge_occasion_unanswered_forum'] = 'Forum question unanswered';
$string['nudge_open_deadline_approaching'] = 'Open the activity';
$string['nudge_open_unanswered_forum'] = 'Open the discussion';
$string['nudge_preferences'] = 'Notification preferences';
$string['nudge_unanswered_forum_body'] = 'Nobody has replied to your question "{$a->name}" in the course {$a->course} for two days. A good next step: ask the tutor; it may already be able to help, and you can add what you find out to the discussion.';
$string['nudge_unanswered_forum_question'] = 'Can you help me with my forum question "{$a}"?';
$string['nudge_unanswered_forum_subject'] = 'Your forum question is still open: {$a->name}';
$string['origin_ai'] = 'AI';
$string['origin_check'] = 'Check origin';
$string['origin_general'] = 'general knowledge of the language model';
$string['origin_grounded'] = 'from {$a} course sources';
$string['origin_grounded_none'] = 'from the course material';
$string['origin_grounded_one'] = 'from 1 course source';
$string['origin_kind_course'] = 'Course source';
$string['origin_kind_moodle'] = 'Moodle data';
$string['origin_mcp'] = 'with Moodle data';
$string['origin_moodle_desc'] = 'The tutor looked up information in Moodle for you, such as dates, activities or grades. Such data has no passage to quote.';
$string['origin_moodle_title'] = 'Looked up in Moodle';
$string['origin_open'] = 'Open';
$string['origin_quote'] = 'Quote from the source';
$string['origin_record'] = 'View provenance record';
$string['origin_sources'] = 'Sources of this answer';
$string['pluginname'] = 'eLeDia.ai | AI Tutor';
$string['poweredby'] = 'Powered by eLeDia.ai';
$string['preset_contrast'] = 'High contrast';
$string['preset_default'] = 'eLeDia (default)';
$string['preset_forest'] = 'Forest (green)';
$string['preset_hal'] = 'HAL 9000';
$string['preset_midnight'] = 'Midnight (dark)';
$string['preview_bot_msg'] = 'In APA style, cite sources in text like <code>(Smith, 2024)</code>, then list the full reference under <strong>References</strong>.';
$string['preview_error_msg'] = 'The tutor could not reach the knowledge base just now. Please try again.';
$string['preview_learner_msg'] = 'How should I cite my sources in this essay?';
$string['preview_source_snippet'] = 'In-text citations use the author surname and the year of publication.';
$string['preview_source_title'] = 'Week 3 — Referencing guide';
$string['privacy:consent'] = 'eLeDia.ai Tutor confirmation of the privacy guidelines';
$string['privacy:diagnostics'] = 'eLeDia.ai Tutor diagnostics';
$string['privacy:feedback'] = 'Feedback on answers';
$string['privacy:metadata:block_elediaai_tutor_consent'] = 'Your documented acknowledgement of the tutor\'s privacy guidelines (confirmation on first use, if switched on). Removed automatically when your account is deleted.';
$string['privacy:metadata:block_elediaai_tutor_consent:timecreated'] = 'When the privacy guidelines were acknowledged.';
$string['privacy:metadata:block_elediaai_tutor_consent:userid'] = 'The user who acknowledged the privacy guidelines.';
$string['privacy:metadata:block_elediaai_tutor_diag'] = 'Short diagnostic entries for failed tutor calls for administrators; message contents, answers, API keys and tokens are not stored.';
$string['privacy:metadata:block_elediaai_tutor_diag:contextid'] = 'The context in which the failure happened.';
$string['privacy:metadata:block_elediaai_tutor_diag:courseid'] = 'The course in which the failure happened, if any.';
$string['privacy:metadata:block_elediaai_tutor_diag:detail'] = 'Redacted short technical detail about the failure.';
$string['privacy:metadata:block_elediaai_tutor_diag:errorcode'] = 'The Moodle error code or exception class.';
$string['privacy:metadata:block_elediaai_tutor_diag:phase'] = 'The processing step affected.';
$string['privacy:metadata:block_elediaai_tutor_diag:timecreated'] = 'When the failure was logged.';
$string['privacy:metadata:block_elediaai_tutor_diag:userid'] = 'The user whose tutor call failed.';
$string['privacy:metadata:block_elediaai_tutor_feedback'] = 'Feedback a person gave on single answers of the tutor: helpful or not helpful and, optionally, a reason from a fixed list, never free text. Teachers see it only aggregated and without names.';
$string['privacy:metadata:block_elediaai_tutor_feedback:blockinstanceid'] = 'The block instance the feedback was given in.';
$string['privacy:metadata:block_elediaai_tutor_feedback:contextid'] = 'The context of the conversation.';
$string['privacy:metadata:block_elediaai_tutor_feedback:courseid'] = 'The course of the conversation.';
$string['privacy:metadata:block_elediaai_tutor_feedback:messageid'] = 'The answer the feedback is about.';
$string['privacy:metadata:block_elediaai_tutor_feedback:rating'] = 'Helpful or not helpful.';
$string['privacy:metadata:block_elediaai_tutor_feedback:reason'] = 'The reason chosen with "not helpful", if any.';
$string['privacy:metadata:block_elediaai_tutor_feedback:threadid'] = 'The conversation.';
$string['privacy:metadata:block_elediaai_tutor_feedback:timecreated'] = 'When the feedback was given.';
$string['privacy:metadata:block_elediaai_tutor_feedback:timemodified'] = 'When the feedback was last changed.';
$string['privacy:metadata:block_elediaai_tutor_feedback:userid'] = 'The person who gave the feedback.';
$string['privacy:metadata:block_elediaai_tutor_nudgelog'] = 'The log of the proactive hints of the pilot: which hint was sent to whom and when, so that no hint is sent twice and the weekly limits hold. It holds no message text.';
$string['privacy:metadata:block_elediaai_tutor_nudgelog:blockinstanceid'] = 'The tutor instance that sent the hint.';
$string['privacy:metadata:block_elediaai_tutor_nudgelog:clicked'] = 'Whether the person followed the link of the hint.';
$string['privacy:metadata:block_elediaai_tutor_nudgelog:courseid'] = 'The course of the hint.';
$string['privacy:metadata:block_elediaai_tutor_nudgelog:objectid'] = 'The activity or forum discussion the hint was about.';
$string['privacy:metadata:block_elediaai_tutor_nudgelog:occasion'] = 'The occasion of the hint: due soon or forum question unanswered.';
$string['privacy:metadata:block_elediaai_tutor_nudgelog:timecreated'] = 'When the hint was sent.';
$string['privacy:metadata:block_elediaai_tutor_nudgelog:userid'] = 'The person the hint was sent to.';
$string['privacy:metadata:block_elediaai_tutor_usage'] = 'Pseudonymous count of tutor actions (opening the tutor, a suggested question, a source, an answer style) for the tutor metrics. Stored without user id or name and without a time finer than the day; the key is a salted pseudonym that no surface resolves. Kept as long as the suite\'s turn log (by default 90 days). Not exported or deleted per person, because no row can be attributed to a person.';
$string['privacy:metadata:block_elediaai_tutor_usage:askerkey'] = 'Salted pseudonym of the person, never displayed; used only to count different persons.';
$string['privacy:metadata:block_elediaai_tutor_usage:blockinstanceid'] = 'The tutor block the action happened in, if any.';
$string['privacy:metadata:block_elediaai_tutor_usage:courseid'] = 'The course the action happened in, if any.';
$string['privacy:metadata:block_elediaai_tutor_usage:daystart'] = 'The day of the action, without a time of day.';
$string['privacy:metadata:block_elediaai_tutor_usage:eventname'] = 'What was counted (opening, suggested question, source, answer style).';
$string['privacy:metadata:block_elediaai_tutor_usage:eventvalue'] = 'An optional short value such as the chosen answer style; never free text.';
$string['privacy:metadata:core_ai'] = 'The AI analysis of the course questions is generated through Moodle\'s AI subsystem by the AI provider the site has set up for text generation. It sends the course\'s topics and a sample of anonymised learner questions, never names; Moodle records the request with the teacher\'s user id, the prompt and the generated text in its AI action log.';
$string['privacy:metadata:core_message'] = 'The proactive hints of the pilot are sent as Moodle notifications.';
$string['privacy:metadata:preference:ltm'] = 'Whether the user has opted in to the tutor\'s long-term memory.';
$string['privacy:metadata:rag_server'] = 'To answer your questions, messages are sent to the external RAG/Tutor server, which stores the full conversation according to its own policy.';
$string['privacy:metadata:rag_server:conversationid'] = 'The conversation identifier, to maintain context across turns.';
$string['privacy:metadata:rag_server:courseid'] = 'The course context, when provided.';
$string['privacy:metadata:rag_server:message'] = 'The message text you send to the tutor.';
$string['privacy:metadata:rag_server:rating'] = 'Your rating of an answer (helpful, not helpful, or taken back), with the identifier of the answer it is about.';
$string['privacy:metadata:rag_server:reason'] = 'The reason you picked for "not helpful", if any.';
$string['privacy:metadata:rag_server:userid'] = 'Your Moodle user identity (via a user-scoped token) so the tutor can act on your behalf.';
$string['privacy:nudges'] = 'Proactive hints';
$string['privacy:questions'] = 'eLeDia.ai Tutor questions';
$string['privacy_accuracy_body'] = 'The tutor generates answers using artificial intelligence. Answers can be incomplete or incorrect — always check important information against your course materials or ask your teacher.';
$string['privacy_accuracy_title'] = 'AI answers can be wrong';
$string['privacy_deletion_body'] = 'You can delete your tutor conversations at any time using the button below. This removes your conversations, the pseudonymised questions, your acknowledgement, the message count and the tutor\'s access key for you. Where the tutor service supports remote deletion, your transcripts are deleted there as well; otherwise they remain subject to that service\'s retention policy – contact your administrator if you need them removed. The record that AI answers were given to you and the site\'s usage accounting are kept; they are anonymised or removed after the period your administrator has set.';
$string['privacy_deletion_title'] = 'Deleting your data';
$string['privacy_intro'] = 'How the eLeDia.ai Tutor handles your data.';
$string['privacy_ltm_body'] = 'If you opt in below, a tutor service that supports it may remember helpful facts across conversations to personalise its support. It is switched off by default and is only used after you opt in. Deleting your data below also removes what was remembered.';
$string['privacy_ltm_title'] = 'Long-term memory (optional)';
$string['privacy_more'] = 'Learn more';
$string['privacy_sent_body'] = 'Your message, the course context (when available) and your Moodle identity (via a short-lived, user-scoped token) are sent to the external tutor service so it can answer on your behalf. The tutor can only access what you yourself are allowed to see in Moodle.';
$string['privacy_sent_title'] = 'What is sent when you chat';
$string['privacy_short'] = 'The tutor answers with artificial intelligence, and its answers can be wrong. Your message and the course context go to the tutor service, and Moodle keeps your conversations so that you can continue them. You can switch on long-term memory and delete your data below.';
$string['privacy_storage_body'] = 'Moodle stores your conversations in full – your messages and the tutor\'s answers – so that you can continue them later, together with the time you acknowledged these guidelines and a daily message count. When the tutor answers through LiteRAG on this site, LiteRAG keeps its own copy of the conversation and a search log. In addition, the AI suite records each question and answer without your name, under a pseudonym, for course reports, and keeps a record that an AI answer was given to you, as the EU AI Act requires. If an external tutor service answers, it stores the conversation under its own retention policy. How long each of these is kept is set by your site administrator.';
$string['privacy_storage_title'] = 'What is stored';
$string['privacyguidelines'] = 'Privacy guidelines';
$string['quizlock_inherit'] = 'As set in the chat engine';
$string['quizlock_off'] = 'Do not lock';
$string['quizlock_on'] = 'Lock';
$string['ragmode_grounded'] = 'Grounded in course materials';
$string['ragmode_llmonly'] = 'General knowledge (LLM only)';
$string['reg_allowstylechange'] = 'Allow style change';
$string['reg_allowstylechange_desc'] = 'Whether learners may switch the answer style.';
$string['reg_answerstyle'] = 'Default answer style';
$string['reg_answerstyle_desc'] = 'The pedagogical style the tutor starts in.';
$string['reg_avatar'] = 'Conversation avatar';
$string['reg_avatar_desc'] = 'Avatar shown next to the tutor\'s messages. Falls back to the logo.';
$string['reg_brandaccent'] = 'Accent colour';
$string['reg_brandaccent_desc'] = 'Primary colour for buttons, links and the header.';
$string['reg_brandbotbubble'] = 'Tutor bubble colour';
$string['reg_brandbotbubble_desc'] = 'Background of the tutor\'s message bubbles.';
$string['reg_brandbubble'] = 'Learner bubble colour';
$string['reg_brandbubble_desc'] = 'Background of the learner\'s message bubbles.';
$string['reg_brandfont'] = 'Font family';
$string['reg_brandfont_desc'] = 'The font used throughout the tutor. Pick a ready-made font; "System" matches the visitor\'s own device.';
$string['reg_brandiconhover'] = 'Icon hover wash';
$string['reg_brandiconhover_desc'] = 'The shading shown behind a header icon button when you hover it. Example: a faint grey on light designs, a faint white on dark ones.';
$string['reg_brandsurface'] = 'Conversation background';
$string['reg_brandsurface_desc'] = 'Background tint of the conversation area.';
$string['reg_briefingenabled'] = 'Show briefing button';
$string['reg_briefingenabled_desc'] = 'Show a highlighted briefing chip on the Dashboard that asks the tutor for a personal daily briefing.';
$string['reg_briefingprompt'] = 'Briefing prompt';
$string['reg_briefingprompt_desc'] = 'The message the briefing button sends. Leave empty for the built-in default.';
$string['reg_coursescope'] = 'Knowledge base';
$string['reg_coursescope_desc'] = 'The course categories and courses this tutor may answer from. A category includes everything below it, including courses added later. Leave empty and the tutor searches the course it sits in.

This narrows, it never widens: a learner is only ever answered from courses they are enrolled in and that have been indexed. A tutor with no course — dashboard, or course context switched off — searches every course the person asking is enrolled in; once something is chosen here, only that choice applies. The site front page is a course and is treated as one.';
$string['reg_coursescope_help'] = 'Decides which material this tutor may answer from. With nothing chosen it searches the course it sits in.

**What is actually searched**

The course the tutor sits in — **plus** the courses chosen here, but only those the person asking is enrolled in **and** that are indexed.

**In a course: its own course first, the rest on request**

When the tutor sits in a course, it searches only there first. If it finds nothing that fits, it offers to search the other courses of the knowledge base too — and does so only once the person agrees. The knowledge base therefore says where the tutor *may* turn; its own course comes first. Without a course, on the dashboard for instance, there is no such extra round: the whole set is always searched.

The selection is a wish, **not a permission**: it narrows, it never widens. Choose a course somebody is not enrolled in and it stays silent for them. You cannot hand anybody access to material by accident.

**Course categories**

A category includes everything below it, subcategories and courses created in it later included, so the selection does not need tending when a course is added. It is resolved afresh for every question.

**Indexed material**

A course is only searchable once it has been taken into the knowledge sources and indexed. A course without an index does not exist for the tutor — you can select it, but no answer will come from it. That is why the line under the field says how many of the chosen courses are indexed; it describes the saved state and counts again after you save.

**Without a course the selection decides on its own**

A tutor with no course — on the dashboard, or with the course context switched off — searches every course the person asking is enrolled in; if they are enrolled nowhere, the courses they opened most recently and may still read. **As soon as something is chosen here, only that choice applies** (still intersected with the enrolments). That is exactly how a tutor for a named set of courses is built: course context off, knowledge base set.

The site front page is no exception: in Moodle it is a course and is treated as one. Only surfaces with no course at all — the dashboard above all — fall under the rule above.

If a selection is set and the person asking is enrolled in none of the chosen courses, the tutor answers without course material. It does **not** fall back to that person\'s own courses; that would be the opposite of what the selection is for.

**What you may choose as a teacher**

Only courses you teach yourself, and categories in which you may manage courses. Anything else is rejected by name when you save. Whoever administers the site chooses freely.

**Leaving it empty**

An empty selection means "as the site has it". It inherits the knowledge base from the site settings; if nothing is set there either, the course the tutor sits in is all there is. There is no way to choose "no material at all" — the answer mode "model only" is for that.

**Limit**

Only a limited number of courses goes to the search per question; the number comes from the backend and is set in the chat engine settings. Because the enrolments are applied before anything is counted, a large category is harmless as long as the person asking is in few of its courses. If it does grow beyond the limit, the list is cut, not dropped: the course the tutor sits in always stays, the remaining room goes to the courses the person asking opened most recently. More individual courses than that number cannot be saved at all.';
$string['reg_dashboardenabled'] = 'Dashboard hero mode';
$string['reg_dashboardenabled_desc'] = 'Show the greeting hero variant when the block is placed on the Dashboard (/my/).';
$string['reg_dashboardgreeting'] = 'Dashboard greeting';
$string['reg_dashboardgreeting_desc'] = 'The headline shown above the chat on the Dashboard. {firstname} is replaced with the user\'s first name. Leave empty for the built-in default.';
$string['reg_dashboardgreetingenabled'] = 'Show the dashboard greeting';
$string['reg_dashboardgreetingenabled_desc'] = 'Off shows the brand logo above the chat instead of a headline. Switch it off for a quieter dashboard.';
$string['reg_displaymode'] = 'Display mode';
$string['reg_displaymode_desc'] = 'How the widget is presented.';
$string['reg_followupaction_detail'] = 'Action "More detail"';
$string['reg_followupaction_detail_desc'] = 'Offer "More detail" under the newest answer: asks for a more detailed explanation.';
$string['reg_followupaction_example'] = 'Action "Example"';
$string['reg_followupaction_example_desc'] = 'Offer "Example" under the newest answer: asks for an example.';
$string['reg_followupaction_quizme'] = 'Action "Quiz me on this"';
$string['reg_followupaction_quizme_desc'] = 'Offer "Quiz me on this" under the newest answer: asks for practice questions on the answer or starts the guided quiz.';
$string['reg_followupaction_regenerate'] = 'Action "Answer again"';
$string['reg_followupaction_regenerate_desc'] = 'Offer "Answer again" under the newest answer: asks for a new answer to the last question.';
$string['reg_followupaction_simpler'] = 'Action "Simpler"';
$string['reg_followupaction_simpler_desc'] = 'Offer "Simpler" under the newest answer: asks for a simpler explanation.';
$string['reg_followupactions'] = 'Answer actions';
$string['reg_followupactions_desc'] = 'Show the actions under the newest answer ("Simpler", "More detail", "Example", "Quiz me on this", "Answer again"). Off: none of them is shown, whatever is chosen for the single actions below. "Copy" and the feedback stay on every answer.';
$string['reg_followupactions_help'] = 'The actions under the newest answer send a fixed request in the learner\'s name, for example "Please explain that more simply.". Switched off, none of them is shown and the tutor ignores such a request. Which of the actions are offered is set one by one. "Copy", the feedback and the offer to practise in a self-study quiz are not affected.';
$string['reg_followupquestions'] = 'Suggested follow-up questions';
$string['reg_followupquestions_desc'] = 'Show suggested follow-up questions under the newest answer, matching the answer style. Off: none are shown, including your own questions below.';
$string['reg_followupquestions_explain'] = 'Own follow-up questions (Explain)';
$string['reg_followupquestions_explain_desc'] = 'One question per line, at most six; two are in view, the others behind "More suggestions". They replace the built-in questions of the answer style "Explain". Empty: the built-in questions apply.';
$string['reg_followupquestions_help'] = 'Under the newest answer the tutor suggests questions to continue with; a click sends the question in the learner\'s name. Switched off, no questions are suggested. For each answer style you can enter your own questions, one per line; they replace the built-in ones.';
$string['reg_followupquestions_hint'] = 'Own follow-up questions (Hints only)';
$string['reg_followupquestions_hint_desc'] = 'One question per line, at most six; two are in view, the others behind "More suggestions". They replace the built-in questions of the answer style "Hints only". Empty: the built-in questions apply.';
$string['reg_followupquestions_quiz'] = 'Own follow-up questions (Quiz me)';
$string['reg_followupquestions_quiz_desc'] = 'One question per line, at most six; two are in view, the others behind "More suggestions". They replace the built-in questions of the answer style "Quiz me". Empty: the built-in questions apply.';
$string['reg_font_classic'] = 'Classic (Arial)';
$string['reg_font_inter'] = 'Inter (modern sans-serif)';
$string['reg_font_mono'] = 'Monospace';
$string['reg_font_rounded'] = 'Rounded (Trebuchet)';
$string['reg_font_serif'] = 'Serif (Georgia)';
$string['reg_font_system'] = 'System default';
$string['reg_footermode'] = 'Footer';
$string['reg_footermode_desc'] = 'What the conversation footer shows.';
$string['reg_footertext'] = 'Footer text';
$string['reg_footertext_desc'] = 'Custom footer text (used when the footer is set to custom).';
$string['reg_historyenabled'] = 'Conversation history';
$string['reg_historyenabled_desc'] = 'Whether learners can browse and resume past conversations.';
$string['reg_launcherstyle'] = 'Launcher style';
$string['reg_launcherstyle_desc'] = 'The style of the button that opens the chat.';
$string['reg_launchlabel'] = 'Launcher label';
$string['reg_launchlabel_desc'] = 'Text on the launcher button.';
$string['reg_logo'] = 'Tutor logo';
$string['reg_logo_desc'] = 'Logo shown in the header and on the launcher.';
$string['reg_nudging'] = 'Proactive hints in this course (pilot)';
$string['reg_nudging_help'] = 'Sends learners in this course a few hints as notifications: when an activity is due soon and they have not submitted anything, and when nobody has replied to their own forum question for two days. Each hint names a next step and links to the tutor with a prepared question. At most a few hints per person and week; everyone can turn them off in their notification preferences. The texts come from fixed templates, without AI and without anything from conversations.';
$string['reg_opt_blueglow'] = 'Blue glow';
$string['reg_opt_comfortable'] = 'Comfortable';
$string['reg_opt_compact'] = 'Compact';
$string['reg_opt_cosy'] = 'Cosy';
$string['reg_opt_current'] = 'Current ({$a})';
$string['reg_opt_darkstrong'] = 'Strong (dark background)';
$string['reg_opt_darksubtle'] = 'Subtle (dark background)';
$string['reg_opt_default'] = 'Default';
$string['reg_opt_far'] = 'Further from the edge';
$string['reg_opt_high'] = 'High';
$string['reg_opt_highest'] = 'Highest';
$string['reg_opt_large'] = 'Large';
$string['reg_opt_lightstrong'] = 'Strong (light background)';
$string['reg_opt_lightsubtle'] = 'Subtle (light background)';
$string['reg_opt_medium'] = 'Medium';
$string['reg_opt_near'] = 'Near the edge';
$string['reg_opt_none'] = 'None';
$string['reg_opt_normal'] = 'Normal';
$string['reg_opt_pill'] = 'Pill (fully rounded)';
$string['reg_opt_redglow'] = 'Red glow';
$string['reg_opt_round'] = 'Round';
$string['reg_opt_small'] = 'Small';
$string['reg_opt_soft'] = 'Soft';
$string['reg_opt_softglow'] = 'Soft glow';
$string['reg_opt_spacious'] = 'Spacious';
$string['reg_opt_strong'] = 'Strong';
$string['reg_opt_subtle'] = 'Subtle';
$string['reg_persona'] = 'Persona name';
$string['reg_persona_audience'] = 'Audience';
$string['reg_persona_audience_desc'] = 'Who the tutor is helping, e.g. "first-year undergraduates".';
$string['reg_persona_desc'] = 'The name the tutor goes by (shown in the header and sent to the assistant).';
$string['reg_persona_instructions'] = 'Custom instructions';
$string['reg_persona_instructions_desc'] = 'Free-text guidance for the tutor\'s voice and behaviour. Never include secrets; this is sent to the assistant as system-prompt guidance and cannot override safety, the answer style or grounding rules.';
$string['reg_persona_role'] = 'Role';
$string['reg_persona_role_desc'] = 'What the tutor is, e.g. "a patient maths tutor". Sent to the assistant as persona guidance.';
$string['reg_persona_tone'] = 'Tone';
$string['reg_persona_tone_desc'] = 'How the tutor should sound, e.g. "warm and encouraging".';
$string['reg_promptstarters'] = 'Suggested questions';
$string['reg_promptstarters_desc'] = 'Suggested prompts, one per line (up to six shown). Formats: "action | fa-icon | Label | Prompt", "Label | Prompt" or just the question itself. A leading "action" makes the tutor use its Moodle tools without searching the course materials; "knowledge" forces materials-only answers.';
$string['reg_promptstarters_manager'] = 'Prompt starters (managers)';
$string['reg_promptstarters_manager_desc'] = 'Shown on the Dashboard to users who manage courses; one per line ("fa-icon | Label | Prompt"). Empty: the teacher list applies, then the built-in defaults.';
$string['reg_promptstarters_student'] = 'Prompt starters (students)';
$string['reg_promptstarters_student_desc'] = 'On the dashboard for learners; one per line ("fa-icon | Label | Prompt"). Empty: the built-in learner pills apply. The general prompt starters are not used on the dashboard.';
$string['reg_promptstarters_teacher'] = 'Prompt starters (teachers)';
$string['reg_promptstarters_teacher_desc'] = 'Shown on the Dashboard to teachers; one per line ("fa-icon | Label | Prompt"). Empty: the built-in defaults apply.';
$string['reg_quizlock'] = 'Lock during quizzes';
$string['reg_quizlock_desc'] = 'Whether the tutor refuses messages while the learner has a quiz attempt open, in any course. "As set in the chat engine" follows the site setting "Lock the chat during quizzes" of the chat engine. Teachers are exempt through the capability local/elediaai_chatengine:bypassquizlock. On the pages of a running quiz attempt the tutor is only shown when "Do not lock" is chosen explicitly.';
$string['reg_quizlock_help'] = 'Whether this tutor refuses messages while the learner has a quiz attempt open. Any open attempt counts, in any course; the tutor names the quiz instead of answering. Previews and quizzes the learner can no longer reach do not count, and teachers are exempt.

* **Use site default**: what the tutor\'s site settings say, by default the chat engine\'s setting.
* **As set in the chat engine**: the site setting "Lock the chat during quizzes".
* **Lock** / **Do not lock**: for this tutor, whatever the site says.

On the pages of a running quiz attempt ("Attempt" and "Summary") the tutor is only shown when **Do not lock** is chosen here explicitly. With any other value, including "As set in the chat engine", it does not appear there. In the secure quiz window and in Safe Exam Browser it never appears.';
$string['reg_tok_accentcontrast'] = 'Text on accent';
$string['reg_tok_accentcontrast_desc'] = 'Text/icon colour shown on top of the accent colour (e.g. button labels).';
$string['reg_tok_accentdark'] = 'Accent (hover/pressed)';
$string['reg_tok_accentdark_desc'] = 'The darker accent shade used on hover and pressed states.';
$string['reg_tok_assistantbg'] = 'Input background';
$string['reg_tok_assistantbg_desc'] = 'Background colour of the message input box.';
$string['reg_tok_assistantfg'] = 'Input text';
$string['reg_tok_assistantfg_desc'] = 'Text colour in the message input box.';
$string['reg_tok_avatarglow'] = 'Avatar glow';
$string['reg_tok_avatarglow_desc'] = 'The glow around the tutor avatar. Example: "Red glow" gives HAL its glowing eye.';
$string['reg_tok_backdrop'] = 'Dialog backdrop';
$string['reg_tok_backdrop_desc'] = 'The dimming behind the chat when it opens as a pop-up dialog. Example: Strong for a darker, more focused backdrop.';
$string['reg_tok_botfg'] = 'Tutor message text';
$string['reg_tok_botfg_desc'] = 'Text colour inside the tutor\'s message bubbles.';
$string['reg_tok_brand'] = 'Brand highlight';
$string['reg_tok_brand_desc'] = 'A secondary brand colour used sparingly (e.g. the logo mark).';
$string['reg_tok_bubbleheading'] = 'Headings inside answers';
$string['reg_tok_bubbleheading_desc'] = 'Size of a heading within an answer, relative to the text size (for example 1.125em). An answer is spoken text; a heading in one is a step, not a headline.';
$string['reg_tok_bubbleleading'] = 'Conversation line spacing';
$string['reg_tok_bubbleleading_desc'] = 'Line height as a ratio of the font size (for example 1.6). Larger values open up longer answers.';
$string['reg_tok_bubbleradius'] = 'Bubble roundness';
$string['reg_tok_bubbleradius_desc'] = 'Corner radius of the message bubbles (e.g. 16px).';
$string['reg_tok_bubblesize'] = 'Conversation text size';
$string['reg_tok_bubblesize_desc'] = 'Font size of questions and answers (for example 0.9375rem). Affects the conversation only, not the controls.';
$string['reg_tok_codebg'] = 'Code background';
$string['reg_tok_codebg_desc'] = 'Background behind inline code and code blocks.';
$string['reg_tok_errorbg'] = 'Error background';
$string['reg_tok_errorbg_desc'] = 'Background colour of error messages.';
$string['reg_tok_errorfg'] = 'Error text';
$string['reg_tok_errorfg_desc'] = 'Text colour of error messages.';
$string['reg_tok_errorline'] = 'Error border';
$string['reg_tok_errorline_desc'] = 'Border colour of error messages.';
$string['reg_tok_fabbottom'] = 'Floating button – bottom offset';
$string['reg_tok_fabbottom_desc'] = 'How far the floating button sits from the bottom edge. Example: choose Far to clear a cookie banner.';
$string['reg_tok_fabright'] = 'Floating button – right offset';
$string['reg_tok_fabright_desc'] = 'How far the floating button sits from the right edge.';
$string['reg_tok_focusring'] = 'Keyboard focus ring';
$string['reg_tok_focusring_desc'] = 'The glow shown around a button or field when it is selected with the keyboard. Example: Subtle for a faint ring, Strong for a bold one.';
$string['reg_tok_gap'] = 'Spacing';
$string['reg_tok_gap_desc'] = 'General spacing between elements (e.g. 0.8rem).';
$string['reg_tok_groundedbg'] = 'Sources badge background';
$string['reg_tok_groundedbg_desc'] = 'Background of the badge shown when an answer cites course materials.';
$string['reg_tok_groundedline'] = 'Sources badge border';
$string['reg_tok_groundedline_desc'] = 'Border colour of the course-materials badge.';
$string['reg_tok_headerfg'] = 'Header text & icons';
$string['reg_tok_headerfg_desc'] = 'Text and icon colour in the tutor\'s header bar.';
$string['reg_tok_ink'] = 'Main text colour';
$string['reg_tok_ink_desc'] = 'The primary text colour used throughout the tutor.';
$string['reg_tok_line'] = 'Borders & dividers';
$string['reg_tok_line_desc'] = 'Colour of borders, dividers and hairlines.';
$string['reg_tok_muted'] = 'Muted text';
$string['reg_tok_muted_desc'] = 'Colour for secondary, less prominent text.';
$string['reg_tok_mutedsoft'] = 'Muted text (soft)';
$string['reg_tok_mutedsoft_desc'] = 'A softer shade of the secondary text colour.';
$string['reg_tok_overlay'] = 'Hover overlay';
$string['reg_tok_overlay_desc'] = 'The faint shading shown over items on hover. Example: light on bright designs, a soft white on dark ones.';
$string['reg_tok_overlaystrong'] = 'Strong overlay';
$string['reg_tok_overlaystrong_desc'] = 'A stronger version of the hover shading, used on pressed items.';
$string['reg_tok_radius'] = 'Corner roundness';
$string['reg_tok_radius_desc'] = 'Corner radius of the panel and cards (e.g. 18px).';
$string['reg_tok_shadowlg'] = 'Large shadow';
$string['reg_tok_shadowlg_desc'] = 'How deep the large shadow is (used when the chat floats above the page).';
$string['reg_tok_shadowmd'] = 'Medium shadow';
$string['reg_tok_shadowmd_desc'] = 'How deep the standard shadow is (used on cards and message bubbles).';
$string['reg_tok_shadowsm'] = 'Small shadow';
$string['reg_tok_shadowsm_desc'] = 'How deep the small, subtle shadow is (used on minor elements).';
$string['reg_tok_statusonline'] = 'Online indicator';
$string['reg_tok_statusonline_desc'] = 'Colour of the tutor\'s online status dot.';
$string['reg_tok_surface'] = 'Panel background';
$string['reg_tok_surface_desc'] = 'Background colour of the chat panel itself.';
$string['reg_tok_tint'] = 'Subtle tint';
$string['reg_tok_tint_desc'] = 'A faint tint background used behind some elements.';
$string['reg_tok_userfg'] = 'Learner message text';
$string['reg_tok_userfg_desc'] = 'Text colour inside the learner\'s message bubbles.';
$string['reg_tok_z'] = 'Stacking order';
$string['reg_tok_z_desc'] = 'Controls whether the tutor floats above other page items. Example: Normal suits most sites; pick Highest only if the chat hides behind a sticky header or menu.';
$string['reg_tokenhint'] = 'Any valid CSS value for this design token. Leave blank to use the built-in default.';
$string['reg_welcomemessage'] = 'Welcome message';
$string['reg_welcomemessage_desc'] = 'Opening message shown above the conversation.';
$string['reg_windowwidth'] = 'Chat window width';
$string['reg_windowwidth_desc'] = 'How wide the docked panel and the dialog open. Standard: 380 px / 640 px. Wide: 480 px / 800 px, with more room for tables and code. Extra wide: 600 px / 960 px. On small screens the window never grows beyond the screen. Full screen and embedded are not affected.';
$string['reggroup_accent'] = 'Accent colours';
$string['reggroup_bubbles'] = 'Message bubbles';
$string['reggroup_conversation'] = 'Tutor customization';
$string['reggroup_dashboard'] = 'Dashboard mode';
$string['reggroup_effects'] = 'Shadows & effects';
$string['reggroup_files'] = 'Logo & avatar';
$string['reggroup_followups'] = 'Offers under the answer';
$string['reggroup_footer'] = 'Footer';
$string['reggroup_knowledge'] = 'Knowledge base';
$string['reggroup_launcher'] = 'Launcher button';
$string['reggroup_nudging'] = 'Proactive hints (pilot)';
$string['reggroup_persona'] = 'Persona & system prompt';
$string['reggroup_shape'] = 'Shape & spacing';
$string['reggroup_states'] = 'States & status';
$string['reggroup_surfaces'] = 'Surfaces & lines';
$string['reggroup_text'] = 'Text';
$string['report_byday'] = 'Questions per day (last 14 days)';
$string['report_disabled'] = 'Question analytics is disabled on this site. An administrator can enable it in the eLeDia.ai Tutor settings.';
$string['report_grounded'] = 'Answered from course materials';
$string['report_groundedcol'] = 'Grounded';
$string['report_hotspots'] = 'Hotspots (last 30 days)';
$string['report_intro'] = 'Questions learners asked the tutor in this course. Askers are not shown: the report exists to reveal confusion hotspots, not to monitor individuals.';
$string['report_last7'] = 'Last 7 days';
$string['report_link'] = 'Tutor analytics';
$string['report_none'] = 'No questions logged yet.';
$string['report_question'] = 'Question';
$string['report_recent'] = 'Recent questions';
$string['report_style'] = 'Style';
$string['report_title'] = 'eLeDia.ai Tutor — question analytics';
$string['report_topic'] = 'Topic / material';
$string['report_total'] = 'Questions (total)';
$string['report_when'] = 'When';
$string['retry'] = 'Retry';
$string['selfstudy_action'] = 'Practise as a self-study quiz';
$string['selfstudy_unavailable'] = 'Self-study quizzes are not available to you in this course.';
$string['send'] = 'Send message';
$string['senderyou'] = 'You';
$string['setting_allowinsecuretransport'] = 'Allow insecure (HTTP) transport';
$string['setting_allowinsecuretransport_desc'] = 'Permit a plain http:// RAG URL. Strongly discouraged; for local development only.';
$string['setting_allowllmonly'] = 'Allow LLM-only mode';
$string['setting_allowllmonly_desc'] = 'When enabled, a tutor block can be set to answer from the language model\'s general knowledge without searching the course knowledge base, and courses with no ingested content fall back to this automatically. When disabled, this mode cannot be chosen, and in a course with no knowledge base the tutor shows an "unavailable" notice. Where there is a knowledge base, the tutor always searches it first. If it finds nothing that fits, it says so and gives general guidance; such an answer is marked "General answer".';
$string['setting_allowprivatenetwork'] = 'Allow private / internal RAG host';
$string['setting_allowprivatenetwork_desc'] = 'Bypass Moodle\'s cURL security (blocked hosts and allowed ports) for the configured RAG server only. Enable this when the RAG server runs on an internal network or a local-development host such as host.docker.internal, whose private address or non-standard port would otherwise be blocked. Leave OFF in production: it removes a layer of SSRF protection.';
$string['setting_brandaccent'] = 'Accent colour';
$string['setting_brandaccent_desc'] = 'The primary colour for buttons, links, the header and the send button. Leave empty for the default navy.';
$string['setting_brandavatar'] = 'Conversation avatar';
$string['setting_brandavatar_desc'] = 'The avatar shown next to the tutor\'s messages in the conversation. A square image works best. Falls back to the tutor logo when unset.';
$string['setting_brandbotbubble'] = 'Tutor bubble colour';
$string['setting_brandbotbubble_desc'] = 'Background colour of the tutor\'s (assistant\'s) message bubbles. Leave empty for the default white card.';
$string['setting_brandbubble'] = 'User bubble colour';
$string['setting_brandbubble_desc'] = 'Background colour of the learner\'s own message bubbles. Leave empty for the default peach.';
$string['setting_brandfont'] = 'Font family';
$string['setting_brandfont_desc'] = 'Optional CSS font-family stack for the widget, e.g. "Inter, sans-serif". Leave empty to inherit your Moodle theme font.';
$string['setting_brandiconhover'] = 'Header icon hover colour';
$string['setting_brandiconhover_desc'] = 'Hover/focus wash behind the header icon buttons (history, new conversation, privacy, close). Leave empty to use the theme\'s value.';
$string['setting_brandlaunchlabel'] = 'Launcher label';
$string['setting_brandlaunchlabel_desc'] = 'Text on the button that opens the tutor (docked/modal/fullscreen modes). Leave empty for the default; the style "Floating button with label" then shows the tutor\'s name.';
$string['setting_brandlogo'] = 'Logo';
$string['setting_brandlogo_desc'] = 'The logo/avatar shown in the launcher and the chat header. A square image works best. Replaces the built-in eLeDia.ai mark.';
$string['setting_brandsurface'] = 'Conversation background';
$string['setting_brandsurface_desc'] = 'Background tint behind the conversation. Leave empty for the default light grey.';
$string['setting_chatengineconnection'] = 'Connection to the agent';
$string['setting_chatengineconnection_desc'] = 'The address of the agent, its authentication token, the web service for callbacks and the lifetime of the user-scoped Moodle MCP tokens are set in the <a href="{$a}">AI Chat Engine settings</a>. They apply to every chat surface of the suite.';
$string['setting_chattoolname'] = 'Chat tool name';
$string['setting_chattoolname_desc'] = 'The MCP tool invoked via tools/call to answer a chat message. Default: tutor_chat.';
$string['setting_customcss'] = 'Custom CSS';
$string['setting_customcss_desc'] = 'Advanced. CSS added to every tutor widget on the site. Target the widget\'s own classes (all prefixed <code>.elediaai-chat-</code>), e.g. <code>.elediaai-chat-bubble { border-radius: 4px; }</code>. Applied site-wide.';
$string['setting_dailymessagelimit'] = 'Daily message limit';
$string['setting_dailymessagelimit_desc'] = 'Maximum number of messages each user may send to the tutor per day (0 = unlimited). Enforced server-side before any AI call; block instances can override the limit, while the counter is always per user across the site.';
$string['setting_defaultdisplaymode'] = 'Default display mode';
$string['setting_defaultdisplaymode_desc'] = 'Display mode used by new block instances.';
$string['setting_deletetoolname'] = 'Delete tool name';
$string['setting_deletetoolname_desc'] = 'Optional MCP tool that deletes a conversation on the RAG server, e.g. tutor_delete_conversation. When set, deleting a conversation in Moodle also removes it on the RAG server. Leave empty to delete only the local pointer.';
$string['setting_deleteusertoolname'] = 'Delete user data tool name';
$string['setting_deleteusertoolname_desc'] = 'Optional MCP tool that deletes ALL data the RAG server holds for the authenticated user (every transcript and any long-term memory), e.g. tutor_delete_user_data. When set, it is preferred over the per-conversation delete tool for "delete all my data" requests and is complete even when Moodle no longer holds conversation references. Leave empty if the server does not support it.';
$string['setting_enablecoursechat'] = 'Enable course chat';
$string['setting_enablecoursechat_desc'] = 'Allow the tutor to receive course context and answer course-specific questions.';
$string['setting_enableglobalchat'] = 'Enable global chat';
$string['setting_enableglobalchat_desc'] = 'Allow the tutor to answer general (non-course) questions.';
$string['setting_enablesitewidechat'] = 'Site-wide floating tutor';
$string['setting_enablesitewidechat_desc'] = 'Show the floating tutor outside Moodle block regions. Courses still opt in by adding the tutor block; once enabled, the tutor remains available on course subpages and activities without losing the chat during navigation.';
$string['setting_footermode'] = 'Footer';
$string['setting_footermode_desc'] = 'What to show in the small footer beneath the composer.';
$string['setting_footertext'] = 'Custom footer text';
$string['setting_footertext_desc'] = 'Shown when the footer is set to "custom text".';
$string['setting_header_behaviour'] = 'Behaviour and limits';
$string['setting_header_branding'] = 'Branding';
$string['setting_header_branding_desc'] = 'Adapt the tutor\'s appearance to your institution. All fields are optional; leave them empty to use the built-in eLeDia.ai design. Colours and the launcher label can also be overridden per block instance.';
$string['setting_header_chat_activation'] = 'Enable chat';
$string['setting_header_nudging'] = 'Proactive hints (pilot)';
$string['setting_header_privacy'] = 'Privacy';
$string['setting_header_tutor'] = 'Default tutor (design & persona)';
$string['setting_header_tutor_desc'] = 'The site-wide defaults for the tutor\'s persona and visual design. Each setting can be opened up for per-instance override with the checkbox beneath it. To set a whole look at once, use the Tutors page to apply a preset.';
$string['setting_historytoolname'] = 'History tool name';
$string['setting_historytoolname_desc'] = 'Optional MCP tool that returns previous messages for a conversation, e.g. tutor_get_history. Leave empty if the server does not support it.';
$string['setting_info_conversation_availability_body'] = 'Control global chat, course chat and LLM-only answers.';
$string['setting_info_conversation_availability_title'] = 'Availability';
$string['setting_info_conversation_persona_body'] = 'Set the tutor role, tone, audience and welcome experience.';
$string['setting_info_conversation_persona_title'] = 'Persona';
$string['setting_info_conversation_privacy_body'] = 'Maintain the privacy guidelines and user-facing privacy controls.';
$string['setting_info_conversation_privacy_title'] = 'Privacy';
$string['setting_info_design_look_body'] = 'Colours, surfaces, text, spacing and effects of the tutor widget.';
$string['setting_info_design_look_title'] = 'Look & feel';
$string['setting_info_design_overrides_body'] = 'Choose which values may be overridden per block instance.';
$string['setting_info_design_overrides_title'] = 'Overrides';
$string['setting_info_design_presets_body'] = 'Manage, import and apply complete tutor designs site-wide.';
$string['setting_info_design_presets_title'] = 'Tutors';
$string['setting_info_technical_connection_body'] = 'Configure the RAG/MCP endpoint, authentication and tool names.';
$string['setting_info_technical_connection_title'] = 'Connection';
$string['setting_info_technical_limits_body'] = 'Define timeouts, message lengths and usage caps.';
$string['setting_info_technical_limits_title'] = 'Limits';
$string['setting_info_technical_observability_body'] = 'Control question analytics, reclustering and logging.';
$string['setting_info_technical_observability_title'] = 'Analytics';
$string['setting_launcherstyle'] = 'Launcher button style';
$string['setting_launcherstyle_desc'] = 'How the button that opens the tutor looks in docked/modal/fullscreen modes. Block instances may override this.';
$string['setting_loggingverbosity'] = 'Logging verbosity';
$string['setting_loggingverbosity_desc'] = 'How much the connector logs. Secrets and full message content are never logged.';
$string['setting_maxmessagelength'] = 'Maximum message length';
$string['setting_maxmessagelength_desc'] = 'The longest user message accepted, in characters.';
$string['setting_mcpserviceid'] = 'MCP external service';
$string['setting_mcpserviceid_desc'] = 'The MCP external service that user tokens are scoped to. Choose one of the services configured in the webservice_elediamcp plugin.';
$string['setting_memoryoptintoolname'] = 'Memory opt-in tool name';
$string['setting_memoryoptintoolname_desc'] = 'Optional MCP tool that records the user\'s long-term memory consent on the RAG server, e.g. tutor_set_memory_optin. Setting this declares the server memory-capable: opt-in changes are pushed immediately, every chat message carries the current consent as ltm_enabled, and opting out instructs the server to erase stored memories. Leave empty while the server has no memory support — no consent data is transmitted then.';
$string['setting_mobileherohome'] = 'Dashboard variant in the app';
$string['setting_mobileherohome_desc'] = 'In the Moodle App the tutor\'s main-menu entry shows the dashboard variant (greeting and suggested questions, as on the Dashboard) instead of the usual chat view. In a course the chat view stays as it is. The dashboard variant must be allowed ("Dashboard hero mode"). Off by default.';
$string['setting_nudgeleaddays'] = 'Lead time for due dates';
$string['setting_nudgeleaddays_desc'] = 'How many days before the due date of an assignment or the closing date of a quiz the hint "Due soon" is sent.';
$string['setting_nudgepilot'] = 'Pilot of proactive hints';
$string['setting_nudgepilot_desc'] = 'Off by default. When on, teachers can switch proactive hints on for each tutor instance in their course (off by default there too). The tutor then sends learners hints as notifications when an activity is due soon or their own forum question has had no reply for two days. The texts come from templates, without AI; nobody\'s data leaves Moodle. Everyone can turn the hints off in their notification preferences.';
$string['setting_nudgeweeklycap'] = 'Hints per person and week';
$string['setting_nudgeweeklycap_desc'] = 'At most this many hints per person within seven days, over all courses. Within a course at most one hint per occasion within seven days, and never the same occasion twice.';
$string['setting_nudgewindowend'] = 'Sending window ends at';
$string['setting_nudgewindowend_desc'] = 'Hints are sent only before this hour (server time) and only on working days.';
$string['setting_nudgewindowstart'] = 'Sending window starts at';
$string['setting_nudgewindowstart_desc'] = 'Hints are sent only from this hour (server time) and only on working days.';
$string['setting_privacyguidelinestext'] = 'Privacy guidelines text';
$string['setting_privacyguidelinestext_desc'] = 'Institution-specific text shown in the privacy guidelines dialogue (also linked from the confirmation on first use, if that is switched on). Leave empty to use the built-in default. When set, this text replaces the default informational sections — including the AI accuracy notice and the descriptions of what is sent and stored — so make sure your text covers them. The long-term memory opt-in and the data deletion controls always remain available. Multilang filters are applied.';
$string['setting_promptstarters'] = 'Prompt starters';
$string['setting_promptstarters_desc'] = 'Suggested questions shown as tappable chips under the welcome message, one per line (at most 6 are shown). Block instances can override this list; leave empty to show none.';
$string['setting_questionretention'] = 'Retention of questions';
$string['setting_questionretention_desc'] = 'How long recorded questions and answers are kept is set by the suite core under "Keep questions and answers for" (default 90 days) in the <a href="{$a}">AI audit settings</a>. The question analysis of the tutor reads the same records.';
$string['setting_ragauthmethod'] = 'RAG authorization method';
$string['setting_ragauthmethod_desc'] = 'How to authenticate Moodle to the RAG server. "Bearer" sends an Authorization: Bearer header; "Custom header" sends the token value verbatim as a full header line.';
$string['setting_ragauthtoken'] = 'RAG authorization token';
$string['setting_ragauthtoken_desc'] = 'The bearer token, or the full "Header-Name: value" line for the custom header method. Encrypted at rest with the site encryption key and decrypted only server-side; never sent to the browser.';
$string['setting_ragserverurl'] = 'RAG MCP server URL';
$string['setting_ragserverurl_desc'] = 'The MCP Streamable HTTP endpoint of the RAG/Tutor server, e.g. https://rag.example.com/mcp. Must be HTTPS unless insecure transport is explicitly allowed below.';
$string['setting_ratelimitperminute'] = 'Rate limit (messages per minute)';
$string['setting_ratelimitperminute_desc'] = 'Maximum chat messages a single user may send per minute. Set to 0 to disable.';
$string['setting_reclusterfullrun'] = 'Re-label all questions every 14 days';
$string['setting_reclusterfullrun_desc'] = 'Every night the topic analysis labels only new questions; a question keeps its topic once it has one, so the numbers in the course insights stay comparable from day to day. With this option, all questions of the last 30 days are re-labelled once every 14 days as well. That repairs topics that drifted apart over time (duplicates, poor first labels), but on that night the numbers may shift without any new question. Off by default.';
$string['setting_reclustertoolname'] = 'Recluster tool name';
$string['setting_reclustertoolname_desc'] = 'Optional MCP tool that re-derives canonical topic labels for batches of logged questions, e.g. tutor_recluster_questions. When set (and question analytics is enabled), a nightly task sends the last 30 days of questions per course in batches of up to 200 — authenticated by the RAG authorization only, no user token — and updates the stored topics, converging the hotspot report even when per-answer labels drifted. Leave empty to skip reclustering.';
$string['setting_requesttimeout'] = 'Request timeout (seconds)';
$string['setting_requesttimeout_desc'] = 'Maximum time to wait for a RAG response before failing.';
$string['setting_requireacknowledgement'] = 'Require confirmation on first use';
$string['setting_requireacknowledgement_desc'] = 'Ask every user to confirm, before their first chat turn, that they have read the privacy guidelines. The confirmation is stored per user with a timestamp and logged. Off by default: the GDPR (Art. 13) only requires that the guidelines are provided, not that they are confirmed, and a confirmation in front of the chat can be mistaken for a consent the processing does not rest on. Switch it on only if your institution wants a documented acknowledgement, for example of usage rules or AI transparency notes; the guidelines text below should then say what is being confirmed.';
$string['setting_section_conversation'] = 'Conversation & display';
$string['setting_section_conversation_desc'] = 'Persona, welcome text, answer style, visibility and privacy guidance for the user experience.';
$string['setting_section_design'] = 'Design';
$string['setting_section_design_desc'] = 'Site-wide tutor appearance: colours, surfaces, typography, launcher, footer, logo and custom CSS.';
$string['setting_section_technical'] = 'Technical settings';
$string['setting_section_technical_desc'] = 'Where the connection to the agent is set, the question analysis and logging.';
$string['setting_streamingenabled'] = 'Enable streaming responses';
$string['setting_streamingenabled_desc'] = 'Use streaming (Server-Sent Events) when the RAG server supports it. The connector parses streamed responses transparently.';
$string['setting_theme'] = 'Theme';
$string['setting_theme_desc'] = 'A preset palette for the tutor widget. Your colour overrides below still apply on top of the chosen theme. Block instances may pick a different theme.';
$string['setting_tokenlifetime'] = 'Token lifetime (seconds)';
$string['setting_tokenlifetime_desc'] = 'How long a provisioned token stays valid before a fresh one is minted. Set to 0 for non-expiring tokens (not recommended).';
$string['setting_tutor_managehint'] = 'Prefer to set a whole look at once?';
$string['settings_back_to_overview'] = 'Back to overview';
$string['settings_expose_inline_label'] = 'Allow override';
$string['settings_hub_desc'] = 'Choose an area first. The Moodle form below then shows only the matching settings; saving still happens centrally at the bottom of the page.';
$string['settings_hub_title'] = 'Settings areas';
$string['settings_hub_topics_label'] = 'Topics in the current settings area';
$string['shell_help_label'] = 'Help for eLeDia.ai Tutor';
$string['shell_settings_label'] = 'eLeDia.ai Tutor configuration';
$string['source'] = 'Source';
$string['sources'] = 'Sources';
$string['starter_icon'] = 'Question {$a}: icon';
$string['starter_intent'] = 'Question {$a}: intent';
$string['starter_intent_action'] = 'Moodle action';
$string['starter_intent_auto'] = 'Decided by the tutor';
$string['starter_intent_knowledge'] = 'Knowledge base only';
$string['starter_label'] = 'Question {$a}: label';
$string['starter_prompt'] = 'Question {$a}: text sent';
$string['starters_intro'] = 'Up to six questions learners can start with. The label is the text on the button, the text sent is what the tutor receives; without it the label is sent. Icons, intents and further lines are in the expert mode.';
$string['starters_label'] = 'Suggested questions';
$string['starters_rest'] = 'Further suggested questions (one per line)';
$string['starters_unsplit'] = 'The stored questions use language blocks across several lines; they are kept as written under "Further suggested questions" in the expert mode.';
$string['suite_feature_desc'] = 'Personal AI tutor for contextual learner support in courses and global learning spaces.';
$string['suite_feature_detail'] = 'The tutor supports learners with course-aware answers, configurable tutor personas, conversation history, privacy guidelines and optional RAG grounding. It can be placed as a Moodle block and managed through the tutor dashboard.';
$string['suite_feature_key_1'] = 'Provides a learner-facing AI tutor block with contextual conversation support.';
$string['suite_feature_key_2'] = 'Supports configurable persona, branding, privacy guidelines and long-term memory options.';
$string['suite_feature_key_3'] = 'Can connect to external RAG/MCP services when those separately installed plugins are available.';
$string['suite_feature_name'] = 'AI Tutor';
$string['support_back_to_dashboard'] = 'Back to dashboard';
$string['task_prune_usage'] = 'Delete expired tutor usage counts';
$string['task_recluster_questions'] = 'Recluster tutor question topics';
$string['task_send_nudges'] = 'Send the proactive hints of the pilot';
$string['theme_contrast'] = 'High contrast';
$string['theme_default'] = 'eLeDia (default)';
$string['theme_forest'] = 'Forest (green)';
$string['theme_hal'] = 'HAL 9000';
$string['theme_midnight'] = 'Midnight (dark)';
$string['thinking'] = 'The tutor is thinking…';
$string['toolong'] = 'Your message is too long.';
$string['tutor_applied_instance'] = 'Tutor applied to the block instance.';
$string['tutor_applied_site'] = 'Tutor applied to the site.';
$string['tutor_apply'] = 'Apply';
$string['tutor_applysite'] = 'Apply to site';
$string['tutor_applysite_confirm'] = 'Apply this tutor to the whole site? It will replace the current site-wide design and persona defaults.';
$string['tutor_back_to_library'] = 'Back to tutors';
$string['tutor_bundle'] = 'Tutor bundle (.zip)';
$string['tutor_copysuffix'] = '(copy)';
$string['tutor_create_title'] = 'Create tutor';
$string['tutor_custom'] = 'Custom';
$string['tutor_delete_confirm'] = 'Delete the tutor "{$a}"? This cannot be undone.';
$string['tutor_deleted'] = 'Tutor deleted.';
$string['tutor_description'] = 'Description';
$string['tutor_duplicate'] = 'Duplicate';
$string['tutor_edit_title'] = 'Edit tutor "{$a}"';
$string['tutor_export'] = 'Export';
$string['tutor_import'] = 'Import';
$string['tutor_import_help'] = 'Upload a tutor bundle (.zip) exported from this or another site. Unknown settings are ignored.';
$string['tutor_imported'] = 'Tutor imported.';
$string['tutor_instance'] = 'Instance';
$string['tutor_instances'] = 'Block instances';
$string['tutor_location'] = 'Location';
$string['tutor_name'] = 'Name';
$string['tutor_new'] = 'Create tutor';
$string['tutor_notset'] = '(not set)';
$string['tutor_preset'] = 'Preset';
$string['tutor_saved'] = 'Tutor saved.';
$string['tutor_shortname'] = 'Short name';
$string['tutor_shortname_help'] = 'A stable machine name used in export bundles. Set once when the tutor is created.';
$string['tutor_sitetutors'] = 'Tutors';
$string['tutor_templates'] = 'Templates';
$string['tutor_type'] = 'Type';
$string['tutor_untitled'] = 'Untitled tutor';
$string['unavailable_user'] = 'The tutor is currently unavailable. Please try again later.';
$string['ungroundedbadge'] = 'General answer';
$string['ungroundedbadge_title'] = 'This answer is not based on the knowledge base — double-check important facts.';
$string['windowwidth_standard'] = 'Standard';
$string['windowwidth_wide'] = 'Wide';
$string['windowwidth_xwide'] = 'Extra wide';
