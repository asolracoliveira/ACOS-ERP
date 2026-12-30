<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * @var list<array{code: string, name: string, logo: string}>
     */
    protected array $brands = [
        ['code' => '001', 'name' => 'American Express', 'logo' => 'images/card_brands/americanexpress.svg'],
        ['code' => '002', 'name' => 'Visa', 'logo' => 'images/card_brands/visa.svg'],
        ['code' => '003', 'name' => 'Mastercard', 'logo' => 'images/card_brands/mastercard.png'],
        ['code' => '004', 'name' => 'Elo', 'logo' => 'images/card_brands/elo.png'],
        ['code' => '005', 'name' => 'Hipercard', 'logo' => 'images/card_brands/hipercard.svg'],
        ['code' => '006', 'name' => 'Hiper', 'logo' => 'images/card_brands/hiper.png'],
        ['code' => '007', 'name' => 'Diners Club', 'logo' => 'images/card_brands/dinersclub.svg'],
        ['code' => '008', 'name' => 'Cabal', 'logo' => 'images/card_brands/cabal.png'],
        ['code' => '009', 'name' => 'Sodexo', 'logo' => 'images/card_brands/sodexo.svg'],
        ['code' => '010', 'name' => 'Alelo', 'logo' => 'images/card_brands/alelo.png'],
        ['code' => '011', 'name' => 'Pluxee', 'logo' => 'images/card_brands/pluxee.svg'],
        ['code' => '012', 'name' => 'Ticket', 'logo' => 'images/card_brands/ticket.svg'],
        ['code' => '013', 'name' => 'VR', 'logo' => 'images/card_brands/vr.png'],
        ['code' => '014', 'name' => 'Ben', 'logo' => 'images/card_brands/ben.png'],
        ['code' => '015', 'name' => 'Up', 'logo' => 'images/card_brands/up.png'],
        ['code' => '016', 'name' => 'GreenCard', 'logo' => 'images/card_brands/greencard.png'],
        ['code' => '017', 'name' => 'Personal Card', 'logo' => 'images/card_brands/personalcard.png'],
        ['code' => '018', 'name' => 'Sênior', 'logo' => 'images/card_brands/senior.png'],
        ['code' => '019', 'name' => 'Pix', 'logo' => 'images/card_brands/pix.svg'],
        ['code' => '020', 'name' => 'Apple Pay', 'logo' => 'images/card_brands/applepay.svg'],
        ['code' => '021', 'name' => 'Google Pay', 'logo' => 'images/card_brands/googlepay.svg'],
        ['code' => '022', 'name' => 'Samsung Pay', 'logo' => 'images/card_brands/samsungpay.svg'],
    ];

    public function up(): void
    {
        if (! Schema::hasColumn('card_brands', 'logo')) {
            Schema::table('card_brands', function (Blueprint $table): void {
                $table->string('logo')->nullable()->after('name');
            });
        }

        $now = now();

        foreach ($this->brands as $row) {
            $existing = DB::table('card_brands')
                ->where('code', $row['code'])
                ->orWhere('name', $row['name'])
                ->first(['id']);

            if ($existing !== null) {
                DB::table('card_brands')
                    ->where('id', $existing->id)
                    ->update([
                        'code' => $row['code'],
                        'name' => $row['name'],
                        'logo' => $row['logo'],
                        'is_active' => true,
                        'deleted_at' => null,
                        'updated_at' => $now,
                    ]);

                continue;
            }

            DB::table('card_brands')->insert([
                'id' => (string) Str::uuid(),
                'code' => $row['code'],
                'name' => $row['name'],
                'logo' => $row['logo'],
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        DB::table('card_brands')->whereIn('code', ['005', '006', '007', '008', '009', '010', '011', '012', '013', '014', '015', '016', '017', '018', '019', '020', '021', '022'])->delete();

        if (Schema::hasColumn('card_brands', 'logo')) {
            Schema::table('card_brands', function (Blueprint $table): void {
                $table->dropColumn('logo');
            });
        }
    }
};
