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
 * The organisation that owns a course, as its meetings present it to BigBlueButton.
 *
 * On most sites this is the site itself. A plugin can provide other organisations, for example one per tenant, through
 * {@see organisation_provider}. Meetings then use the values of the organisation that owns their course, whoever
 * starts them, instead of values that depend on the current user or page.
 *
 * This is an abstract class rather than an interface so that new values can be added later with a default that keeps
 * the current behaviour, without breaking existing providers.
 *
 * @package   bbbext_bnx
 * @copyright 2026 onwards, Blindside Networks Inc
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @author    Jesus Federico  (jesus [at] blindsidenetworks [dt] com)
 */
abstract class organisation {
    /** @var string The logo source that uses the full logo. */
    public const SOURCE_SITE_LOGO = 'site_logo';

    /** @var string The logo source that uses the compact logo. */
    public const SOURCE_COMPACT_LOGO = 'compact_logo';

    /**
     * An identifier that is unique among the organisations of this site, for example 'site' or 'tenant-3'.
     *
     * @return string
     */
    abstract public function get_id(): string;

    /**
     * The name of the organisation, as plain text.
     *
     * @return string
     */
    abstract public function get_name(): string;

    /**
     * The logo of the organisation.
     *
     * @param string $source {@see self::SOURCE_SITE_LOGO} or {@see self::SOURCE_COMPACT_LOGO}
     * @return \moodle_url|null the logo, or null when the organisation has no logo for this source
     */
    abstract public function get_logo_url(string $source): ?\moodle_url;

    /**
     * The address of the site as the organisation uses it, for the URLs BigBlueButton calls back or downloads from.
     *
     * By default this is the address of the current request, as it has always been. An organisation with its own
     * domain on the same site returns that domain instead.
     *
     * @return string the address, without a trailing slash
     */
    public function get_wwwroot(): string {
        global $CFG;

        return rtrim($CFG->wwwroot, '/');
    }

    /**
     * Move a URL of this site from the address of the current request to the organisation's address.
     *
     * URLs of other sites, and all URLs when both addresses are the same, are returned unchanged.
     *
     * @param string $url
     * @return string
     */
    public function rebase_url(string $url): string {
        global $CFG;

        $current = rtrim($CFG->wwwroot, '/');
        $own = $this->get_wwwroot();
        if ($own === $current || !str_starts_with($url, $current)) {
            return $url;
        }
        $rest = substr($url, strlen($current));
        if ($rest !== '' && !in_array($rest[0], ['/', '?', '#'], true)) {
            // Another site whose address starts the same way, for example https://example.com.au.
            return $url;
        }
        return $own . $rest;
    }
}
