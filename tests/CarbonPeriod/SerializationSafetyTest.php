<?php

/*
 * This file is part of the Carbon package.
 *
 * (c) Brian Nesbitt <brian@nesbot.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Tests\CarbonPeriod;

use Carbon\CarbonPeriod;
use Carbon\Exceptions\PeriodFilterSafetyException;
use Exception;
use Tests\AbstractTestCase;

class SerializationSafetyTest extends AbstractTestCase
{
    public static $called = 0;

    public static function record()
    {
        self::$called++;

        return true;
    }

    protected function getDates($period)
    {
        $dates = array();

        foreach ($period as $date) {
            $dates[] = $date->format('Y-m-d');
        }

        return $dates;
    }

    protected function assertRejected($string, $message)
    {
        self::$called = 0;

        try {
            unserialize($string)->valid();
        } catch (PeriodFilterSafetyException $exception) {
            $this->assertContains($message, $exception->getMessage());
            $this->assertSame(0, self::$called);

            return;
        }

        $this->fail('The filters should have been rejected.');
    }

    public function testBuiltInFiltersAreAllowed()
    {
        $dates = array('2026-09-01', '2026-09-02', '2026-09-03');

        $this->assertSame($dates, $this->getDates(unserialize(serialize(CarbonPeriod::create('2026-09-01', '2026-09-03')))));
        $this->assertSame($dates, $this->getDates(unserialize(serialize(CarbonPeriod::create('2026-09-01', 3)))));
        $this->assertSame(array(), unserialize(serialize(new CarbonPeriod))->getFilters());
    }

    public function testDateMethodsAreAllowed()
    {
        foreach (array('Carbon\Carbon::instance', array('Carbon\Carbon', 'instance')) as $callback) {
            $period = CarbonPeriod::create('2026-09-01', '2026-09-03')->addFilter($callback);

            $this->assertSame($period->getFilters(), unserialize(serialize($period))->getFilters());
        }
    }

    public function provideUnsafeCallbacks()
    {
        $class = 'Tests\CarbonPeriod\SerializationSafetyTest';

        return array(
            array('strtoupper', 'custom filters'),
            array($class.'::record', 'filters not referring to date method'),
            array(array($class, 'record'), 'filters not referring to date method'),
            array(array(new Fixtures\FooFilters, 'bar'), 'filters not referring to date method'),
            array(array('Carbon\Exceptions\PeriodFilterSafetyException', 'allow'), 'filters not referring to date method'),
            array(null, 'custom filters'),
        );
    }

    /**
     * @dataProvider provideUnsafeCallbacks
     */
    public function testUnsafeFiltersAreRejected($callback, $message)
    {
        $period = CarbonPeriod::create('2026-09-01', '2026-09-20')->setFilters(array(array($callback, null)));

        $this->assertRejected(serialize($period), "unserializing CarbonPeriod objects with $message is disallowed.");
    }

    public function testUnsafeFilterAfterBuiltInOneIsRejected()
    {
        $period = CarbonPeriod::create('2026-09-01', '2026-09-20')
            ->addFilter('Tests\CarbonPeriod\SerializationSafetyTest::record');

        $this->assertRejected(serialize($period), 'filters not referring to date method');
    }

    public function testDetectionCanBeDisabled()
    {
        $filters = array(array('strtoupper', null));
        $string = serialize(CarbonPeriod::create('2026-09-01', '2026-09-20')->setFilters($filters));

        $period = PeriodFilterSafetyException::allow(function () use ($string) {
            return unserialize($string);
        });

        $this->assertSame($filters, $period->getFilters());
        $this->assertTrue(PeriodFilterSafetyException::isDetectionEnabled());
    }

    public function testDetectionIsEnabledAgainAfterAnException()
    {
        try {
            PeriodFilterSafetyException::allow(function () {
                throw new Exception('foo');
            });
            $this->fail('The exception should be thrown again.');
        } catch (Exception $exception) {
            $this->assertSame('foo', $exception->getMessage());
        }

        $this->assertTrue(PeriodFilterSafetyException::isDetectionEnabled());
    }
}
