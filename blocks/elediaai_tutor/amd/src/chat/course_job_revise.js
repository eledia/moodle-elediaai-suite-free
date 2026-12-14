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
 * Revising the course author's outline from the card (ai_suite#361, ai_suite#348).
 *
 * A comment field with a character counter, "Have outline revised", the list
 * of earlier versions with "Choose this version", and what the card shows of
 * the course author's `revision` state (the AI's own account, the changes
 * counted by the code, the limit). The card talks to the course author's
 * functions `revise_job` and `restore_job_version` directly, as it does for
 * "Yes" and "Discard"; the agent is not involved.
 *
 * Mixed into TutorChat.prototype by block_elediaai_tutor/chat/course_jobs.
 *
 * @module     block_elediaai_tutor/chat/course_job_revise
 * @copyright  2026 eLeDia GmbH, Berlin
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';

/** @var {string} The block's language component. */
const COMPONENT = 'block_elediaai_tutor';

/** @var {object} The course author's functions (ajax). */
const FN = {
    revise: 'local_elediaai_coursegen_revise_job',
    restore: 'local_elediaai_coursegen_restore_job_version'
};

/** @var {string[]} Error codes after which the shown state is out of date. */
const STALE_ERRORS = [
    'error_jobnotreview', 'error_nojob', 'error_cannotdiscard', 'error_jobclaimed',
    'error_revisionlimit', 'error_unknownversion'
];

/** @var {number} Longest comment on an outline, in characters (the course author's limit). */
const COMMENT_MAX = 1000;

/**
 * A string of this block, with its placeholder filled.
 *
 * @param {string} key The string key without component.
 * @param {*} [a] The placeholder value.
 * @return {string}
 */
const text = (key, a) => M.util.get_string(key, COMPONENT, a);

// Moodle's AMD build returns only the default export of a module that has one.
export default {
    /**
     * Longest comment on an outline, in characters.
     *
     * @return {number}
     */
    courseJobCommentMax() {
        return COMMENT_MAX;
    },

    /**
     * The part of the template context that belongs to revising the outline (ai_suite#361).
     *
     * Comes from the `revision` of get_job_outline. A course author from before
     * 1.10.0 sends none: then there is no comment field and no version list,
     * and the card works as before. Texts of the course author and the AI are
     * plain text; labels with a placeholder are put together here.
     *
     * @param {object|null} outline The outline as read.
     * @return {object}
     */
    courseJobRevisionContext(outline) {
        const jobs = this.jobs;
        const revision = outline && outline.revision ? outline.revision : null;
        if (!revision) {
            return {hasrevision: false};
        }
        const versions = (revision.versions || []).map((v) => ({
            version: v.version,
            current: !!v.current,
            label: v.version === 0 ? text('coursejob_version_first') : text('coursejob_version_n', v.version),
            meta: text('coursejob_version_sections', v.sections),
            hascomment: !!v.comment,
            commentlabel: v.comment ? text('coursejob_version_comment', v.comment) : '',
            currentlabel: text('coursejob_version_current'),
            restorelabel: text('coursejob_version_restore',
                v.version === 0 ? text('coursejob_version_first') : text('coursejob_version_n', v.version))
        }));
        const changes = (revision.changes || []).map((c) => ({text: c}));
        const comment = String(jobs.comment || '');
        const canrevise = !!revision.can_revise;
        return {
            hasrevision: true,
            canrevise: canrevise,
            limitreached: !canrevise && (revision.left || 0) <= 0,
            usedlabel: text('coursejob_revisions_used', {number: revision.number, limit: revision.limit}),
            limitlabel: text('coursejob_revisions_limit', revision.limit),
            commentid: jobs.headingid + '-comment',
            commentmax: COMMENT_MAX,
            comment: comment,
            counterlabel: text('coursejob_comment_counter', Math.max(0, COMMENT_MAX - comment.length)),
            hasaccount: !!revision.changes_summary,
            account: revision.changes_summary || '',
            haschanges: changes.length > 0,
            changes: changes,
            hasversions: versions.length > 1,
            versions: versions,
            revisionerror: revision.error ? text('coursejob_revision_failed', revision.error) : ''
        };
    },

    /**
     * Show how many characters of the comment are left, in the counter's own status region.
     *
     * @param {HTMLTextAreaElement} field The comment field.
     * @return {void}
     */
    updateCommentCounter(field) {
        const counter = this.jobs.slot.querySelector('[data-region="course-job-comment-counter"]');
        if (counter) {
            counter.textContent = text('coursejob_comment_counter', Math.max(0, this.courseJobCommentMax() - field.value.length));
        }
    },

    /**
     * Send the comment on the outline; the course author revises it in the background.
     *
     * @return {Promise|null}
     */
    reviseCourseJob() {
        const jobs = this.jobs;
        const job = jobs.current;
        if (!job || jobs.busy || job.status !== 'review') {
            return null;
        }
        const comment = String(jobs.comment || '').trim().slice(0, this.courseJobCommentMax());
        if (comment === '') {
            jobs.error = text('coursejob_revise_empty');
            return this.showCourseJob(job, false);
        }
        jobs.busy = 'revise';
        jobs.error = '';
        this.clearCourseJobTimer();
        this.showCourseJob(job, false);
        return Ajax.call([{methodname: FN.revise, args: {token: job.token, comment: comment}}])[0]
            .then(() => {
                jobs.busy = '';
                jobs.outline = null;
                jobs.comment = '';
                jobs.started = Date.now();
                jobs.ended = false;
                const next = Object.assign({}, job, {status: 'revising', progress: 0, stage: ''});
                const shown = this.showCourseJob(next, true);
                this.scheduleCourseJobs('revising');
                return shown;
            })
            .catch((ex) => this.courseJobDecisionFailed(job, ex));
    },

    /**
     * Make an earlier version the current outline (no AI call, no count).
     *
     * @param {number} version The number of the version, 0 is the first outline.
     * @return {Promise|null}
     */
    restoreCourseJob(version) {
        const jobs = this.jobs;
        const job = jobs.current;
        if (!job || jobs.busy || job.status !== 'review' || !Number.isInteger(version)) {
            return null;
        }
        jobs.busy = 'restore';
        jobs.error = '';
        this.showCourseJob(job, false);
        return Ajax.call([{methodname: FN.restore, args: {token: job.token, version: version}}])[0]
            .then(() => {
                jobs.busy = '';
                jobs.outline = null;
                // The outline of now comes with the next read; the state line says it.
                jobs.current = null;
                return this.checkCourseJobs(true);
            })
            .catch((ex) => this.courseJobDecisionFailed(job, ex));
    },

    /**
     * A decision, revision or return failed: say so on the card, refresh when it is out of date.
     *
     * @param {object} job The job shown.
     * @param {object} ex The exception.
     * @return {Promise}
     */
    courseJobDecisionFailed(job, ex) {
        const jobs = this.jobs;
        jobs.busy = '';
        jobs.error = (ex && ex.message) || text('coursejob_decisionfailed');
        const shown = this.showCourseJob(job, false);
        if (ex && STALE_ERRORS.indexOf(ex.errorcode) !== -1) {
            // Decided elsewhere (agent, course author page, cleanup): fetch the state of now.
            this.checkCourseJobs(true);
        }
        return shown;
    }
};
