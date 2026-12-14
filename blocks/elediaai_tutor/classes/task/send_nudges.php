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

declare(strict_types=1);

namespace block_elediaai_tutor\task;

use block_elediaai_tutor\local\nudge\nudger;
use core\task\scheduled_task;

/**
 * Hourly task: the proactive hints of the pilot (task58, feat16).
 *
 * Acts only with the pilot on, on working days within the sending window;
 * everything else is {@see nudger::run()}.
 *
 * @package     block_elediaai_tutor
 * @author      Christopher Reimann <christopher.reimann@eledia.de>
 * @copyright   2026 eLeDia GmbH, Berlin
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class send_nudges extends scheduled_task {
    /**
     * Return the task name shown in the scheduled tasks UI.
     *
     * @return string
     */
    public function get_name(): string {
        return get_string('task_send_nudges', 'block_elediaai_tutor');
    }

    /**
     * Send the hints that are due.
     *
     * @return void
     */
    public function execute(): void {
        $sent = nudger::run();
        mtrace("block_elediaai_tutor: {$sent} proactive hint(s) sent.");
    }
}
