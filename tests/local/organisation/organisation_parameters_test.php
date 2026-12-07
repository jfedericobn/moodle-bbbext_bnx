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

use bbbext_bnx\bigbluebuttonbn\action_url_addons;
use bbbext_bnx\hook\register_organisation_providers;

/**
 * Tests for the values of a meeting create request that belong to the organisation that owns the course.
 *
 * @package   bbbext_bnx
 * @copyright 2026 onwards, Blindside Networks Inc
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @author    Jesus Federico  (jesus [at] blindsidenetworks [dt] com)
 */
#[\PHPUnit\Framework\Attributes\CoversClass(organisation_parameters::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(organisation::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(action_url_addons::class)]
final class organisation_parameters_test extends \advanced_testcase {
    /** @var string The domain of the test organisation. */
    protected const DOMAIN = 'https://tenant.example.org';

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
    }

    /**
     * An organisation with its own domain and name.
     *
     * @param string $wwwroot
     * @param string $name
     * @return organisation
     */
    protected function make_organisation(string $wwwroot = self::DOMAIN, string $name = 'Tenant'): organisation {
        return new class ($wwwroot, $name) extends site_organisation {
            /**
             * Create the organisation.
             *
             * @param string $wwwroot
             * @param string $name
             */
            public function __construct(
                /** @var string Its domain */
                private string $wwwroot,
                /** @var string Its name */
                private string $name,
            ) {
            }

            #[\Override]
            public function get_id(): string {
                return 'other';
            }

            #[\Override]
            public function get_name(): string {
                return $this->name;
            }

            #[\Override]
            public function get_wwwroot(): string {
                return $this->wwwroot;
            }
        };
    }

    /**
     * Make every course belong to an organisation.
     *
     * @param organisation $organisation
     */
    protected function use_organisation(organisation $organisation): void {
        $provider = new class ($organisation) implements organisation_provider {
            /**
             * Create the provider.
             *
             * @param organisation $organisation the organisation of every course
             */
            public function __construct(
                /** @var organisation The organisation of every course */
                private organisation $organisation,
            ) {
            }

            #[\Override]
            public function for_course(int $courseid): organisation {
                return $this->organisation;
            }
        };
        $this->redirectHook(
            register_organisation_providers::class,
            fn(register_organisation_providers $hook) => $hook->add_provider($provider)
        );
    }

    /**
     * The create request as the BigBlueButton module builds it, from the current request.
     *
     * @return array the data and the metadata
     */
    protected function module_request(): array {
        global $CFG;

        $data = ['meetingID' => 'abc', 'logoutURL' => $CFG->wwwroot . '/mod/bigbluebuttonbn/bbb_view.php?action=logout&id=1'];
        $metadata = [
            'bbb-origin-server-name' => parse_url($CFG->wwwroot, PHP_URL_HOST),
            'bbb-origin-server-common-name' => '',
            'bbb-recording-ready-url' => $CFG->wwwroot .
                '/mod/bigbluebuttonbn/bbb_broker.php?action=recording_ready&bigbluebuttonbn=1',
            'analytics-callback-url' => $CFG->wwwroot .
                '/mod/bigbluebuttonbn/bbb_broker.php?action=meeting_events&bigbluebuttonbn=1',
            'bbb-context-name' => 'Course',
        ];
        return [$data, $metadata];
    }

    /**
     * URLs of this site move to the organisation's domain; anything else is left alone.
     */
    public function test_rebase_url(): void {
        global $CFG;

        $current = rtrim($CFG->wwwroot, '/');
        $organisation = $this->make_organisation();

        $this->assertSame(self::DOMAIN . '/mod/x.php?a=1', $organisation->rebase_url($current . '/mod/x.php?a=1'));
        $this->assertSame(self::DOMAIN, $organisation->rebase_url($current));
        $this->assertSame(self::DOMAIN . '?a=1', $organisation->rebase_url($current . '?a=1'));
        $this->assertSame(self::DOMAIN . '#top', $organisation->rebase_url($current . '#top'));
        // Other sites, including one whose address starts like this one, are not changed.
        $this->assertSame('https://other.example.org/x', $organisation->rebase_url('https://other.example.org/x'));
        $this->assertSame($current . 'extra/x.php', $organisation->rebase_url($current . 'extra/x.php'));

        // The site, and any organisation on the same domain, change nothing.
        $this->assertSame($current . '/mod/x.php', (new site_organisation())->rebase_url($current . '/mod/x.php'));
        $this->assertSame($current, (new site_organisation())->get_wwwroot());
        $this->assertSame($current . '/x', $this->make_organisation($current)->rebase_url($current . '/x'));
    }

    /**
     * Courses of the site keep the request exactly as the module builds it.
     */
    public function test_site_changes_nothing(): void {
        $course = $this->getDataGenerator()->create_course();
        $bbb = $this->getDataGenerator()->create_module('bigbluebuttonbn', ['course' => $course->id]);
        [$data, $metadata] = $this->module_request();

        $this->assertSame(['data' => [], 'metadata' => []], organisation_parameters::for_create((int) $bbb->id, $data, $metadata));
        $result = (new action_url_addons())->execute('create', $data, $metadata, (int) $bbb->id);
        $this->assertSame([], $result['metadata']);
        $this->assertArrayNotHasKey('logoutURL', $result['data']);
    }

    /**
     * Courses of an organisation with its own domain use that domain and the organisation's name.
     */
    public function test_organisation_with_domain(): void {
        global $CFG;

        $course = $this->getDataGenerator()->create_course();
        $bbb = $this->getDataGenerator()->create_module('bigbluebuttonbn', ['course' => $course->id]);
        $this->use_organisation($this->make_organisation());
        [$data, $metadata] = $this->module_request();
        $current = rtrim($CFG->wwwroot, '/');

        $expected = [
            'data' => [
                'logoutURL' => self::DOMAIN . '/mod/bigbluebuttonbn/bbb_view.php?action=logout&id=1',
            ],
            'metadata' => [
                'analytics-callback-url' => self::DOMAIN .
                    '/mod/bigbluebuttonbn/bbb_broker.php?action=meeting_events&bigbluebuttonbn=1',
                'bbb-recording-ready-url' => self::DOMAIN .
                    '/mod/bigbluebuttonbn/bbb_broker.php?action=recording_ready&bigbluebuttonbn=1',
                'bbb-origin-server-name' => 'tenant.example.org',
                'bbb-origin-server-common-name' => 'Tenant',
            ],
        ];
        $this->assertSame($expected, organisation_parameters::for_create((int) $bbb->id, $data, $metadata));
        $this->assertStringStartsWith($current, $data['logoutURL']);

        // The addon returns them for create requests only, alongside its other parameters.
        $result = (new action_url_addons())->execute('create', $data, $metadata, (int) $bbb->id);
        $this->assertSame($expected['metadata'], $result['metadata']);
        $this->assertSame($expected['data']['logoutURL'], $result['data']['logoutURL']);
        $result = (new action_url_addons())->execute('join', $data, $metadata, (int) $bbb->id);
        $this->assertSame([], $result['metadata']);
        $this->assertArrayNotHasKey('logoutURL', $result['data']);
    }

    /**
     * Values the module did not send are not added, and an organisation on the site's domain only changes the name.
     */
    public function test_only_values_sent(): void {
        global $CFG;

        $course = $this->getDataGenerator()->create_course();
        $bbb = $this->getDataGenerator()->create_module('bigbluebuttonbn', ['course' => $course->id]);
        $this->use_organisation($this->make_organisation(rtrim($CFG->wwwroot, '/')));
        [$data, $metadata] = $this->module_request();
        unset($metadata['bbb-recording-ready-url'], $metadata['analytics-callback-url']);

        $this->assertSame(
            ['data' => [], 'metadata' => ['bbb-origin-server-common-name' => 'Tenant']],
            organisation_parameters::for_create((int) $bbb->id, $data, $metadata)
        );
    }

    /**
     * The BigBlueButton module sends the organisation's values in the create request it signs.
     */
    public function test_create_request(): void {
        if (!defined('TEST_MOD_BIGBLUEBUTTONBN_MOCK_SERVER')) {
            // The module builds its request URLs from the mock server while testing.
            $this->markTestSkipped('The TEST_MOD_BIGBLUEBUTTONBN_MOCK_SERVER constant must be defined to run this test');
        }
        $course = $this->getDataGenerator()->create_course();
        $bbb = $this->getDataGenerator()->create_module('bigbluebuttonbn', ['course' => $course->id]);
        $this->use_organisation($this->make_organisation());
        [$data, $metadata] = $this->module_request();

        $method = new \ReflectionMethod(\mod_bigbluebuttonbn\local\proxy\bigbluebutton_proxy::class, 'action_url');
        $url = $method->invoke(null, 'create', $data, $metadata, (int) $bbb->id);
        parse_str((string) parse_url($url, PHP_URL_QUERY), $params);

        $this->assertSame(self::DOMAIN . '/mod/bigbluebuttonbn/bbb_view.php?action=logout&id=1', $params['logoutURL']);
        $broker = self::DOMAIN . '/mod/bigbluebuttonbn/bbb_broker.php';
        $this->assertStringStartsWith($broker, $params['meta_analytics-callback-url']);
        $this->assertStringStartsWith($broker, $params['meta_bbb-recording-ready-url']);
        $this->assertSame('tenant.example.org', $params['meta_bbb-origin-server-name']);
        $this->assertSame('Tenant', $params['meta_bbb-origin-server-common-name']);
        $this->assertSame('Course', $params['meta_bbb-context-name']);
        $this->assertArrayHasKey('checksum', $params);
    }
}
