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

use block_elediaai_tutor\local\usage_meter;
use core\task\scheduled_task;

/**
 * Daily task: delete usage rows older than the core's turn retention (task33).
 *
 * @package     block_elediaai_tutor
 * @author      Christopher Reimann <christopher.reimann@eledia.de>
 * @copyright   2026 eLeDia GmbH, Berlin
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class prune_usage extends scheduled_task {
    /**
     * Return the task name shown in the scheduled tasks UI.
     *
     * @return string
     */
    public function get_name(): string {
        return get_string('task_prune_usage', 'block_elediaai_tutor');
    }

    /**
     * Delete the expired rows.
     *
     * @return void
     */
    public function execute(): void {
        $removed = usage_meter::prune();
        mtrace("block_elediaai_tutor: {$removed} usage row(s) past the retention deleted.");
        // Feedback on answers follows the same retention (q16, task45).
        $removed = \block_elediaai_tutor\local\feedback::prune();
        mtrace("block_elediaai_tutor: {$removed} feedback row(s) past the retention deleted.");
    }
}
