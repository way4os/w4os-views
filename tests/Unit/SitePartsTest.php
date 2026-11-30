<?php

use W4OS\Views\HypergridVisit;
use W4OS\Views\StartSteps;

describe('the steps of a newcomer', function () {
    test('are the avatar, the viewer, the login: the next one to do after the ones done, none to create where registration is closed', function () {
        expect(array_column(StartSteps::of(false, null), 'state'))->toBe(['next', 'todo', 'todo'])
            ->and(array_column(StartSteps::of(true, false), 'state'))->toBe(['done', 'next', 'todo'])
            ->and(array_column(StartSteps::of(true, null), 'state'))->toBe(['done', 'next', 'todo'])
            ->and(array_column(StartSteps::of(true, true), 'state'))->toBe(['done', 'done', 'done'])
            ->and(array_column(StartSteps::of(true, true), 'step'))->toBe(['avatar', 'viewer', 'login'])
            ->and(StartSteps::of(false, null, false))->toBe([['step' => 'viewer', 'state' => 'next'], ['step' => 'login', 'state' => 'todo']])
            ->and(array_column(StartSteps::of(true, false, false), 'step'))->toBe(['avatar', 'viewer', 'login']);
    });
});

describe('the visit from another grid', function () {
    $grids = ['Alpha', 'Beta', 'Gamma', 'Delta', 'Epsilon'];

    test('is the address of the gatekeeper and a few grids named, the same all day, others the next day', function () use ($grids) {
        $today = HypergridVisit::of('http://yourgrid.org:8002/', $grids, 3, '2026-11-30', '%1$s or %2$s');

        expect($today['address'])->toBe('yourgrid.org:8002')
            ->and(substr_count($today['examples'], ','))->toBe(1)->and($today['examples'])->toContain(' or ')
            ->and(HypergridVisit::of('yourgrid.org:8002', $grids, 3, '2026-11-30', '%1$s or %2$s'))->toBe($today)
            ->and(HypergridVisit::ofDay($grids, 3, '2026-11-30'))->not->toBe(HypergridVisit::ofDay($grids, 3, '2026-12-01'))
            // 0: all of them; none: no names
            ->and(HypergridVisit::ofDay($grids, 0, '2026-11-30'))->toHaveCount(5)
            ->and(HypergridVisit::of('yourgrid.org:8002', [], 3, '2026-11-30', '%1$s or %2$s')['examples'])->toBe('')
            ->and(HypergridVisit::joined(['Alpha'], '%1$s or %2$s'))->toBe('Alpha')
            // A grid not reachable by hypergrid: no visit
            ->and(HypergridVisit::of('', $grids, 3, '2026-11-30', '%1$s or %2$s'))->toBeNull();
    });
});
