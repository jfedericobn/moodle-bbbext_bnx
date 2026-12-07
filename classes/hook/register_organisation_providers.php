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

namespace bbbext_bnx\hook;

use bbbext_bnx\local\organisation\organisation_provider;

/**
 * Allows plugins to tell which organisation owns a course, for the meetings of that course.
 *
 * Callbacks add their providers with {@see self::add_provider()}. Providers are asked in the order they were added,
 * which follows the priority of the callbacks, and the first one that knows the course wins. Courses no provider knows
 * belong to the site.
 *
 * A plugin that should not change anything, for example because it is disabled, simply adds no provider.
 *
 * @package   bbbext_bnx
 * @copyright 2026 onwards, Blindside Networks Inc
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @author    Jesus Federico  (jesus [at] blindsidenetworks [dt] com)
 */
#[\core\attribute\label('Allows plugins to tell which organisation owns a course, for the meetings of that course.')]
#[\core\attribute\tags('bbbext_bnx')]
final class register_organisation_providers {
    /** @var organisation_provider[] The providers, in the order they are asked. */
    private array $providers = [];

    /**
     * Add a provider, asked after the ones added before it.
     *
     * @param organisation_provider $provider
     */
    public function add_provider(organisation_provider $provider): void {
        $this->providers[] = $provider;
    }

    /**
     * The providers, in the order they are asked.
     *
     * @return organisation_provider[]
     */
    public function get_providers(): array {
        return $this->providers;
    }
}
