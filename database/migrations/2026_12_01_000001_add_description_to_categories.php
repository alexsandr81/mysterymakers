<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            // Текст о категории (для покупателей и поисковиков): показывается под товарами и идёт в описание страницы
            $table->text('description_uk')->nullable()->after('name_ru');
            $table->text('description_ru')->nullable()->after('description_uk');
        });
    }

    public function down(): void
    {
        Schema::table('categories', fn (Blueprint $table) => $table->dropColumn(['description_uk', 'description_ru']));
    }
};
