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

/**
 * Allows plugins to choose the logo sent to BigBlueButton when a meeting is created.
 *
 * The hook starts with the logo of the theme for the current page, chosen by the logo source setting. A callback may
 * replace it, for example with the logo of the organisation that owns the course, or remove it so that BigBlueButton
 * shows its own logo. It is only dispatched when the logo is enabled for the activity.
 *
 * @package   bbbext_bnx
 * @copyright 2026 onwards, Blindside Networks Inc
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @author    Jesus Federico  (jesus [at] blindsidenetworks [dt] com)
 */
#[\core\attribute\label('Allows plugins to choose the logo sent to BigBlueButton when a meeting is created.')]
#[\core\attribute\tags('bbbext_bnx')]
final class meeting_logo {
    /** @var string The source that uses the site logo. */
    public const SOURCE_SITE_LOGO = 'site_logo';

    /** @var string The source that uses the compact logo. */
    public const SOURCE_COMPACT_LOGO = 'compact_logo';

    /**
     * Create the hook.
     *
     * @param int $instanceid id of the BigBlueButton activity
     * @param int $courseid id of the course of the activity
     * @param string $source the logo source setting, {@see self::SOURCE_SITE_LOGO} or {@see self::SOURCE_COMPACT_LOGO}
     * @param string $url the logo URL, initially the logo of the theme; empty for no logo
     */
    public function __construct(
        /** @var int Id of the BigBlueButton activity */
        public readonly int $instanceid,
        /** @var int Id of the course of the activity */
        public readonly int $courseid,
        /** @var string The logo source setting */
        public readonly string $source,
        /** @var string The logo URL; empty for no logo */
        private string $url,
    ) {
    }

    /**
     * Get the logo URL that will be sent.
     *
     * @return string the URL, or an empty string for no logo
     */
    public function get_url(): string {
        return $this->url;
    }

    /**
     * Replace the logo URL that will be sent.
     *
     * @param string $url the URL, or an empty string so that BigBlueButton shows its own logo
     */
    public function set_url(string $url): void {
        $this->url = $url;
    }
}
