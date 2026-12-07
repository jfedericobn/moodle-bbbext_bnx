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
 * The values of a meeting create request that belong to the organisation that owns the course.
 *
 * The BigBlueButton module builds these from the current request, so on a site where organisations have their own
 * domain they would use the domain of whoever starts the meeting. They are replaced with the values of the organisation
 * that owns the course of the meeting.
 *
 * Nothing is returned for courses of the site, so their requests stay exactly as the module builds them.
 *
 * @package   bbbext_bnx
 * @copyright 2026 onwards, Blindside Networks Inc
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @author    Jesus Federico  (jesus [at] blindsidenetworks [dt] com)
 */
class organisation_parameters {
    /** @var string[] Metadata holding URLs that BigBlueButton calls back. */
    public const CALLBACK_METADATA = [
        'analytics-callback-url',
        'bbb-recording-ready-url',
    ];

    /** @var string[] Data holding URLs of this site. */
    public const URL_DATA = [
        'logoutURL',
    ];

    /**
     * The values to replace in a create request.
     *
     * @param int $instanceid the bigbluebuttonbn id
     * @param array $data the data of the request, as built so far
     * @param array $metadata the metadata of the request, without the meta_ prefix, as built so far
     * @return array the values that change, in 'data' and 'metadata'
     */
    public static function for_create(int $instanceid, array $data, array $metadata): array {
        $organisation = organisation_service::get_service()->for_instance($instanceid);
        if ($organisation->get_id() === (new site_organisation())->get_id()) {
            return ['data' => [], 'metadata' => []];
        }

        $newdata = [];
        foreach (self::URL_DATA as $key) {
            if (isset($data[$key]) && ($url = $organisation->rebase_url((string) $data[$key])) !== $data[$key]) {
                $newdata[$key] = $url;
            }
        }

        $newmetadata = [];
        foreach (self::CALLBACK_METADATA as $key) {
            if (isset($metadata[$key]) && ($url = $organisation->rebase_url((string) $metadata[$key])) !== $metadata[$key]) {
                $newmetadata[$key] = $url;
            }
        }
        if (array_key_exists('bbb-origin-server-name', $metadata)) {
            $host = parse_url($organisation->get_wwwroot(), PHP_URL_HOST);
            if ($host && $host !== $metadata['bbb-origin-server-name']) {
                $newmetadata['bbb-origin-server-name'] = $host;
            }
        }
        if (array_key_exists('bbb-origin-server-common-name', $metadata)) {
            $name = $organisation->get_name();
            if ($name !== '' && $name !== $metadata['bbb-origin-server-common-name']) {
                $newmetadata['bbb-origin-server-common-name'] = $name;
            }
        }

        return ['data' => $newdata, 'metadata' => $newmetadata];
    }
}
