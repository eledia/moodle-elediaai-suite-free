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
 * The course author's card in the tutor (ai_suite#205, feat21).
 *
 * The agent can do nothing between two messages, so the outline of a course
 * it started never came back as a card. The block asks the course author
 * itself, through its three functions (local_elediaai_coursegen, contract in
 * its docs/03-dev-doc.md "Schnittstelle fuer den Tutor-Block"), and shows the
 * newest job of the person: outline in the making, outline to confirm, course
 * being written, done, failed. "Yes" and "Discard" go to decide_job directly,
 * not to the agent; the start stays with the agent.
 *
 * When it asks (docs/03-dev-doc.md, "Kursautor-Karte"):
 * - only with config.coursejobs (widget.php: course author installed in the
 *   version with the functions, switched on, unlocked, the person may start);
 *   without it this module sends nothing;
 * - once when the chat is first in view (embedded at once, an overlay on
 *   opening), and once after every fresh answer while nothing is polled;
 * - every 10 s while the outline is made, every 5 s while the course is
 *   written, for at most 30 minutes in view, then "Check again";
 * - not while the tab is in the background or the overlay is closed; on
 *   coming back once at once, with a fresh 30 minutes;
 * - not while the outline waits for the person, nor after done or failed.
 *
 * Reads go without extending the session (nosessionupdate): a tab left open
 * does not keep the person signed in.
 *
 * Mixed into TutorChat.prototype by block_elediaai_tutor/chat.
 *
 * @module     block_elediaai_tutor/chat/course_jobs
 * @copyright  2026 eLeDia GmbH, Berlin
 * @author     Christopher Reimann <christopher.reimann@eledia.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import {get_strings as getStrings} from 'core/str';
import cardMethods from 'block_elediaai_tutor/chat/course_job_card';
import reviseMethods from 'block_elediaai_tutor/chat/course_job_revise';

/** @var {string} The block's language component. */
const COMPONENT = 'block_elediaai_tutor';

/** @var {object} The course author's functions (ajax). */
const FN = {
    list: 'local_elediaai_coursegen_get_open_jobs',
    outline: 'local_elediaai_coursegen_get_job_outline',
    decide: 'local_elediaai_coursegen_decide_job'
};

/** @var {object} Milliseconds between two questions, by status; other states are not polled. */
const INTERVALS = {outlining: 10000, revising: 5000, writing: 5000};

/** @var {number} Longest stretch of polling in view, in milliseconds (30 minutes). */
const WINDOW = 30 * 60 * 1000;

/** @var {string[]} The strings this module reads through M.util.get_string. */
const STRING_KEYS = [
    'coursejob_eyebrow', 'coursejob_untitled', 'coursejob_progress', 'coursejob_stalled',
    'coursejob_state_outlining', 'coursejob_state_review', 'coursejob_state_writing',
    'coursejob_state_revising', 'coursejob_revising_hint', 'coursejob_revise', 'coursejob_revising',
    'coursejob_restoring', 'coursejob_comment_label', 'coursejob_comment_hint', 'coursejob_comment_counter',
    'coursejob_revisions_used', 'coursejob_revisions_limit', 'coursejob_ai_account', 'coursejob_changes',
    'coursejob_versions', 'coursejob_version_first', 'coursejob_version_n', 'coursejob_version_sections',
    'coursejob_version_current', 'coursejob_version_restore', 'coursejob_version_comment',
    'coursejob_revision_failed', 'coursejob_revise_empty',
    'coursejob_state_done', 'coursejob_state_failed', 'coursejob_state_discarded', 'coursejob_state_gone',
    'coursejob_target', 'coursejob_outline', 'coursejob_objectives', 'coursejob_level',
    'coursejob_confirm', 'coursejob_discard', 'coursejob_hint', 'coursejob_confirming', 'coursejob_discarding',
    'coursejob_reason', 'coursejob_ended', 'coursejob_checkfailed', 'coursejob_recheck',
    'coursejob_dismiss', 'coursejob_announce', 'coursejob_settled', 'coursejob_decisionfailed'
];

/** @var {number} Counter for the ids of the card titles. */
let sequence = 0;

export default Object.assign({
    /**
     * Set the card up, when the course author is there for this person.
     *
     * @return {void}
     */
    bindCourseJobs() {
        const region = this.config.coursejobs && this.panel
            ? this.panel.querySelector('[data-region="course-job"]') : null;
        if (!region) {
            return;
        }
        sequence++;
        this.jobs = {
            region: region,
            slot: this.createCourseJobSlot(),
            announcer: region.querySelector('[data-region="course-job-announce"]'),
            headingid: 'elediaai-tutor-coursejob-' + sequence,
            ready: null,
            seen: false,
            inflight: false,
            timer: null,
            paused: false,
            started: 0,
            current: null,
            outline: null,
            busy: '',
            error: '',
            ended: false,
            checkfailed: false,
            comment: ''
        };
        const slot = this.jobs.slot;
        slot.addEventListener('click', (e) => {
            const el = e.target.closest ? e.target.closest('[data-action]') : null;
            if (!el || !slot.contains(el)) {
                return;
            }
            switch (el.dataset.action) {
                case 'coursejob-confirm': this.decideCourseJob('confirm'); break;
                case 'coursejob-discard': this.decideCourseJob('discard'); break;
                case 'coursejob-revise': this.reviseCourseJob(); break;
                case 'coursejob-restore': this.restoreCourseJob(parseInt(el.dataset.version, 10)); break;
                case 'coursejob-recheck': this.checkCourseJobs(true); break;
                case 'coursejob-dismiss': this.closeCourseJob(); break;
                default: break;
            }
        });
        slot.addEventListener('input', (e) => {
            if (e.target && e.target.dataset && e.target.dataset.region === 'course-job-comment') {
                this.jobs.comment = e.target.value;
                this.updateCommentCounter(e.target);
            }
        });
        this.keepCourseJobLast();
        document.addEventListener('visibilitychange', () => {
            if (document.hidden) {
                this.pauseCourseJobs();
            } else if (this.courseJobsInView()) {
                this.resumeCourseJobs();
            }
        });
        // Embedded, the chat is in view from the start. An overlay asks when it
        // opens and pauses when it closes; both show on the panel's hidden
        // attribute, so chat/overlay needs no hook of its own.
        if (!this.isOverlay()) {
            this.courseJobsShown();
        } else if (typeof window.MutationObserver === 'function') {
            new window.MutationObserver(() => {
                if (this.isHidden()) {
                    this.pauseCourseJobs();
                } else {
                    this.courseJobsShown();
                }
            }).observe(this.panel, {attributes: true, attributeFilter: ['hidden']});
        }
    },

    /**
     * Whether the card can be seen: the tab in front and the panel open.
     *
     * @return {boolean}
     */
    courseJobsInView() {
        return !document.hidden && !(this.isOverlay() && this.isHidden());
    },

    /**
     * The chat came into view (embedded at once, an overlay on opening).
     *
     * @return {void}
     */
    courseJobsShown() {
        if (!this.jobs) {
            return;
        }
        if (!this.jobs.seen) {
            this.jobs.seen = true;
            this.checkCourseJobs(true);
            return;
        }
        this.resumeCourseJobs();
    },

    /**
     * An answer arrived: the agent may just have started a course.
     *
     * The turn does not say which tools ran, and the model announces starts
     * it did not make (ai_suite#205, 23.11.). So the block asks once after
     * every fresh answer -- one cheap read next to a model turn, and only for
     * persons who may use the course author. Already polling, it waits for
     * the next tick.
     *
     * @param {HTMLElement} node The answer's bubble.
     * @return {void}
     */
    courseJobsAfterTurn(node) {
        if (!this.jobs || !this.jobs.seen) {
            return;
        }
        this.settleAgentCourseCards(node);
        if (this.jobs.timer === null && !this.jobs.paused && !this.jobs.busy) {
            this.checkCourseJobs(true);
        }
    },

    /**
     * Ask for the person's jobs.
     *
     * @param {boolean} fresh Whether a new 30-minute stretch begins (first look, after a turn, "Check again").
     * @return {Promise|null}
     */
    checkCourseJobs(fresh) {
        const jobs = this.jobs;
        if (!jobs || jobs.inflight) {
            return null;
        }
        this.clearCourseJobTimer();
        if (fresh) {
            jobs.started = Date.now();
            jobs.ended = false;
            jobs.checkfailed = false;
        }
        jobs.inflight = true;
        return this.courseJobStrings()
            .then(() => Ajax.call([{methodname: FN.list, args: {}}], true, true, true)[0])
            .then((response) => this.courseJobsReceived((response && response.jobs) || []))
            .catch(() => this.courseJobCheckFailed())
            .then(() => {
                jobs.inflight = false;
                return null;
            });
    },

    /**
     * Load the strings once; every later call is answered from the cache.
     *
     * @return {Promise}
     */
    courseJobStrings() {
        if (!this.jobs.ready) {
            this.jobs.ready = getStrings(STRING_KEYS.map((key) => ({key: key, component: COMPONENT})));
        }
        return this.jobs.ready;
    },

    /**
     * Show the newest job whose note the person has not closed.
     *
     * @param {Array} list The jobs, newest first.
     * @return {Promise|null}
     */
    courseJobsReceived(list) {
        const jobs = this.jobs;
        const closed = this.courseJobClosedTokens();
        const job = list.find((item) => item && item.token && closed.indexOf(item.token) === -1) || null;
        const previous = jobs.current;
        if (!job) {
            this.clearCourseJobTimer();
            if (previous && !this.courseJobClosable(previous.status)) {
                // It was open and is gone from the list: discarded elsewhere or expired.
                return this.showCourseJob(Object.assign({}, previous, {status: 'gone'}), true);
            }
            if (!previous) {
                this.hideCourseJob();
            }
            return null;
        }
        const changed = !previous || previous.token !== job.token || previous.status !== job.status;
        if (changed) {
            jobs.error = '';
        }
        if (job.status === 'revising' && previous && previous.status !== 'revising') {
            jobs.comment = '';
        }
        if (job.status !== 'review') {
            jobs.outline = null;
            const shown = this.showCourseJob(job, changed);
            this.scheduleCourseJobs(job.status);
            return shown;
        }
        this.clearCourseJobTimer();
        if (!changed && jobs.outline) {
            return this.showCourseJob(job, false);
        }
        return Ajax.call([{methodname: FN.outline, args: {token: job.token}}], true, true, true)[0]
            .then((outline) => {
                jobs.outline = outline;
                return this.showCourseJob(job, changed);
            })
            .catch((ex) => {
                // error_jobnotreview: decided between the two reads; error_joboutline: nothing to confirm.
                jobs.outline = null;
                jobs.error = (ex && ex.message) || '';
                jobs.ended = true;
                return this.showCourseJob(job, changed);
            });
    },

    /**
     * Asking failed (offline, signed out, switched off). Say so only on a card that is there.
     *
     * @return {Promise|null}
     */
    courseJobCheckFailed() {
        const jobs = this.jobs;
        this.clearCourseJobTimer();
        if (!jobs.current) {
            return null;
        }
        jobs.ended = true;
        jobs.checkfailed = true;
        return this.showCourseJob(jobs.current, false);
    },

    /**
     * Ask again after the interval of the status, within the 30-minute stretch.
     *
     * @param {string} status The status shown.
     * @return {void}
     */
    scheduleCourseJobs(status) {
        const jobs = this.jobs;
        this.clearCourseJobTimer();
        const interval = INTERVALS[status] || 0;
        if (!interval) {
            return;
        }
        if (Date.now() - jobs.started >= WINDOW) {
            if (!jobs.ended) {
                jobs.ended = true;
                this.showCourseJob(jobs.current, false);
            }
            return;
        }
        if (!this.courseJobsInView()) {
            jobs.paused = true;
            return;
        }
        jobs.timer = window.setTimeout(() => {
            jobs.timer = null;
            this.checkCourseJobs(false);
        }, interval);
    },

    /**
     * Stop the timer.
     *
     * @return {void}
     */
    clearCourseJobTimer() {
        if (this.jobs && this.jobs.timer !== null) {
            window.clearTimeout(this.jobs.timer);
            this.jobs.timer = null;
        }
    },

    /**
     * Out of view: stop asking, remember to ask again on return.
     *
     * @return {void}
     */
    pauseCourseJobs() {
        if (this.jobs && this.jobs.timer !== null) {
            this.clearCourseJobTimer();
            this.jobs.paused = true;
        }
    },

    /**
     * Back in view: ask once at once, with a fresh stretch.
     *
     * The 30 minutes count time in view: a tab in the background asks nothing,
     * and a person who comes back wants the state of now.
     *
     * @return {void}
     */
    resumeCourseJobs() {
        if (this.jobs && this.jobs.paused && this.courseJobsInView()) {
            this.jobs.paused = false;
            this.checkCourseJobs(true);
        }
    },

    /**
     * Confirm or discard the outline, directly at the course author.
     *
     * Asking twice is harmless there (changed false); an error is a Moodle
     * exception whose message is already in the person's language.
     *
     * @param {string} decision confirm or discard.
     * @return {Promise|null}
     */
    decideCourseJob(decision) {
        const jobs = this.jobs;
        const job = jobs.current;
        if (!job || jobs.busy || job.status !== 'review') {
            return null;
        }
        const sections = jobs.outline ? jobs.outline.sections : [];
        jobs.busy = decision;
        jobs.error = '';
        this.clearCourseJobTimer();
        this.showCourseJob(job, false);
        return Ajax.call([{methodname: FN.decide, args: {token: job.token, decision: decision}}])[0]
            .then((result) => {
                jobs.busy = '';
                jobs.outline = null;
                this.settleAgentCourseCards(null, sections);
                const status = decision === 'discard' ? 'discarded' : String(result.status || 'writing');
                const next = Object.assign({}, job, {status: status, progress: status === 'done' ? 100 : 0, stage: ''});
                jobs.started = Date.now();
                jobs.ended = false;
                const shown = this.showCourseJob(next, true);
                if (status === 'done') {
                    // The link to the course comes with the list.
                    this.checkCourseJobs(true);
                } else {
                    this.scheduleCourseJobs(status);
                }
                return shown;
            })
            .catch((ex) => this.courseJobDecisionFailed(job, ex));
    }
}, cardMethods, reviseMethods);
