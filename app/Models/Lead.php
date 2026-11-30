<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A school that asked for a free demo on the website (owner's sales list). */
class Lead extends Model
{
    public const STATUSES = ['new' => 'New', 'contacted' => 'Contacted', 'demo' => 'Demo given', 'won' => 'Joined', 'lost' => 'Not interested'];

    protected $fillable = ['name', 'school_name', 'phone', 'email', 'city', 'students', 'message', 'source', 'status', 'follow_up', 'notes'];

    protected function casts(): array
    {
        return ['follow_up' => 'date'];
    }

    public function whatsapp(): ?string
    {
        $d = preg_replace('/\D/', '', $this->phone);
        $d = strlen($d) === 10 ? '91'.$d : $d;

        return strlen($d) >= 11 ? 'https://wa.me/'.$d.'?text='.rawurlencode('Hello '.$this->name.', thank you for your interest in TDS School Management Software. When can we show you a free demo?') : null;
    }
}
