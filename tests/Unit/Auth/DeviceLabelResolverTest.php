<?php

use App\Support\Security\DeviceLabelResolver;

it('creates bounded safe device labels without echoing the user agent', function (string $agent, string $expected) {
    $label = app(DeviceLabelResolver::class)->resolve($agent);

    expect($label)
        ->toBe($expected)
        ->not->toContain($agent)
        ->and(mb_strlen($label))->toBeLessThanOrEqual(120);
})->with([
    'edge windows' => ['Mozilla/5.0 (Windows NT 10.0) AppleWebKit/537.36 Edg/140.0', 'Edge · Windows'],
    'chrome android' => ['Mozilla/5.0 (Linux; Android 15) AppleWebKit/537.36 Chrome/140.0', 'Chrome · Android'],
    'safari ios' => ['Mozilla/5.0 (iPhone; CPU iPhone OS 18) AppleWebKit/605.1 Safari/604.1', 'Safari · iOS'],
    'unknown' => ['synthetic-agent-with-private-content', 'Browser · Perangkat'],
]);
