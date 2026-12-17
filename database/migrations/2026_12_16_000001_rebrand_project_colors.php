<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Moves projects created with the original teal/gold palette onto the TEE red/black brand colours.
return new class extends Migration {
    private array $map = [
        '#14595E' => '#ED1E24', '#2E8088' => '#3C3C42', '#C9A24B' => '#9D1015', '#B4513C' => '#C9161C',
        '#3E8E5B' => '#3E8E5B', '#0E3B3F' => '#050708', '#876620' => '#5D5D65', '#78AEAA' => '#9B9FA6',
    ];

    public function up(): void
    {
        foreach (DB::table('projects')->get(['id', 'color']) as $p) {
            $new = $this->map[strtoupper((string) $p->color)] ?? null;
            if ($new) DB::table('projects')->where('id', $p->id)->update(['color' => $new]);
        }
    }

    public function down(): void {}
};
