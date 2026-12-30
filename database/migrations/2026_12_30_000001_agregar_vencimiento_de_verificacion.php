<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ofertas', fn (Blueprint $t) => $t->dateTime('verificacion_vence')->nullable()->index());
        foreach (DB::table('ofertas')->whereNotNull('verificada_en')->get(['id', 'verificada_en']) as $o) {
            DB::table('ofertas')->where('id', $o->id)->update(['verificacion_vence' => Carbon::parse($o->verificada_en)->addHours(48)]);
        }
    }

    public function down(): void
    {
        Schema::table('ofertas', function (Blueprint $t) {
            $t->dropIndex(['verificacion_vence']);
            $t->dropColumn('verificacion_vence');
        });
    }
};
