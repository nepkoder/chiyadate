<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\Feature;
use App\Models\Interest;
use App\Models\Tea;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/** The lists a fresh installation needs. Safe to run again: it never overwrites admin edits. */
class CatalogueSeeder extends Seeder
{
    public function run(): void
    {
        $this->fill(Interest::class, [
            ['Music', 'संगीत'], ['Movies', 'चलचित्र'], ['Travel', 'यात्रा'], ['Hiking', 'पदयात्रा'],
            ['Food', 'खाना'], ['Books', 'पुस्तक'], ['Technology', 'प्रविधि'], ['Business', 'व्यवसाय'],
            ['Photography', 'फोटोग्राफी'], ['Art', 'कला'], ['Football', 'फुटबल'], ['Cricket', 'क्रिकेट'],
            ['Fitness', 'फिटनेस'], ['Yoga', 'योग'], ['Gaming', 'गेमिङ'], ['Cooking', 'पकवान'],
            ['History', 'इतिहास'], ['Volunteering', 'स्वयंसेवा'], ['Dance', 'नृत्य'], ['Pets', 'घरपालुवा जनावर'],
        ]);
        $this->fill(Tea::class, [
            ['Milk Chiya', 'दूध चिया', 'The everyday classic, sweet and creamy.', 'सधैँको मनपर्ने, गुलियो र मलाईदार।'],
            ['Black Chiya', 'कालो चिया', 'Simple, strong and light on the stomach.', 'सादा, कडा र हल्का।'],
            ['Masala Chiya', 'मसला चिया', 'Milk tea simmered with warm spices.', 'न्यानो मसलासँग पकाएको दूध चिया।'],
            ['Ginger Chiya', 'अदुवा चिया', 'Fresh ginger for cold mornings.', 'जाडो बिहानका लागि ताजा अदुवा।'],
            ['Elaichi Chiya', 'अलैंची चिया', 'Fragrant with crushed cardamom.', 'अलैंचीको बास्नादार स्वाद।'],
            ['Lemon Tea', 'कागती चिया', 'Bright, light and refreshing.', 'हल्का र ताजगी दिने।'],
            ['Lemon Honey Tea', 'मह कागती चिया', 'Soothing honey with a squeeze of lemon.', 'मह र कागतीको मिठास।'],
            ['Green Tea', 'ग्रीन टी', 'Clean and gentle, from the Ilam hills.', 'इलामका पहाडबाट, हल्का र सफा।'],
            ['Herbal Tea', 'जडीबुटी चिया', 'Caffeine-free, with local herbs.', 'क्याफिनरहित, स्थानीय जडीबुटीसहित।'],
            ['Other', 'अन्य', 'Something of your own.', 'तपाईंको आफ्नै रोजाइ।'],
        ]);
        $this->teaPhotos();

        $features = [
            ['chiya_spots', 'Chiya Spots', 'Tea shops and cafes to meet at', 'live', true],
            ['chiya_menu', 'Chiya Menu', 'Tea varieties to explore', 'live', true],
            ['group_chiya', 'Group Chiya', 'Group meetups (planned for a later release)', 'hidden', false],
        ];
        foreach ($features as $i => [$key, $name, $description, $status, $built]) {
            Feature::query()->firstOrCreate(['key' => $key], [
                'name' => $name, 'description' => $description, 'status' => $status, 'is_built' => $built, 'sort_order' => $i,
            ]);
        }

        $this->admin();
    }

    /** @param array<int, array<int, string>> $rows */
    private function fill(string $model, array $rows): void
    {
        foreach ($rows as $i => $row) {
            $model::query()->firstOrCreate(['name' => $row[0]], array_filter([
                'name_ne' => $row[1], 'description' => $row[2] ?? null, 'description_ne' => $row[3] ?? null,
            ]) + ['sort_order' => $i]);
        }
    }

    /** Only when no tea has a photo yet, so photos an admin removed stay removed. */
    private function teaPhotos(): void
    {
        if (Tea::query()->whereNotNull('photo_path')->exists()) {
            return;
        }
        $photos = [
            'Milk Chiya' => 'milk', 'Black Chiya' => 'black', 'Masala Chiya' => 'masala', 'Ginger Chiya' => 'ginger', 'Elaichi Chiya' => 'elaichi',
            'Lemon Tea' => 'lemon', 'Lemon Honey Tea' => 'lemon-honey', 'Green Tea' => 'green', 'Herbal Tea' => 'herbal', 'Other' => 'other',
        ];
        foreach ($photos as $name => $file) {
            $path = "teas/$file.jpg";
            if (! Storage::disk('public')->exists($path)) {
                Storage::disk('public')->put($path, file_get_contents(__DIR__."/photos/$path"));
            }
            Tea::query()->where('name', $name)->first()?->update(['photo_path' => $path]);
        }
    }

    /** The first admin comes from .env. Use `php artisan chiya:admin` for more. */
    private function admin(): void
    {
        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');
        if ($email && $password) {
            Admin::query()->firstOrCreate(['email' => $email], ['name' => 'Admin', 'password' => $password]);
        } elseif (Admin::query()->doesntExist()) {
            $this->command?->warn('No admin created. Run: php artisan chiya:admin');
        }
    }
}
