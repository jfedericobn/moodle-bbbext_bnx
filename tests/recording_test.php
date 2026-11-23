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

namespace bbbext_bnx;

use mod_bigbluebuttonbn\instance;
use mod_bigbluebuttonbn\local\config;
use mod_bigbluebuttonbn\local\connection_resolver;
use mod_bigbluebuttonbn\test\testcase_helper_trait;

/**
 * Tests that BNX fetches recordings from the server of their activity.
 *
 * @package   bbbext_bnx
 * @copyright 2026 onwards, Blindside Networks Inc
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(recording::class)]
final class recording_test extends \advanced_testcase {
    use testcase_helper_trait;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
    }

    /**
     * Skip a test on Moodle versions where mod_bigbluebuttonbn uses the site server for every activity.
     */
    protected function require_activity_connections(): void {
        if (!class_exists(connection_resolver::class)) {
            $this->markTestSkipped('This Moodle version uses the site server for every activity.');
        }
    }

    /**
     * Send the activities of a course to another server.
     *
     * @param int $courseid
     * @param string $serverurl
     */
    protected function use_server_for_course(int $courseid, string $serverurl): void {
        $connection = new \mod_bigbluebuttonbn\local\connection(
            $serverurl,
            config::get('shared_secret'),
            config::get('checksum_algorithm')
        );
        $this->redirectHook(
            \mod_bigbluebuttonbn\hook\resolve_connection::class,
            function ($hook) use ($courseid, $connection): void {
                if ($hook->courseid == $courseid) {
                    $hook->set_connection($connection);
                }
            }
        );
        // Connections are kept for the rest of the request once resolved.
        \cache::make_from_params(\cache_store::MODE_REQUEST, 'mod_bigbluebuttonbn', 'connections')->purge();
    }

    /**
     * Create an activity with one recording on the mock server.
     *
     * @return instance
     */
    protected function create_instance_with_recording(): instance {
        $this->initialise_mock_server();
        $course = $this->getDataGenerator()->create_course();
        $this->setAdminUser();
        $recordings = $this->create_activity_with_recordings($course, instance::TYPE_ALL, [['name' => 'Recording 1']]);
        return instance::get_from_instanceid($recordings['activity']->id);
    }

    /**
     * With no other server chosen, recordings are fetched from the site server, as before.
     */
    public function test_site_server(): void {
        $instance = $this->create_instance_with_recording();

        $recordings = recording::get_recordings_for_instance($instance);
        $this->assertCount(1, $recordings);
        $this->assertSame('Recording 1', reset($recordings)->get('name'));
    }

    /**
     * Recordings are fetched from the server of their activity, not from the site server.
     */
    public function test_activity_server(): void {
        $this->require_activity_connections();
        $instance = $this->create_instance_with_recording();
        // In unit tests the site server is the mock server; another server is used exactly as given.
        $mockurl = TEST_MOD_BIGBLUEBUTTONBN_MOCK_SERVER;
        $otherurl = preg_replace('#/[^/]+/?$#', '/' . sha1('another server'), $mockurl);
        $this->assertNotSame($mockurl, $otherurl);

        // An activity on a server without the recording does not list it, although the site server has it.
        $this->use_server_for_course($instance->get_course_id(), $otherurl);
        $this->assertCount(0, recording::get_recordings_for_instance($instance));

        // An activity on the server that has the recording lists it.
        \cache::make('mod_bigbluebuttonbn', 'recordings')->purge();
        $this->use_server_for_course($instance->get_course_id(), $mockurl);
        $this->assertCount(1, recording::get_recordings_for_instance($instance));
    }

    /**
     * Recordings of activities on different servers are grouped by server.
     */
    public function test_group_by_activity_connection(): void {
        $this->require_activity_connections();
        $generator = $this->getDataGenerator();
        $course1 = $generator->create_course();
        $course2 = $generator->create_course();
        $bbb1 = $generator->create_module('bigbluebuttonbn', ['course' => $course1->id]);
        $bbb2 = $generator->create_module('bigbluebuttonbn', ['course' => $course2->id]);
        $this->use_server_for_course($course2->id, 'https://other.example.com/bigbluebutton/');

        $records = [
            1 => (object) ['bigbluebuttonbnid' => $bbb1->id, 'recordingid' => 'a'],
            2 => (object) ['bigbluebuttonbnid' => $bbb2->id, 'recordingid' => 'b'],
            3 => (object) ['bigbluebuttonbnid' => $bbb1->id, 'recordingid' => 'c'],
        ];
        $method = new \ReflectionMethod(recording::class, 'group_by_activity_connection');
        $groups = $method->invoke(null, $records);

        $this->assertCount(2, $groups);
        $urls = array_map(fn($group) => $group['connection']->serverurl, $groups);
        $this->assertContains('https://other.example.com/bigbluebutton/', $urls);
        $this->assertContains(connection_resolver::site()->serverurl, $urls);
        foreach ($groups as $group) {
            $expected = $group['connection']->serverurl === 'https://other.example.com/bigbluebutton/' ? ['b'] : ['a', 'c'];
            $this->assertSame($expected, array_values(array_column($group['records'], 'recordingid')));
        }
    }
}
