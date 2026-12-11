<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('journal_actions')
            ->select(['id', 'auteur', 'details'])
            ->chunkById(200, static function ($actions): void {
                foreach ($actions as $action) {
                    $modifications = [];

                    if (is_string($action->auteur) && preg_match('/^(.+?)\s+\([^()]*@[^()]*\)$/u', $action->auteur, $correspondances) === 1) {
                        $modifications['auteur'] = trim($correspondances[1]);
                    }

                    if (is_string($action->details) && $action->details !== '') {
                        $details = json_decode($action->details);

                        if ($details instanceof stdClass && property_exists($details, 'email')) {
                            unset($details->email);
                            $modifications['details'] = json_encode(
                                $details,
                                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
                            );
                        }
                    }

                    if ($modifications !== []) {
                        DB::table('journal_actions')->where('id', $action->id)->update($modifications);
                    }
                }
            });
    }

    public function down(): void {}
};
