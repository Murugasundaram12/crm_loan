<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmsLog extends Model
{
    protected $table = 'sms_logs';

    protected $fillable = [
        'template_id',
        'template_name',
        'dlt_template_id',
        'call_id',
        'phone',
        'message',
        'provider',
        'status',
        'response',
    ];
}
