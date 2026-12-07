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
 * Tests for finding the organisation that owns a course.
 *
 * @package   bbbext_bnx
 * @copyright 2026 onwards, Blindside Networks Inc
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @author    Jesus Federico  (jesus [at] blindsidenetworks [dt] com)
 */
#[\PHPUnit\Framework\Attributes\CoversClass(organisation_service::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(site_organisation::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(site_provider::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(unresolved_organisation::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(register_organisation_providers::class)]
final class organisation_service_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
    }

    /**
     * A provider that answers for some courses with an organisation of a given id, and counts the questions.
     *
     * @param array<int, string> $answers organisation id by course id; other courses are not known
     * @param \stdClass $counter its 'count' is increased at each question
     * @param bool $fail whether the provider fails instead of answering
     * @return organisation_provider
     */
    protected function make_provider(array $answers, \stdClass $counter, bool $fail = false): organisation_provider {
        return new class ($answers, $counter, $fail) implements organisation_provider {
            /**
             * Create the provider.
             *
             * @param array $answers organisation id by course id
             * @param \stdClass $counter counts the questions
             * @param bool $fail whether to fail
             */
            public function __construct(
                /** @var array Organisation id by course id */
                private array $answers,
                /** @var \stdClass Counts the questions */
                private \stdClass $counter,
                /** @var bool Whether to fail */
                private bool $fail,
            ) {
            }

            #[\Override]
            public function for_course(int $courseid): ?organisation {
                $this->counter->count++;
                if ($this->fail) {
                    throw new \moodle_exception('error');
                }
                if (!isset($this->answers[$courseid])) {
                    return null;
                }
                return new class ($this->answers[$courseid]) extends site_organisation {
                    /**
                     * Create the organisation.
                     *
                     * @param string $id
                     */
                    public function __construct(
                        /** @var string Its id */
                        private string $id,
                    ) {
                    }

                    #[\Override]
                    public function get_id(): string {
                        return $this->id;
                    }
                };
            }
        };
    }

    /**
     * Register providers, asked in the given order.
     *
     * @param organisation_provider[] $providers
     */
    protected function register(array $providers): void {
        $this->redirectHook(register_organisation_providers::class, function (register_organisation_providers $hook) use (
            $providers
        ): void {
            foreach ($providers as $provider) {
                $hook->add_provider($provider);
            }
        });
    }

    /**
     * Without any provider every course belongs to the site, which uses the logos of the theme.
     */
    public function test_site(): void {
        global $OUTPUT;

        set_config('logo', 'testlogo.png', 'core_admin');
        set_config('logocompact', 'testcompactlogo.png', 'core_admin');
        $course = $this->getDataGenerator()->create_course();
        $bbb = $this->getDataGenerator()->create_module('bigbluebuttonbn', ['course' => $course->id]);

        $organisation = organisation_service::get_service()->for_course((int) $course->id);
        $this->assertInstanceOf(site_organisation::class, $organisation);
        $this->assertSame('site', $organisation->get_id());
        $this->assertSame(
            format_string(get_site()->fullname, true, ['context' => \context_system::instance(), 'escape' => false]),
            $organisation->get_name()
        );
        $this->assertEquals($OUTPUT->get_logo_url(), $organisation->get_logo_url(organisation::SOURCE_SITE_LOGO));
        $this->assertEquals(
            $OUTPUT->get_compact_logo_url(),
            $organisation->get_logo_url(organisation::SOURCE_COMPACT_LOGO)
        );
        $this->assertNull($organisation->get_logo_url('unknown'));

        $this->assertSame('site', organisation_service::get_service()->for_instance((int) $bbb->id)->get_id());
    }

    /**
     * Providers are asked in order, the first one that knows the course wins, and the site answers for the others.
     */
    public function test_providers_in_order(): void {
        $counter = (object) ['count' => 0];
        $this->register([
            $this->make_provider([1 => 'first'], $counter),
            $this->make_provider([1 => 'second', 2 => 'second'], $counter),
        ]);
        $service = organisation_service::get_service();

        $this->assertSame('first', $service->for_course(1)->get_id());
        $this->assertSame('second', $service->for_course(2)->get_id());
        $this->assertSame('site', $service->for_course(3)->get_id());
        $this->assertSame(1 + 2 + 2, $counter->count);

        // Each course is only looked up once.
        $service->for_course(1);
        $service->for_course(3);
        $this->assertSame(5, $counter->count);

        // Until the service is reset.
        $service->reset();
        $service->for_course(1);
        $this->assertSame(6, $counter->count);
    }

    /**
     * A course whose provider fails gets no name or logo, rather than the ones of the site or of another organisation.
     */
    public function test_failing_provider(): void {
        set_config('logocompact', 'testcompactlogo.png', 'core_admin');
        $counter = (object) ['count' => 0];
        $this->register([
            $this->make_provider([], $counter, true),
            $this->make_provider([1 => 'second'], $counter),
        ]);

        $organisation = organisation_service::get_service()->for_course(1);
        $this->assertDebuggingCalled();
        $this->assertInstanceOf(unresolved_organisation::class, $organisation);
        $this->assertSame('unresolved', $organisation->get_id());
        $this->assertSame('', $organisation->get_name());
        $this->assertNull($organisation->get_logo_url(organisation::SOURCE_COMPACT_LOGO));
        // The next providers are not asked.
        $this->assertSame(1, $counter->count);
    }

    /**
     * Activities that do not exist belong to the site.
     */
    public function test_missing_activity(): void {
        $counter = (object) ['count' => 0];
        $this->register([$this->make_provider([], $counter)]);

        $this->assertSame('site', organisation_service::get_service()->for_instance(-1)->get_id());
        $this->assertSame(0, $counter->count);
    }
}
