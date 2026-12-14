<?php

use App\Models\KnowledgeDocument;
use App\Models\User;
use Database\Seeders\DemoAdminSeeder;
use Database\Seeders\KnowledgeBaseSeeder;
use Database\Seeders\OilPressureWarningSeeder;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('knowledge:seed', function () {
    DB::transaction(fn () => app(KnowledgeBaseSeeder::class)->run(prune: false));
    $this->info('Đã cập nhật kho tri thức từ dữ liệu mẫu.');
})->purpose('Update the knowledge base without pruning existing documents');

Artisan::command('knowledge:bootstrap', function () {
    if (KnowledgeDocument::query()->where('is_active', true)->exists()) {
        app(OilPressureWarningSeeder::class)->run();
        $this->info('Kho tri thức đã có tài liệu đang hoạt động.');

        return 0;
    }

    return $this->call('knowledge:seed');
})->purpose('Initialize the knowledge base when no active documents exist');

Artisan::command('demo:seed', function () {
    /*
     * Admin có thể do bước khởi động tạo trước. Kiểm tra kho tri thức riêng
     * để khởi tạo kho rỗng mà không nạp lại dữ liệu nghiệp vụ.
     */
    if (User::where('email', config('demo.admin.email'))->exists()) {
        if (!KnowledgeDocument::query()->exists()) {
            return $this->call('knowledge:seed');
        }

        $this->info('Dữ liệu demo đã có, bỏ qua seed.');

        return;
    }

    $this->call('db:seed', ['--force' => true]);

    foreach ([KnowledgeBaseSeeder::class, DemoAdminSeeder::class] as $seeder) {
        $this->call('db:seed', ['--class' => $seeder, '--force' => true]);
    }
})->purpose('Seed demo data once on first deployment');
