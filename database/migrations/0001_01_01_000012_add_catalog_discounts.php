<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const CATALOG_PRICES = ['services' => 'current_price', 'products' => 'sale_price'];

    private const RECORDED_PRICES = ['income_entries' => 'amount', 'income_product_sales' => 'unit_price'];

    public function up(): void
    {
        // Each ALTER adds its columns and check together, so a retry can skip completed tables.
        foreach (self::CATALOG_PRICES as $table => $price) {
            if (Schema::hasColumn($table, 'discount_percent')) {
                continue;
            }

            DB::statement(<<<SQL
                ALTER TABLE {$table}
                    ADD COLUMN discount_percent DECIMAL(5, 2) NULL,
                    ADD CONSTRAINT {$table}_discount_valid CHECK (
                        discount_percent IS NULL OR (
                            discount_percent BETWEEN 0.01 AND 99.99 AND {$price} IS NOT NULL
                            AND {$price} - ROUND({$price} * discount_percent * 0.01) > 0
                        )
                    )
                SQL);
        }

        foreach (self::RECORDED_PRICES as $table => $price) {
            if (Schema::hasColumn($table, 'discount_percent')) {
                continue;
            }

            DB::statement(<<<SQL
                ALTER TABLE {$table}
                    ADD COLUMN original_unit_price DECIMAL(15, 0) NULL,
                    ADD COLUMN discount_percent DECIMAL(5, 2) NULL,
                    ADD CONSTRAINT {$table}_discount_valid CHECK (
                        (original_unit_price IS NULL AND discount_percent IS NULL) OR (
                            original_unit_price IS NOT NULL AND original_unit_price > 0 AND (
                                (discount_percent IS NULL AND {$price} = original_unit_price) OR (
                                    discount_percent IS NOT NULL AND discount_percent BETWEEN 0.01 AND 99.99
                                    AND {$price} = original_unit_price - ROUND(original_unit_price * discount_percent * 0.01)
                                )
                            )
                        )
                    )
                SQL);
        }
    }

    public function down(): void
    {
        $tables = array_reverse(array_keys(self::CATALOG_PRICES + self::RECORDED_PRICES));
        foreach ($tables as $table) {
            if (Schema::hasColumn($table, 'discount_percent') && DB::table($table)->whereNotNull('discount_percent')->exists()) {
                throw new RuntimeException('Rollback akan menghilangkan diskon katalog atau rincian diskon pada transaksi.');
            }
        }

        foreach ($tables as $table) {
            if (! Schema::hasColumn($table, 'discount_percent')) {
                continue;
            }

            $snapshot = isset(self::RECORDED_PRICES[$table]) ? ', DROP COLUMN original_unit_price' : '';
            DB::statement("ALTER TABLE {$table} DROP CHECK {$table}_discount_valid, DROP COLUMN discount_percent{$snapshot}");
        }
    }
};
