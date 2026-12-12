<?php

use App\Services\SchoolProvisioner;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * v1.14.1 data fixes:
 *  - schools without a saved State got "Uttar Pradesh" by default: save the State they gave at signup instead
 *  - the address made at signup repeated the State ("Jaipur, Rajasthan" + State): keep only the city there
 *  - remove a UPI ID that is only the example text ("school@okaxis"), so no fee slip shows a QR for it
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        foreach (DB::table('schools')->get(['id', 'city', 'state']) as $s) {
            $state = SchoolProvisioner::state($s->state);
            $saved = DB::table('settings')->where('school_id', $s->id)->where('key', 'school_state')->first();
            if (! $saved) {
                DB::table('settings')->insert(['school_id' => $s->id, 'key' => 'school_state', 'value' => $state, 'created_at' => $now, 'updated_at' => $now]);
            }
            $address = DB::table('settings')->where('school_id', $s->id)->where('key', 'school_address')->first();
            $auto = trim(trim((string) $s->city).', '.trim((string) $s->state), ', ');
            if ($address && trim((string) $s->state) !== '' && trim((string) $address->value) === $auto) {
                DB::table('settings')->where('id', $address->id)->update(['value' => trim((string) $s->city), 'updated_at' => $now]);
            }
        }
        DB::table('settings')->where('key', 'upi_id')->whereIn(DB::raw('LOWER(TRIM(value))'), ['school@okaxis', 'schoolname@okaxis'])->update(['value' => '', 'updated_at' => $now]);
    }

    public function down(): void {}
};
