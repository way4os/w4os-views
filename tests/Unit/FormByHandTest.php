<?php

use W4OS\Views\FormView;

describe('the settings a site cannot write', function () {
    $form = ['fields' => [
        ['name' => 'loginUri'],
        ['name' => 'gridName'],
        ['name' => 'economy'],
        ['name' => 'currency', 'condition' => ['economy' => [true]]],
        ['name' => 'helpers'],
    ]];
    $reason = ['code' => 'setting-no-files', 'params' => [], 'detail' => 'The grid has no files on this machine'];
    $fixed = [
        'loginUri' => ['reason' => $reason, 'file' => 'Robust.HG.ini', 'text' => "[GridInfoService]\n    login = http://grid:8002/"],
        'gridName' => ['reason' => $reason, 'file' => 'Robust.HG.ini', 'text' => "[GridInfoService]\n    gridname = \"Grid\""],
        'currency' => ['reason' => $reason, 'file' => 'Robust.HG.ini', 'text' => "[LoginService]\n    Currency = G$"],
        'helpers' => ['reason' => $reason, 'file' => 'OpenSim.ini', 'text' => "[Search]\n    SearchURL = http://site/helpers/query.php"],
    ];

    test('are one block for each file at the end, each section once, each reason once', function () use ($form, $fixed, $reason) {
        expect(FormView::of($form, ['economy' => false], null, true)->byHand($fixed))->toBe([
            'reasons' => [$reason],
            'files' => [
                ['file' => 'Robust.HG.ini', 'text' => "[GridInfoService]\n    login = http://grid:8002/\n    gridname = \"Grid\""],
                ['file' => 'OpenSim.ini', 'text' => "[Search]\n    SearchURL = http://site/helpers/query.php"],
            ],
        ]);
    });

    test('have the lines of the fields shown now only', function () use ($form, $fixed) {
        expect(FormView::of($form, ['economy' => true], null, true)->byHand($fixed)['files'][0]['text'])
            ->toBe("[GridInfoService]\n    login = http://grid:8002/\n    gridname = \"Grid\"\n[LoginService]\n    Currency = G$")
            ->and(FormView::of($form, [], null, true)->byHand([]))->toBe(['reasons' => [], 'files' => []]);
    });
});
