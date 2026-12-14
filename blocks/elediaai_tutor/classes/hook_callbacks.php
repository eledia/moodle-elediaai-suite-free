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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Global output hook callbacks for the eLeDia.ai Tutor block.
 *
 * @package     block_elediaai_tutor
 * @copyright   2026 eLeDia GmbH, Berlin
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_elediaai_tutor;

use core\hook\output\before_http_headers;
use core\hook\output\before_standard_top_of_body_html_generation;
use block_elediaai_tutor\local\branding;
use block_elediaai_tutor\local\exam_guard;
use block_elediaai_tutor\local\registry;
use block_elediaai_tutor\local\security;
use block_elediaai_tutor\local\suite_switch;
use block_elediaai_tutor\local\widget;
use moodle_url;

/**
 * Output hooks.
 */
final class hook_callbacks {
    /**
     * Inject the learner-facing floating tutor outside block regions.
     *
     * The course block remains the opt-in signal. Once a teacher added the block
     * to a course, this hook keeps the tutor available on course subpages where
     * Moodle may not render the block region. The course overview page itself is
     * skipped to avoid duplicate widgets when the normal block is visible.
     *
     * @param before_standard_top_of_body_html_generation $hook
     */
    public static function inject_sitewide_tutor(before_standard_top_of_body_html_generation $hook): void {
        global $PAGE;

        // Abgeschaltet: kein schwebender Tutor, dessen Nachrichten nur noch
        // abgewiesen wuerden. Damit findet auch die Palette keinen Tutor mehr.
        if (suite_switch::is_off()) {
            return;
        }
        if (!self::sitewide_tutor_allowed_on_page()) {
            return;
        }

        [$context, $courseid] = self::sitewide_tutor_context();
        if ($context === null) {
            return;
        }

        // The launcher is the tutor of the block that opted this course in: its
        // name, logo, launcher style and settings, not the site defaults (#207).
        // Rendered in that block's context, where its logo and avatar live and
        // against which its chat turns run, as on the page the block sits on.
        $instance = [];
        if ($courseid > 0 && ($record = widget::unlocking_instance($courseid))) {
            $config = $record->configdata ? unserialize_object(base64_decode($record->configdata)) : null;
            $instance = (array) ($config ?? new \stdClass());
            $instance['instanceid'] = (int) $record->id;
            $instance['dashboard'] = false;
            $context = \core\context\block::instance((int) $record->id);
        }
        if (!has_capability('block/elediaai_tutor:use', $context)) {
            return;
        }
        // No tutor in a secure quiz window, in Safe Exam Browser, or beside a
        // running attempt unless the tutor is set to stay open there (#304).
        if (exam_guard::blocks_page($PAGE, $instance)) {
            return;
        }

        // For the global hook, configuration problems are silent. The block and
        // configuration shell still surface actionable messages to managers.
        if (widget::config_error($courseid, $instance) !== null) {
            return;
        }

        // Embedded mode renders the panel inline, which only belongs inside the block
        // region a teacher placed. Injected site-wide (outside any region, at the top
        // of the body) an inline panel would sit above the page, so fall back to the
        // docked launcher here. Non-inline modes stay as configured.
        $mode = (string) registry::effective('displaymode', $instance);
        if ($mode === 'embedded') {
            $mode = 'docked';
        }
        $instance['displaymode'] = $mode;
        // Outside a block region only a floating launcher has a place (#260).
        $instance[branding::OUTSIDE_BLOCK_REGION] = true;
        $hook->add_html(widget::render($context, $courseid, $instance));
    }

    /**
     * Whether the global floating tutor may be considered for this page.
     *
     * @return bool
     */
    private static function sitewide_tutor_allowed_on_page(): bool {
        global $PAGE;

        if ((int) security::get_config('enablesitewidechat', 1) !== 1) {
            return false;
        }
        if (!isloggedin() || isguestuser()) {
            return false;
        }
        // Logged in is not yet "may use the site". Between the login and the first
        // real page Moodle holds a user at the site policy, a forced password
        // change or an incomplete profile, and require_login() turns every web
        // service call away until then. A tutor on those pages would only show
        // its first failed request as an error dialog.
        if (self::user_is_held_after_login()) {
            return false;
        }
        if (in_array($PAGE->pagelayout, ['login', 'popup', 'embedded', 'maintenance'], true)) {
            return false;
        }
        if ($PAGE->user_is_editing()) {
            return false;
        }
        // Genau ein Einstieg je Seite (task61, feat19.AC03): wo ein Tutor-Block
        // auf der Seite steht, ist er der Einstieg (die Karte), und der
        // websiteweite bleibt weg -- auf Kursseiten wie ueberall sonst. Die
        // Website-Startseite (site-index) ist eine Kursseite in allem ausser
        // dem Seitentyp (#207). Frueher galt fuer `course-view-*` pauschal
        // „nie“, auch ohne Block auf der Seite: liegt der Block eines Kurses
        // nur in einer Aktivitaet (widget::course_has_tutor()), hatte die
        // Kursseite dann gar keinen Einstieg.
        if (self::page_has_tutor_block()) {
            return false;
        }
        // Pages that never call set_url() (e.g. redirect interstitials) make
        // the $PAGE->url magic getter emit a debugging() notice, which the
        // dev-mode error handler escalates to a fatal error. No URL, no tutor.
        if (!$PAGE->has_set_url()) {
            return false;
        }
        // Avoid injecting into the block's own admin/standalone pages. The path
        // carries the wwwroot's own path when Moodle lives in a subdirectory
        // (/test/blocks/...), so compare against the block's URL, not a bare
        // '/blocks/' (#260).
        $blockpath = (new moodle_url('/blocks/elediaai_tutor/'))->get_path();
        return strpos((string) $PAGE->url->get_path(), $blockpath) !== 0;
    }

    /**
     * Whether Moodle still holds the logged-in user back from the site.
     *
     * Mirrors the checks require_login() runs after the login itself: forced
     * password change, incomplete profile, site policy not agreed.
     *
     * @return bool
     */
    private static function user_is_held_after_login(): bool {
        global $USER;

        if (get_user_preferences('auth_forcepasswordchange') && !\core\session\manager::is_loggedinas()) {
            return true;
        }
        if (user_not_fully_set_up($USER, true)) {
            return true;
        }
        if (empty($USER->policyagreed) && !is_siteadmin()) {
            $manager = new \core_privacy\local\sitepolicy\manager();
            return $manager->get_redirect_url(false) !== null;
        }
        return false;
    }

    /**
     * Whether a tutor block is placed on the current page.
     *
     * The theme has loaded the blocks by the time the top of the body is
     * written; load_blocks() returns at once then, and loads them otherwise.
     *
     * @return bool
     */
    private static function page_has_tutor_block(): bool {
        global $PAGE;

        try {
            $PAGE->blocks->load_blocks();
        } catch (\Throwable $e) {
            // A page without block regions has no block either.
            return false;
        }
        return $PAGE->blocks->is_block_present('elediaai_tutor');
    }

    /**
     * Resolve the context and course id for the global floating tutor.
     *
     * @return array{0: \context|null, 1: int}
     */
    private static function sitewide_tutor_context(): array {
        global $PAGE;

        // The front page is a course like any other here too.
        $courseid = (int) ($PAGE->course->id ?? 0);

        if ($courseid > 0) {
            if (!security::course_chat_enabled() || !widget::course_has_tutor($courseid)) {
                return [null, 0];
            }
            // A page can belong to a course its visitor is not in yet: the
            // enrolment page is the common one. The tutor's web services check
            // course access and would answer requireloginerror there.
            if (!can_access_course($PAGE->course, null, '', true)) {
                return [null, 0];
            }
            return [\core\context\course::instance($courseid), $courseid];
        }

        if (!security::global_chat_enabled()) {
            return [null, 0];
        }
        return [\core\context\system::instance(), 0];
    }

    /**
     * Drop a return URL that points at one of the tutor's branding images.
     *
     * Logo and avatar are served through pluginfile.php, which requires a login.
     * A browser asking for such an image without a session (an open tab after
     * the session ran out) makes Moodle remember the image as the place to
     * return to, and the next login or sign-up ends in a download of that image
     * instead of on a page. For images in a block context core runs that login
     * check before this plugin's file function is reached, so it is undone here.
     *
     * @param before_http_headers $hook Unused; the trigger fires before any output.
     */
    public static function forget_branding_return_url(before_http_headers $hook): void {
        global $SESSION;

        if (empty($SESSION->wantsurl)) {
            return;
        }
        $wantsurl = rawurldecode((string) $SESSION->wantsurl);
        if (preg_match('~/pluginfile\.php(/|\?file=/)\d+/block_elediaai_tutor/~', $wantsurl)) {
            unset($SESSION->wantsurl);
        }
    }

    /**
     * Send the block's "Configure" action to the Plugin Shell instead of Moodle's
     * generic block edit form — the shell is the suitable settings UI for this tutor.
     *
     * Site admins land on the full admin settings hub; teachers (block managers) land
     * on the per-instance shell. Appending {@code &eatfullform=1} to the configure URL
     * still reaches the standard form (e.g. for the "where this block appears"
     * placement/visibility options).
     *
     * @param before_http_headers $hook Unused; the trigger fires before any output.
     */
    public static function redirect_block_config(before_http_headers $hook): void {
        global $DB;

        // No-JS fallback. With JavaScript on, the block "Configure" control opens a
        // dynamic-form modal (core_block/edit) and never navigates with bui_editid, so
        // the redirect is handled client-side by the configure_redirect AMD module
        // ({@see self::configure_block_in_shell()}). Without JS, the control falls back
        // to a bui_editid page load, which this intercepts.
        // Only the initial "Configure" click — a GET carrying bui_editid. The save POST
        // and an explicit request for the full Moodle form (eatfullform=1) are left alone.
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
            return;
        }
        $editid = optional_param('bui_editid', 0, PARAM_INT);
        if ($editid <= 0 || optional_param('eatfullform', 0, PARAM_BOOL)) {
            return;
        }
        if (!isloggedin() || isguestuser()) {
            return;
        }

        // Intercept only our own block; every other block's config is untouched.
        $instance = $DB->get_record('block_instances', ['id' => $editid, 'blockname' => 'elediaai_tutor']);
        if (!$instance) {
            return;
        }
        $blockcontext = \core\context\block::instance($editid);
        if (!has_capability('block/elediaai_tutor:manage', $blockcontext)) {
            // Not manageable by this user: leave the core flow to handle access control.
            return;
        }

        // The per-instance shell reflects this specific block (admins reach the site-wide
        // settings via a link inside it).
        redirect(new moodle_url('/blocks/elediaai_tutor/edit_instance.php', ['blockid' => $editid]));
    }

    /**
     * In editing mode, load the client-side helper that sends this block's "Configure"
     * control to the per-instance Plugin Shell (the suitable settings UI, reflecting the
     * specific block) instead of opening Moodle's block-config modal. Site admins reach
     * the site-wide settings via a link inside that shell.
     * {@see self::redirect_block_config()} covers the no-JavaScript fallback.
     *
     * @param before_standard_top_of_body_html_generation $hook Unused.
     */
    public static function configure_block_in_shell(before_standard_top_of_body_html_generation $hook): void {
        global $PAGE;

        if (!isloggedin() || isguestuser() || !$PAGE->user_is_editing()) {
            // The block action controls (Configure) only appear in editing mode.
            return;
        }

        $config = [
            // Placeholder __ID__ is substituted with the clicked block's instance id in JS.
            'instanceUrl' => (new moodle_url(
                '/blocks/elediaai_tutor/edit_instance.php',
                ['blockid' => '__ID__']
            ))->out(false),
        ];
        $PAGE->requires->js_call_amd('block_elediaai_tutor/configure_redirect', 'init', [$config]);
    }
}
