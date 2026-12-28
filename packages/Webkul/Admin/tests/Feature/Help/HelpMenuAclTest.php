<?php

// With the pim-hub packages installed, Help opens their manual (PR.6), which links to UnoPim's page.

it('registers the help menu item at the bottom', function () {
    $help = collect(config('menu.admin'))->firstWhere('key', 'help');

    expect($help)->not->toBeNull();
    expect($help['route'])->toBeIn(['admin.help.index', 'admin.manual.index']);
    expect($help['sort'])->toBe(99999);
});

it('registers the help acl entry', function () {
    $help = collect(config('acl'))->firstWhere('key', 'help');

    expect($help)->not->toBeNull();
    expect($help['route'])->toBeIn(['admin.help.index', 'admin.manual.index']);
});
