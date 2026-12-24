<?php

use App\Enums\SubOrderStatus as Status;

test('yalnızca tanımlı durum geçişleri geçerlidir', function () {
    $allowed = [
        [Status::Pending, Status::Preparing],
        [Status::Pending, Status::Cancelled],
        [Status::Preparing, Status::Shipped],
        [Status::Preparing, Status::Cancelled],
        [Status::Shipped, Status::Delivered],
        [Status::Delivered, Status::Returned],
    ];

    foreach (Status::cases() as $from) {
        foreach (Status::cases() as $to) {
            expect($from->canTransitionTo($to))->toBe(in_array([$from, $to], $allowed, true), "{$from->value} → {$to->value}");
        }
    }
});
