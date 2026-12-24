<?php

use App\Jobs\GenerateMonthlyPayoutsJob;
use App\Models\Product;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\Conversions\Jobs\PerformConversionsJob;

test('görsel kuyrukta küçültülür, o zamana kadar özgün görsel gösterilir', function () {
    Storage::fake('public');
    Queue::fake([PerformConversionsJob::class]);
    $product = Product::factory()->create();

    $product->addMedia(UploadedFile::fake()->image('kupa.jpg', 800, 800))->toMediaCollection('images');

    Queue::assertPushed(PerformConversionsJob::class);
    expect($product->fresh()->thumbUrl())->toEndWith('/kupa.jpg');

    Queue::pushed(PerformConversionsJob::class)->each(fn (PerformConversionsJob $job) => app()->call([$job, 'handle']));
    expect($product->fresh()->thumbUrl())->toContain('kupa-thumb');
});

test('görseli olmayan ürün yedek görseli gösterir', function () {
    expect(Product::factory()->create()->thumbUrl())->toEndWith('/images/urun-yok.svg');
});

test('aylık hakediş raporu kuyruğa zamanlanır', function () {
    $scheduled = collect(app(Schedule::class)->events())->first(fn ($event): bool => $event->description === GenerateMonthlyPayoutsJob::class);

    expect($scheduled?->expression)->toBe('0 3 15 * *');
});
