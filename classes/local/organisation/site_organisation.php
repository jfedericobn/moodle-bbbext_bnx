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
 * The site as an organisation: the values every course uses unless a provider says otherwise.
 *
 * The logo is the one of the theme, exactly as BNX has always sent it.
 *
 * @package   bbbext_bnx
 * @copyright 2026 onwards, Blindside Networks Inc
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @author    Jesus Federico  (jesus [at] blindsidenetworks [dt] com)
 */
class site_organisation extends organisation {
    #[\Override]
    public function get_id(): string {
        return 'site';
    }

    #[\Override]
    public function get_name(): string {
        return format_string(get_site()->fullname, true, ['context' => \context_system::instance(), 'escape' => false]);
    }

    #[\Override]
    public function get_logo_url(string $source): ?\moodle_url {
        global $OUTPUT;

        $url = match ($source) {
            self::SOURCE_SITE_LOGO => $OUTPUT->get_logo_url(),
            self::SOURCE_COMPACT_LOGO => $OUTPUT->get_compact_logo_url(),
            default => null,
        };
        return $url ?: null;
    }
}
