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
 * Used when a provider failed to tell which organisation owns a course.
 *
 * The course may belong to another organisation than the current user's, so nothing that identifies an organisation
 * is used: there is no name and no logo. Values that only make things work, rather than identify the organisation, are
 * the site's.
 *
 * @package   bbbext_bnx
 * @copyright 2026 onwards, Blindside Networks Inc
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @author    Jesus Federico  (jesus [at] blindsidenetworks [dt] com)
 */
class unresolved_organisation extends site_organisation {
    #[\Override]
    public function get_id(): string {
        return 'unresolved';
    }

    #[\Override]
    public function get_name(): string {
        return '';
    }

    #[\Override]
    public function get_logo_url(string $source): ?\moodle_url {
        return null;
    }
}
