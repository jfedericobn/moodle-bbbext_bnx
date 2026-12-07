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

use bbbext_bnx\hook\register_organisation_providers;

/**
 * Finds the organisation that owns a course.
 *
 * Every value sent to BigBlueButton that belongs to the organisation of a course, rather than to the current user or
 * page, should come from here. BNX and other extensions use it the same way:
 *
 *     $organisation = organisation_service::get_service()->for_instance($instanceid);
 *
 * Providers are collected once through {@see register_organisation_providers}, and each course is only looked up once.
 *
 * @package   bbbext_bnx
 * @copyright 2026 onwards, Blindside Networks Inc
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @author    Jesus Federico  (jesus [at] blindsidenetworks [dt] com)
 */
class organisation_service {
    /** @var organisation_provider[]|null The registered providers, once collected. */
    private ?array $providers = null;

    /** @var organisation[] The organisation of each course looked up so far, by course id. */
    private array $organisations = [];

    /**
     * Get the shared service.
     *
     * @return self
     */
    public static function get_service(): self {
        return \core\di::get(self::class);
    }

    /**
     * The organisation that owns a course.
     *
     * @param int $courseid
     * @return organisation
     */
    public function for_course(int $courseid): organisation {
        return $this->organisations[$courseid] ??= $this->resolve($courseid);
    }

    /**
     * The organisation that owns the course of a BigBlueButton activity.
     *
     * @param int $instanceid the bigbluebuttonbn id
     * @return organisation the organisation, or the site when the activity does not exist
     */
    public function for_instance(int $instanceid): organisation {
        global $DB;

        $courseid = $DB->get_field('bigbluebuttonbn', 'course', ['id' => $instanceid]);
        return $courseid ? $this->for_course((int) $courseid) : new site_organisation();
    }

    /**
     * Forget the providers and organisations found so far.
     */
    public function reset(): void {
        $this->providers = null;
        $this->organisations = [];
    }

    /**
     * The registered providers, in the order they are asked.
     *
     * @return organisation_provider[]
     */
    protected function get_providers(): array {
        if ($this->providers === null) {
            $hook = new register_organisation_providers();
            \core\di::get(\core\hook\manager::class)->dispatch($hook);
            $this->providers = $hook->get_providers();
        }
        return $this->providers;
    }

    /**
     * Ask each provider in turn, then the site.
     *
     * @param int $courseid
     * @return organisation
     */
    protected function resolve(int $courseid): organisation {
        foreach ($this->get_providers() as $provider) {
            try {
                $organisation = $provider->for_course($courseid);
            } catch (\Throwable $e) {
                // The course may belong to another organisation than the current user's: never fall back to the site.
                debugging(
                    'Could not find the organisation of course ' . $courseid . ' with ' . get_class($provider) . ': ' .
                        get_class($e),
                    DEBUG_DEVELOPER
                );
                return new unresolved_organisation();
            }
            if ($organisation !== null) {
                return $organisation;
            }
        }
        return (new site_provider())->for_course($courseid);
    }
}
