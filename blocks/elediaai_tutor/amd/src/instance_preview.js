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
 * The binding preview of the instance setup (task51, feat17.AC07, AC08).
 *
 * The preview frame shows preview.php: this instance's tutor, rendered by the
 * server exactly as on the course page. Whenever a value of the setup form
 * changes, the whole form is posted into the frame (debounced by 400 ms), so
 * the frame shows the unsaved values the same way – there is no second,
 * client-side copy of the tutor's look that could drift from the real one.
 *
 * The panel around the frame stays movable by its title bar and can be
 * minimised.
 *
 * @module     block_elediaai_tutor/instance_preview
 * @copyright  2026 eLeDia GmbH, Berlin
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define(['core/pending', 'block_elediaai_tutor/icons'], function(Pending, Icons) {
    /** @var {Number} Milliseconds without a change before the form is posted. */
    const DEBOUNCE = 400;

    /**
     * Post the form into the preview frame, without saving and without the
     * form's own submit handling (validation, change checker).
     *
     * @param {HTMLFormElement} form The setup form.
     * @param {HTMLIFrameElement} frame The preview frame.
     * @param {String} url The preview address.
     */
    const post = function(form, frame, url) {
        const pending = new Pending('block_elediaai_tutor/instance_preview');
        const done = function() {
            frame.removeEventListener('load', done);
            pending.resolve();
        };
        frame.addEventListener('load', done);

        const action = form.getAttribute('action');
        const target = form.getAttribute('target');
        form.setAttribute('action', url);
        form.setAttribute('target', frame.name);
        // The prototype's submit: a field named "submit" would shadow form.submit,
        // and it fires no submit event, so the form's own handlers stay out.
        HTMLFormElement.prototype.submit.call(form);
        if (action === null) {
            form.removeAttribute('action');
        } else {
            form.setAttribute('action', action);
        }
        if (target === null) {
            form.removeAttribute('target');
        } else {
            form.setAttribute('target', target);
        }
    };

    /**
     * Make the floating panel minimisable and movable by its title bar.
     *
     * @param {HTMLElement} panel The panel.
     */
    const wirePanel = function(panel) {
        const bar = panel.querySelector('.eat-preview-float__bar');
        const toggle = panel.querySelector('[data-action="eat-preview-toggle"]');

        if (toggle) {
            toggle.addEventListener('click', function() {
                const collapsed = panel.classList.toggle('eat-preview-float--collapsed');
                toggle.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
                const icon = toggle.querySelector('svg');
                if (icon) {
                    icon.replaceWith(Icons.create(collapsed ? 'window-maximize' : 'window-minimize'));
                }
            });
        }
        if (!bar) {
            return;
        }

        let dragging = false;
        let originX = 0;
        let originY = 0;
        let baseLeft = 0;
        let baseTop = 0;
        const onMove = function(event) {
            if (!dragging) {
                return;
            }
            const rect = panel.getBoundingClientRect();
            const maxLeft = Math.max(4, window.innerWidth - rect.width - 4);
            const maxTop = Math.max(4, window.innerHeight - rect.height - 4);
            panel.style.left = Math.min(maxLeft, Math.max(4, baseLeft + (event.clientX - originX))) + 'px';
            panel.style.top = Math.min(maxTop, Math.max(4, baseTop + (event.clientY - originY))) + 'px';
            panel.style.right = 'auto';
            panel.style.bottom = 'auto';
        };
        const onUp = function() {
            dragging = false;
            document.removeEventListener('pointermove', onMove);
            document.removeEventListener('pointerup', onUp);
        };
        bar.addEventListener('pointerdown', function(event) {
            if (event.target.closest('[data-action="eat-preview-toggle"]')) {
                return;
            }
            const rect = panel.getBoundingClientRect();
            baseLeft = rect.left;
            baseTop = rect.top;
            originX = event.clientX;
            originY = event.clientY;
            dragging = true;
            document.addEventListener('pointermove', onMove);
            document.addEventListener('pointerup', onUp);
            event.preventDefault();
        });
    };

    /**
     * Initialise the preview.
     *
     * @param {Object} config url: preview.php of this block (without sesskey; the form carries it).
     */
    const init = function(config) {
        const panel = document.querySelector('[data-region="eat-preview-float"]');
        const frame = document.querySelector('[data-region="eat-preview-frame"]');
        const form = document.querySelector('.eat-instance-shell form.mform');
        if (!panel || !frame || !form || !config || !config.url) {
            return;
        }
        wirePanel(panel);

        let timer = null;
        let waiting = null;
        const schedule = function() {
            if (timer) {
                clearTimeout(timer);
            } else {
                // Behat waits for the post, and then for the frame.
                waiting = new Pending('block_elediaai_tutor/instance_preview:debounce');
            }
            timer = setTimeout(function() {
                timer = null;
                post(form, frame, config.url);
                waiting.resolve();
            }, DEBOUNCE);
        };
        form.addEventListener('input', schedule);
        form.addEventListener('change', schedule);
        // The colour picker sets its field without an event; a release on it counts.
        form.addEventListener('mouseup', function(event) {
            if (event.target.closest('.form-colourpicker')) {
                schedule();
            }
        });
        // A file manager shows a new or removed image only in its own markup.
        if (window.MutationObserver) {
            const observer = new MutationObserver(schedule);
            form.querySelectorAll('.filemanager').forEach(function(manager) {
                observer.observe(manager, {attributes: true, attributeFilter: ['class']});
            });
        }
        // A form shown again with errors holds values the saved tutor does not have.
        if (form.querySelector('.is-invalid')) {
            schedule();
        }
    };

    return {
        init: init
    };
});
