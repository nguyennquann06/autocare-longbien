<?php

namespace Database\Seeders;

use App\Models\KnowledgeDocument;
use Illuminate\Database\Seeder;

class OilPressureWarningSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedDocument();
    }

    public function seedDocument(): KnowledgeDocument
    {
        return KnowledgeDocument::query()->firstOrCreate([
            'source_type' => 'GENERAL_GUIDE',
            'title' => 'Cảnh báo áp suất dầu động cơ thấp khi đang lái xe',
        ], [
            'content' => 'Khi đèn cảnh báo áp suất dầu động cơ thấp sáng, hãy dừng ở nơi an toàn '
                .'sớm nhất có thể và tắt động cơ. Không cố chạy thêm vài km về garage. '
                .'Nếu cảnh báo vẫn xuất hiện, liên hệ cơ sở bảo dưỡng để kiểm tra và làm theo sổ tay của đúng mẫu xe.',
            'metadata' => [
                'topic' => 'oil_pressure_warning',
                'source_name' => 'Hyundai',
                'source_title' => '2022 Santa Fe Owner’s Manual – Engine oil pressure warning light',
                'source_url' => 'https://sweb2-owners.hyundaiusa.com/content/dam/hyundai/us/myhyundai/manuals/glovebox-manual/2022/santa-fe/2022-Santa-Fe-Owners-Manual.pdf#page=109',
                'reference_type' => 'OWNER_MANUAL',
                'source_verified' => true,
                'keywords' => ['áp suất dầu động cơ', 'đèn áp suất nhớt', 'dừng xe an toàn'],
            ],
            'is_active' => true,
        ]);
    }
}
