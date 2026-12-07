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

namespace bbbext_bnx\local\organisation;

/**
 * Tells which organisation owns a course.
 *
 * Plugins register providers through {@see \bbbext_bnx\hook\register_organisation_providers}. A provider only answers
 * for the courses it knows about and returns null for the others, so that the next provider, and finally the site, can
 * answer.
 *
 * @package   bbbext_bnx
 * @copyright 2026 onwards, Blindside Networks Inc
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @author    Jesus Federico  (jesus [at] blindsidenetworks [dt] com)
 */
interface organisation_provider {
    /**
     * The organisation that owns a course.
     *
     * @param int $courseid
     * @return organisation|null the organisation, or null when this provider does not know the course
     */
    public function for_course(int $courseid): ?organisation;
}
