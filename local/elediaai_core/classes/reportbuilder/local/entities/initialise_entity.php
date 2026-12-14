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
 * initialise() for report entities on Moodle 4.5 and 5.x alike.
 *
 * @package    local_elediaai_core
 * @copyright  2026 eLeDia GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_elediaai_core\reportbuilder\local\entities;

/**
 * Registers columns, filters and conditions of an entity.
 *
 * Moodle 4.5 declares base::initialise() abstract and leaves it to every
 * entity; from 5.0 on base has a default that adds get_available_columns(),
 * get_available_filters() and get_available_conditions() (which defaults to
 * the filters). Without its own initialise() an entity is a fatal error on
 * 4.5. This trait does exactly what the 5.x default does, so nothing changes
 * on 5.x.
 */
trait initialise_entity {
    /**
     * Add the entity's columns, filters and conditions.
     *
     * @return self
     */
    public function initialise(): self {
        foreach ($this->get_available_columns() as $column) {
            $this->add_column($column);
        }
        if (method_exists($this, 'get_available_filters')) {
            foreach ($this->get_available_filters() as $filter) {
                $this->add_filter($filter);
            }
        }
        $conditions = method_exists($this, 'get_available_conditions')
            ? $this->get_available_conditions()
            : $this->get_filters();
        foreach ($conditions as $condition) {
            $this->add_condition($condition);
        }
        return $this;
    }
}
