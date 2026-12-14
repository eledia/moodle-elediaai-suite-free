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
 * The course author's card in the tutor: drawing it (ai_suite#205, feat21).
 *
 * The card for one job, its announcement, closing a finished note for the
 * tab, and the rule "one active card per job" against an agent's card for the
 * same outline. Asking and deciding are in block_elediaai_tutor/chat/course_jobs,
 * which mixes these methods in.
 *
 * @module     block_elediaai_tutor/chat/course_job_card
 * @copyright  2026 eLeDia GmbH, Berlin
 * @author     Christopher Reimann <christopher.reimann@eledia.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Templates from 'core/templates';
import Notification from 'core/notification';

/** @var {string} The block's language component. */
const COMPONENT = 'block_elediaai_tutor';

/** @var {string[]} States that end with a note the person may close. */
const CLOSABLE = ['done', 'failed', 'discarded', 'gone'];

/** @var {string} sessionStorage key of the jobs whose note the person closed. */
const CLOSED_KEY = 'block_elediaai_tutor_coursejob_closed';

/**
 * A string of this block, with its placeholder filled.
 *
 * @param {string} key The string key without component.
 * @param {*} [a] The placeholder value.
 * @return {string}
 */
const text = (key, a) => M.util.get_string(key, COMPONENT, a);

/**
 * The tokens whose note the person closed in this tab.
 *
 * @return {string[]}
 */
const closedTokens = () => {
    try {
        const list = JSON.parse(window.sessionStorage.getItem(CLOSED_KEY) || '[]');
        return Array.isArray(list) ? list : [];
    } catch (e) {
        return [];
    }
};

/**
 * Remember that the person closed the note of a job.
 *
 * @param {string} token The job.
 * @return {void}
 */
const rememberClosed = (token) => {
    try {
        const list = closedTokens().filter((t) => t !== token).concat([token]).slice(-20);
        window.sessionStorage.setItem(CLOSED_KEY, JSON.stringify(list));
    } catch (e) {
        // Without storage the note comes back on the next page; nothing else depends on it.
    }
};

/**
 * Only a link into this site; the course author sends a Moodle URL, anything else is dropped.
 *
 * @param {string} url The course URL from the list.
 * @return {string}
 */
const siteUrl = (url) => {
    const root = (M.cfg.wwwroot || '') + '/';
    return typeof url === 'string' && url.indexOf(root) === 0 ? url : '';
};

/**
 * The section titles of an outline, for comparing two cards.
 *
 * @param {Array} sections Sections with a title.
 * @return {string}
 */
const sectionKey = (sections) => (sections || []).map((s) => String(s.title || '').trim()).join('\n');

// Moodle's AMD build returns only the default export of a module that has one,
// so what course_jobs.js needs from here travels as methods.
export default {
    /**
     * The card's place: an entry of the transcript, built here.
     *
     * Since 1.4.1 the card is no longer a box between transcript and
     * composer with a scroll area of its own: two scroll areas on top of each
     * other squeezed the conversation and hid the buttons (ai_suite#205). It is
     * the last entry of the transcript and scrolls with it. While there is no
     * card, the place is not in the document at all, so the engine's "newest
     * entry" (the last child of the transcript) is never an empty box.
     *
     * Not a live region of its own and kept out of the transcript's: the
     * card's changes are said once, by the announcement line outside.
     *
     * @return {HTMLElement}
     */
    createCourseJobSlot() {
        const slot = document.createElement('div');
        slot.className = 'elediaai-tutor-coursejob__slot';
        slot.dataset.region = 'course-job-card';
        slot.setAttribute('aria-live', 'off');
        return slot;
    },

    /**
     * Keep the card the last entry of the transcript.
     *
     * The engine appends each new bubble (and the typing dots) to the end
     * of the transcript, behind the card. Whatever lands behind it is moved in
     * front of it; the card itself never moves, so a focus inside it stays
     * where it is.
     *
     * @return {void}
     */
    keepCourseJobLast() {
        const log = this.log;
        if (!log || typeof window.MutationObserver !== 'function') {
            return;
        }
        new window.MutationObserver(() => {
            const slot = this.jobs ? this.jobs.slot : null;
            if (!slot || slot.parentNode !== log) {
                return;
            }
            while (slot.nextSibling) {
                log.insertBefore(slot.nextSibling, slot);
            }
        }).observe(log, {childList: true});
    },

    /**
     * Whether the reader follows the end of a transcript that scrolls itself.
     *
     * The engine's own rule (followLatest): who has not scrolled up
     * (`holding`) is followed. A fixed "within one line of the end" would
     * miss a reader the engine is still smoothly scrolling down after an
     * answer. A transcript that grows with the page is never moved here.
     *
     * @return {boolean}
     */
    courseJobReaderAtEnd() {
        return !!this.log && !this.holding && !this.scrollsWithPage();
    },

    /**
     * The tokens of jobs whose note the person closed in this tab.
     *
     * @return {string[]}
     */
    courseJobClosedTokens() {
        return closedTokens();
    },

    /**
     * Whether a status is an end the person may close the note of.
     *
     * @param {string} status The status.
     * @return {boolean}
     */
    courseJobClosable(status) {
        return CLOSABLE.indexOf(status) !== -1;
    },

    /**
     * Close the note of a finished, failed or discarded job for this tab.
     *
     * @return {void}
     */
    closeCourseJob() {
        const job = this.jobs.current;
        if (job) {
            rememberClosed(job.token);
        }
        this.hideCourseJob();
        if (this.input && !this.input.disabled) {
            this.input.focus();
        }
    },

    /**
     * Take the card away.
     *
     * @return {void}
     */
    hideCourseJob() {
        const jobs = this.jobs;
        jobs.current = null;
        jobs.outline = null;
        jobs.error = '';
        jobs.slot.innerHTML = '';
        jobs.slot.remove();
    },

    /**
     * Render the card for a job and, on a change of state, announce it.
     *
     * The focus stays where it is, unless it was inside the card the render
     * replaces (the person pressed one of its buttons): then it goes to the
     * line that says the new state.
     *
     * @param {object} job The job as in the list (status may be discarded or gone).
     * @param {boolean} announce Whether to tell screen readers.
     * @return {Promise}
     */
    showCourseJob(job, announce) {
        const jobs = this.jobs;
        jobs.current = job;
        const context = this.courseJobContext(job);
        return Templates.render('block_elediaai_tutor/course_job_card', context).then((html) => {
            if (jobs.current !== job) {
                return null;
            }
            const slot = jobs.slot;
            const hadfocus = slot.contains(document.activeElement);
            const details = slot.querySelector('details');
            const keepopen = details && slot.firstElementChild
                && slot.firstElementChild.dataset.jobtoken === job.token ? details.open : null;
            // Followed only by who already stood at the end; who reads further
            // up keeps the place.
            const follow = this.courseJobReaderAtEnd();
            slot.innerHTML = html;
            if (slot.parentNode !== this.log && this.log) {
                this.log.appendChild(slot);
            }
            const newdetails = slot.querySelector('details');
            if (newdetails && keepopen !== null) {
                newdetails.open = keepopen;
            }
            if (hadfocus) {
                const state = slot.querySelector('[data-region="course-job-state"]');
                if (state) {
                    state.focus();
                }
            }
            if (follow && !this.scrollsWithPage()) {
                this.scrollToBottom();
            }
            if (job.status === 'review') {
                this.settleAgentCourseCards(null);
            }
            if (announce) {
                this.announceCourseJob(text('coursejob_announce', {title: context.title, state: context.statelabel}));
            }
            return slot.firstElementChild;
        }).catch(Notification.exception);
    },

    /**
     * Say a change of state in the card's own polite live region.
     *
     * Emptied first, so the same sentence twice is read twice.
     *
     * @param {string} message The sentence.
     * @return {void}
     */
    announceCourseJob(message) {
        const announcer = this.jobs.announcer;
        if (!announcer) {
            return;
        }
        announcer.textContent = '';
        window.setTimeout(() => {
            announcer.textContent = message;
        }, 100);
    },

    /**
     * The template context of the card.
     *
     * The course author's texts go in as plain text; the template escapes
     * them. Labels with a placeholder are put together here.
     *
     * @param {object} job The job.
     * @return {object}
     */
    courseJobContext(job) {
        const jobs = this.jobs;
        const status = job.status;
        const outline = status === 'review' ? jobs.outline : null;
        const title = (outline && outline.title) || job.title || text('coursejob_untitled');
        const running = status === 'outlining' || status === 'writing';
        // `stage` is a sentence once the course is written ("Section 2 of 5"), a
        // bare key before (outline, review). Writing with a key left from the
        // outline means the build has not begun: 0 %, not the outline's 100 %.
        const stage = String(job.stage || '');
        const begun = status === 'writing' && !/^[a-z_]*$/.test(stage);
        const raw = status === 'writing' && !begun ? 0 : parseInt(job.progress || 0, 10) || 0;
        const progress = Math.max(0, Math.min(100, raw));
        const sections = outline ? (outline.sections || []).map((s, i) => ({
            num: i + 1,
            title: s.title || '',
            summary: s.summary || '',
            hassummary: !!s.summary
        })) : [];
        const objectives = outline ? (outline.objectives || []).filter((o) => o && o.text).map((o) => ({
            text: o.text,
            levellabel: o.levellabel ? text('coursejob_level', o.levellabel) : ''
        })) : [];
        const courseurl = status === 'done' ? siteUrl(job.course_url) : '';
        return Object.assign(this.courseJobRevisionContext(outline), {
            headingid: jobs.headingid,
            token: job.token,
            status: status,
            title: title,
            statelabel: text('coursejob_state_' + status),
            outlining: status === 'outlining',
            revising: status === 'revising',
            review: !!outline,
            writing: status === 'writing',
            done: status === 'done',
            failed: status === 'failed',
            discarded: status === 'discarded',
            gone: status === 'gone',
            showprogress: running,
            progress: progress,
            progresslabel: text('coursejob_progress', progress),
            stage: begun ? stage : '',
            stalled: (running || status === 'revising') && !!job.stalled,
            cardsummary: outline ? (outline.card_summary || '') : '',
            targetlabel: outline && outline.target ? text('coursejob_target', outline.target) : '',
            sections: sections,
            sectioncount: sections.length,
            outlinelabel: text('coursejob_outline', sections.length),
            objectives: objectives,
            hasobjectives: objectives.length > 0,
            hasdetails: sections.length > 0 || objectives.length > 0,
            courseurl: courseurl,
            reasonlabel: status === 'failed' && job.error ? text('coursejob_reason', job.error) : '',
            busy: !!jobs.busy,
            busylabel: jobs.busy ? text({
                confirm: 'coursejob_confirming', discard: 'coursejob_discarding',
                revise: 'coursejob_revising', restore: 'coursejob_restoring'
            }[jobs.busy]) : '',
            decisionerror: jobs.error,
            ended: jobs.ended,
            checkfailed: jobs.checkfailed,
            dismissable: CLOSABLE.indexOf(status) !== -1,
            hasendactions: !!courseurl || !!jobs.ended || CLOSABLE.indexOf(status) !== -1
        });
    },

    /**
     * One active card per job: the agent's card for the job the block shows gives way.
     *
     * The agent may answer a question with its own card for the same outline
     * (Max, ai_suite#205, 30.11.). Its card carries no job token, but the
     * section titles of both come from the same stored outline. Where they
     * match, the agent's buttons are switched off with a note: while the block
     * shows the outline, the decision is taken on the block's card; once
     * decided, there is nothing left to decide on the agent's. A card that
     * does not match is left alone -- a double "Yes" is harmless anyway, and a
     * late one after "Discard" is refused by the course author.
     *
     * @param {HTMLElement|null} scope Where to look (an answer), or null for the whole transcript.
     * @param {Array} [sections] The sections of the decided outline; default the outline shown.
     * @return {void}
     */
    settleAgentCourseCards(scope, sections) {
        const jobs = this.jobs;
        const outline = sections || (jobs && jobs.outline ? jobs.outline.sections : null);
        if (!outline || !outline.length || !this.log) {
            return;
        }
        const key = sectionKey(outline);
        const prefix = this.config.prefix || 'elediaai-chat';
        (scope || this.log).querySelectorAll('[data-region="confirmation-actions"]').forEach((card) => {
            if (!card.querySelector('[data-region="confirmation-outline"]')) {
                return;
            }
            const titles = Array.from(card.querySelectorAll('.' + prefix + '-confirmation__outline-section'))
                .map((el) => ({title: el.textContent}));
            const buttons = card.querySelectorAll('button');
            const open = Array.from(buttons).some((button) => !button.disabled);
            if (!open || sectionKey(titles) !== key) {
                return;
            }
            buttons.forEach((button) => {
                button.disabled = true;
            });
            const note = document.createElement('p');
            note.className = prefix + '-confirmation__hint';
            note.dataset.region = 'course-job-settled';
            note.textContent = text('coursejob_settled');
            card.appendChild(note);
        });
    }
};
